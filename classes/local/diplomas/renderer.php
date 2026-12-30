<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * TCPDF-based renderer for diploma PDFs.
 *
 * @package    local_grupomakro_core
 * @copyright  2024 Solutto Consulting
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_grupomakro_core\local\diplomas;

defined('MOODLE_INTERNAL') || die();

use context_system;
use stdClass;

/**
 * Diploma PDF renderer.
 */
class renderer {
    /**
     * Maps our custom font family names to TCPDF built-in fonts that are
     * actually shipped with the bundled tcpdf library on this Moodle
     * install. The available core fonts in /lib/tcpdf/fonts are:
     *   helvetica, times, courier, freesans, freeserif, freemono
     * and their bold/italic variants. Older maps referenced dejavu*
     * which are NOT present in this distro, causing TCPDF to abort
     * with "Could not include font definition file".
     *
     * @var array<string,string>
     */
    private const FONT_MAP = [
        // Direct aliases (case/formatting-normalized keys).
        'helvetica' => 'helvetica',
        'arial' => 'helvetica',
        'times' => 'times',
        'timesnewroman' => 'times',
        'courier' => 'courier',
        'dejavusans' => 'freesans',
        'dejavuserif' => 'freeserif',
        'freesans' => 'freesans',
        'freeserif' => 'freeserif',
        'freemono' => 'freemono',
        // Google Fonts mapped to the closest core font that ships with tcpdf.
        // Sans-serif workhorses -> helvetica / freesans (use freesans so
        // the metrics line up with the editor preview).
        'opensans' => 'freesans',
        'roboto' => 'freesans',
        'montserrat' => 'helvetica',
        'lato' => 'helvetica',
        'poppins' => 'helvetica',
        'raleway' => 'helvetica',
        'oswald' => 'helvetica',
        'notosans' => 'freesans',
        'ptsans' => 'freesans',
        'verdana' => 'helvetica',
        'tahoma' => 'helvetica',
        'gillsans' => 'helvetica',
        'segoeui' => 'helvetica',
        'systemui' => 'helvetica',
        'sansserif' => 'helvetica',
        // Editorial serifs -> times / freeserif.
        'lora' => 'times',
        'playfairdisplay' => 'times',
        'merriweather' => 'times',
        'notoserif' => 'freeserif',
        'ptserif' => 'freeserif',
        'garamond' => 'times',
        'georgia' => 'times',
        'palatino' => 'times',
        'cormorantgaramond' => 'freeserif',
        'ebgaramond' => 'freeserif',
        'librebaskerville' => 'times',
        'cinzel' => 'times',
        'cinzeldecorative' => 'times',
        'marcellus' => 'times',
        'italiana' => 'times',
        'bodoni' => 'times',
        'abrilfatface' => 'times',
        'serif' => 'times',
        // Script / calligraphy -> freeserif (no script face in core tcpdf;
        // italic freeserif is the closest readable approximation).
        'dancingscript' => 'freeserif',
        'pacifico' => 'freeserif',
        'greatvibes' => 'freeserif',
        'petitformalscript' => 'freeserif',
        'pinyonscript' => 'freeserif',
        'allura' => 'freeserif',
        'tangerine' => 'freeserif',
        'sacramento' => 'freeserif',
        'alexbrush' => 'freeserif',
        'parisienne' => 'freeserif',
        'mrdehaviland' => 'freeserif',
        'italianno' => 'freeserif',
        'mrssaintdelafield' => 'freeserif',
        'bilbo' => 'freeserif',
        'rougescript' => 'freeserif',
        'allisonscript' => 'freeserif',
        'labelleaurore' => 'freeserif',
        'halimun' => 'freeserif',
        // Gothic / Old English. Real TTF (OPTIEngraversOldEnglish.otf)
        // registered from tcpdf_fonts/ via register_custom_font().
        'gotica' => 'gotica',
        // Monospace.
        'monospace' => 'courier',
    ];

    /**
     * Directory holding optional Google Fonts TTF files. Files must be
     * named "<key>__<OriginalFile>.ttf" where <key> matches the value
     * saved in the template editor (e.g. 'lato', 'montserrat').
     *
     * The directory is created on demand by the bin/download_diploma_fonts
     * helper which clones google/fonts and copies the relevant families.
     * It is .gitignore'd so the repo stays light.
     */
    public static function custom_font_dir(): string {
        global $CFG;
        return $CFG->dirroot . '/local/grupomakro_core/tcpdf_fonts';
    }

    /**
     * Look up the TTF file for a given font key inside tcpdf_fonts/ and
     * register it with TCPDF the first time it is requested. Returns the
     * registered font name (the value TCPDF expects on SetFont) or null
     * if no TTF was found.
     *
     * Variable fonts (Google Fonts [wght] / [wdth,wght] files) are NOT
     * supported by TCPDF so they are skipped.
     *
     * @param string $key Normalised font key (e.g. 'lato').
     * @return string|null Registered font name or null.
     */
    public static function register_custom_font(string $key): ?string {
        global $CFG;
        static $cache = [];
        if (isset($cache[$key])) {
            return $cache[$key];
        }
        // Ensure TCPDF core class is available so addTTFfont works when this
        // helper is invoked from contexts that haven't yet bootstrapped it
        // (CLI scripts, AJAX endpoints, etc.).
        if (!class_exists('TCPDF_FONTS')) {
            @require_once($CFG->libdir . '/tcpdf/include/tcpdf_fonts.php');
        }
        if (!class_exists('TCPDF_STATIC')) {
            @require_once($CFG->libdir . '/tcpdf/include/tcpdf_static.php');
        }
        $dir = self::custom_font_dir();
        if (!is_dir($dir)) {
            return null;
        }
        // Prefer a Regular weight TTF first, then any non-variable TTF.
        $ttf = null;
        $candidates = glob($dir . '/' . $key . '__*Regular.ttf') ?: [];
        if (!$candidates) {
            $candidates = glob($dir . '/' . $key . '__*.ttf') ?: [];
        }
        foreach ($candidates as $cand) {
            if (strpos($cand, '[wght]') === false && strpos($cand, '[wdth') === false) {
                $ttf = $cand;
                break;
            }
        }
        if (!$ttf || !is_readable($ttf)) {
            return null;
        }
        try {
            $registered = \TCPDF_FONTS::addTTFfont($ttf, 'TrueTypeUnicode');
            $cache[$key] = $registered;
            return $registered;
        } catch (\Throwable $e) {
            debugging('diploma custom font registration failed for ' . $key
                . ': ' . $e->getMessage(), DEBUG_NORMAL);
            return null;
        }
    }

    /**
     * Name of a face TCPDF already converted for this key, or null.
     *
     * addTTFfont() leaves "<key>__<file>.php" inside the TCPDF fonts folder. The
     * original TTF may be gone (tcpdf_fonts/ is not versioned, and Old English
     * only ships as OTF), but the converted face is the one every diploma
     * issued so far was printed with, so it must win over any substitute.
     *
     * @param string $key Normalised font key (e.g. 'gotica').
     * @return string|null
     */
    public static function converted_font(string $key): ?string {
        global $CFG;
        if ($key === '') {
            return null;
        }
        $dirs = [$CFG->libdir . '/tcpdf/fonts/'];
        if (defined('K_PATH_FONTS')) {
            array_unshift($dirs, K_PATH_FONTS);
        }
        foreach (array_unique($dirs) as $dir) {
            $names = array_map(function ($f) {
                return basename($f, '.php');
            }, glob(rtrim($dir, '/') . '/' . $key . '__*.php') ?: []);
            if ($names) {
                // The regular face has the shortest name: bold and italic add a suffix.
                usort($names, function ($a, $b) {
                    return (strlen($a) <=> strlen($b)) ?: strcmp($a, $b);
                });
                return $names[0];
            }
        }
        return null;
    }

    /**
     * Map a user-supplied font family to a TCPDF-supported core font.
     *
     * If a matching TTF is present in tcpdf_fonts/, that real face is
     * used (registered with TCPDF). Otherwise we fall back to the
     * closest bundled core font.
     */
    public static function resolve_tcpdf_font(string $family): string {
        $key = strtolower(preg_replace('/[^a-z0-9]/i', '', $family));
        // Try the real TTF first.
        $custom = self::register_custom_font($key);
        if ($custom) {
            return $custom;
        }
        $converted = self::converted_font($key);
        if ($converted) {
            return $converted;
        }
        if ($key === 'gotica') {
            // No core face looks like it: better no diploma than one in the wrong typeface.
            throw new \moodle_exception('generalexceptionmessage', 'error', '',
                'Falta en el servidor la letra gotica (Old English) del diploma: avisa a Tecnologia');
        }
        if (isset(self::FONT_MAP[$key])) {
            return self::FONT_MAP[$key];
        }
        // Fallback by category heuristic so a typo or unknown face still
        // produces a readable PDF (serif for serif-ish names, mono for
        // mono-ish names, sans for everything else).
        if (str_contains($key, 'mono') || str_contains($key, 'courier') || str_contains($key, 'console')) {
            return 'courier';
        }
        if (str_contains($key, 'script') || str_contains($key, 'hand') || str_contains($key, 'brush')
            || str_contains($key, 'calli') || str_contains($key, 'vibes') || str_contains($key, 'serif')) {
            return 'freeserif';
        }
        return 'helvetica';
    }

    /**
     * Map a friendly alignment token (left/center/right/justify or the
     * TCPDF single-letter codes) to the single-letter code TCPDF expects
     * on MultiCell / writeHTML etc. Anything unrecognised falls back to
     * 'L' so the renderer never throws an undefined-index notice on
     * legacy rows that might have an empty align column.
     *
     * @param string $align
     * @return string One of 'L', 'C', 'R', 'J'.
     */
    public static function normalize_tcpdf_align(string $align): string {
        $a = strtolower(trim($align));
        switch ($a) {
            case 'l':
            case 'left':
                return 'L';
            case 'c':
            case 'center':
            case 'centre':
                return 'C';
            case 'r':
            case 'right':
                return 'R';
            case 'j':
            case 'justify':
            case 'justified':
                return 'J';
            default:
                return 'L';
        }
    }

    /**
     * Combine the editor's font-weight (and optional font-style) into a
     * TCPDF style string. Accepts 'bold' / 'normal' / numeric weights
     * (300..900) for the weight, plus an optional 'italic' / 'oblique'
     * style hint. Returns something like '', 'B', 'I', or 'BI'.
     */
    public static function normalize_tcpdf_style(string $weight, string $style = ''): string {
        $w = strtolower(trim($weight));
        $s = strtolower(trim($style));
        $bold = false;
        // Named weights.
        if (in_array($w, ['bold', 'bolder', 'black', 'heavy'], true)) {
            $bold = true;
        }
        // Numeric weights (CSS): >= 600 counts as bold.
        if (is_numeric($w) && (int)$w >= 600) {
            $bold = true;
        }
        $italic = in_array($s, ['italic', 'oblique', 'i'], true)
            || in_array($w, ['italic', 'oblique'], true);
        $out = '';
        if ($bold) { $out .= 'B'; }
        if ($italic) { $out .= 'I'; }
        return $out;
    }

    /**
     * Renders a diploma PDF for the given template, fields and user context.
     *
     * @param stdClass $template Template row.
     * @param array<int, stdClass> $fields Template field rows.
     * @param stdClass $user User record.
     * @param stdClass|null $lp Learning plan context.
     * @param stdClass|null $generation Generation row.
     * @param string $verificationurl URL used for the QR code.
     * @return string PDF bytes.
     */
    public function render_pdf(
        stdClass $template,
        array $fields,
        stdClass $user,
        ?stdClass $lp,
        ?stdClass $generation,
        string $verificationurl,
        ?stdClass $course = null
    ): string {
        global $CFG;
        require_once($CFG->libdir . '/tcpdf/tcpdf.php');

        $orientation = ($template->orientation ?? 'landscape') === 'portrait' ? 'P' : 'L';
        $format = [$template->width_mm ?? 297, $template->height_mm ?? 210];

        $pdf = new \TCPDF($orientation, 'mm', $format, true, 'UTF-8', false);
        $pdf->SetCreator('Moodle Grupo Makro');
        $pdf->SetAuthor(fullname($user));
        $pdf->SetTitle('Diploma - ' . ($generation->diploma_number ?? ''));
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetAutoPageBreak(false, 0);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->AddPage();

        // 1) Background image as full-page fill.
        if (!empty($template->background_fileid)) {
            $fs = get_file_storage();
            $file = $fs->get_file_by_id((int)$template->background_fileid);
            if ($file) {
                $tmpdir = make_request_directory();
                $tmpfile = $tmpdir . '/bg_' . $template->id . '_' . $file->get_id() . '.img';
                file_put_contents($tmpfile, $file->get_content());
                $mime = (string)$template->background_mimetype;
                $ext = '';
                if (strpos($mime, 'png') !== false) {
                    $ext = 'PNG';
                } else if (strpos($mime, 'jpeg') !== false || strpos($mime, 'jpg') !== false) {
                    $ext = 'JPEG';
                } else if (strpos($mime, 'webp') !== false) {
                    // Convert webp to jpg via GD if available.
                    $tmpfile = self::convert_webp_to_jpg($tmpfile, $tmpdir);
                    $ext = 'JPEG';
                } else {
                    // Let TCPDF try to autodetect.
                    $ext = '';
                }
                $pdf->Image($tmpfile, 0, 0, (float)$template->width_mm, (float)$template->height_mm, $ext, '', '', false, 300, '', false, false, 0, false, false, false);
                @unlink($tmpfile);
            }
        }

        // 2) Sort fields by z_index then draw each.
        usort($fields, function ($a, $b) {
            return ((int)$a->z_index) <=> ((int)$b->z_index);
        });

        foreach ($fields as $f) {
            $this->draw_field($pdf, $f, $user, $lp, $generation, $verificationurl, (float)$template->width_mm, (float)$template->height_mm, $course);
        }

        return $pdf->Output('', 'S');
    }

    /**
     * Draw a single template field on the PDF.
     */
    private function draw_field(
        \TCPDF $pdf,
        stdClass $f,
        stdClass $user,
        ?stdClass $lp,
        ?stdClass $generation,
        string $verificationurl,
        float $pagew,
        float $pageh,
        ?stdClass $course = null
    ): void {
        $type = (string)$f->field_type;
        $x = (float)$f->x_mm;
        $y = (float)$f->y_mm;
        $w = max(5.0, (float)$f->width_mm);
        $h = max(5.0, (float)$f->height_mm);
        $rotation = (float)$f->rotation;
        $align = self::normalize_tcpdf_align((string)$f->align);
        $family = self::resolve_tcpdf_font((string)$f->font_family);
        $style = self::normalize_tcpdf_style((string)$f->font_weight, (string)($f->font_style ?? ''));
        $fontsize = (float)$f->font_size;
        $lineheight = max(0.8, (float)$f->line_height);
        $color = manager::normalize_color((string)$f->font_color);
        [$r, $g, $b] = self::hex_to_rgb($color);

        // Build content based on field type.
        if ($type === manager::FIELD_QR) {
            $this->draw_qr($pdf, $verificationurl, $x, $y, $w, $h, $rotation);
            return;
        }
        $text = '';
        if ($type === manager::FIELD_VARIABLE) {
            $text = manager::resolve_variable((string)$f->variable_code, $user, $lp, $generation, $course);
        } else if ($type === manager::FIELD_CUSTOM) {
            $text = self::substitute_placeholders((string)$f->custom_text, $user, $lp, $generation, $course);
        } else if ($type === manager::FIELD_STATIC) {
            $text = (string)$f->static_text;
        }
        if ($text === '') {
            return;
        }

        $pdf->SetFont($family, $style, $fontsize, '', false);
        $pdf->SetTextColor($r, $g, $b);
        $pdf->setCellHeightRatio($lineheight);
        // If rotated, use StartTransform/StopTransform so the bounding box stays mm-precise.
        if (abs($rotation) > 0.01) {
            $pdf->StartTransform();
            $pdf->Rotate($rotation, $x + $w / 2.0, $y + $h / 2.0);
        }
        $pdf->SetXY($x, $y);
        // MultiCell keeps text wrapping inside the rotated bbox.
        $pdf->MultiCell($w, $fontsize * 0.4 * $lineheight, $text, 0, $align, false, 1, $x, $y, true, 0, false, true, $h, 'T', false);
        if (abs($rotation) > 0.01) {
            $pdf->StopTransform();
        }
    }

    /**
     * Draw a QR code field with the verification URL.
     */
    private function draw_qr(\TCPDF $pdf, string $url, float $x, float $y, float $w, float $h, float $rotation): void {
        if ($url === '') {
            return;
        }
        $size = min($w, $h);
        $style = [
            'border' => 0,
            'vpadding' => 0,
            'hpadding' => 0,
            'fgcolor' => [0, 0, 0],
            'bgcolor' => [255, 255, 255],
            'module_width' => 1,
            'module_height' => 1,
        ];
        if (abs($rotation) > 0.01) {
            $pdf->StartTransform();
            $pdf->Rotate($rotation, $x + $w / 2.0, $y + $h / 2.0);
        }
        $pdf->write2DBarcode($url, 'QRCODE,Q', $x, $y, $size, $size, $style, 'N');
        if (abs($rotation) > 0.01) {
            $pdf->StopTransform();
        }
    }

    /**
     * Substitute {{var}} tokens inside a custom text with the value from manager.
     */
    public static function substitute_placeholders(string $text, stdClass $user, ?stdClass $lp, ?stdClass $generation, ?stdClass $course = null): string {
        return preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', function ($m) use ($user, $lp, $generation, $course) {
            $code = strtolower($m[1]);
            return manager::resolve_variable($code, $user, $lp, $generation, $course);
        }, $text);
    }

    /**
     * Convert a #RRGGBB hex into [r,g,b] (0..255 ints).
     *
     * @return array{0:int,1:int,2:int}
     */
    private static function hex_to_rgb(string $hex): array {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (strlen($hex) !== 6) {
            return [0, 0, 0];
        }
        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    /**
     * Best-effort WebP to JPEG conversion so TCPDF can embed the background.
     *
     * @param string $srcpath Absolute path to the source webp file.
     * @param string $tmpdir Temporary directory for the converted file.
     * @return string Absolute path to a JPEG file (same as src if conversion failed).
     */
    private static function convert_webp_to_jpg(string $srcpath, string $tmpdir): string {
        if (!function_exists('imagecreatefromwebp') || !function_exists('imagejpeg')) {
            return $srcpath;
        }
        $img = @imagecreatefromwebp($srcpath);
        if (!$img) {
            return $srcpath;
        }
        $outpath = $tmpdir . '/bg_' . uniqid('', true) . '.jpg';
        imagejpeg($img, $outpath, 90);
        imagedestroy($img);
        return file_exists($outpath) ? $outpath : $srcpath;
    }
}
