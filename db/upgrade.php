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
 * Plugin upgrade steps are defined here.
 *
 * @package     local_grupomakro_core
 * @category    upgrade
 * @copyright   2022 Gilson RicnÃ¢â€Å“ÃƒÂ¢Ã¢â€Â¬Ã¢â€â€šn <gilson.rincon@soluttoconsulting.com>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Require the upgradelib.php file.
require_once($CFG->dirroot . '/local/grupomakro_core/db/upgradelib.php');
require_once($CFG->dirroot . '/local/grupomakro_core/locallib.php');

/**
 * Execute local_soluttolms_core upgrade from the given old version.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_grupomakro_core_upgrade($oldversion) {
    
    // Create the new roles.
    create_roles();
    // Creating the new custom user fields.
    create_custom_user_fields();
    global $DB, $CFG;
    $dbman = $DB->get_manager();
    if ($oldversion < 20230306003) {
    
        // Define table gmk_class to be created.
        $table = new xmldb_table('gmk_class');
    
        // Adding fields to table gmk_class.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '128', null, XMLDB_NOTNULL, null, null);
        $table->add_field('type', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, null);
        $table->add_field('instance', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, null);
        $table->add_field('learningplanid', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, null);
        $table->add_field('periodid', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, null);
        $table->add_field('instructorid', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, null);
        $table->add_field('inittime', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('endtime', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('classdays', XMLDB_TYPE_CHAR, '13', null, XMLDB_NOTNULL, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    
        // Adding keys to table gmk_class.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
    
        // Conditionally launch create table for gmk_class.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
    
        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20230306003, 'local', 'grupomakro_core');
    }
    
    if ($oldversion < 20230306007) {

        // Define field groupid to be added to gmk_class.
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field('groupid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'timemodified');

        // Conditionally launch add field groupid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field bbbclassroomid to be added to gmk_class.
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field('bbbclassroomid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'groupid');

        // Conditionally launch add field bbbclassroomid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20230306007, 'local', 'grupomakro_core');
    }
    if ($oldversion < 20230329002) {

        // Define field coursesectionid to be added to gmk_class.
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field('coursesectionid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'bbbclassroomid');

        // Conditionally launch add field coursesectionid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20230329002, 'local', 'grupomakro_core');
    }
    
    if ($oldversion < 20230329007) {

        // Define table gmk_teacher_disponibility to be created.
        $table = new xmldb_table('gmk_teacher_disponibility');

        // Adding fields to table gmk_teacher_disponibility.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('disp_monday', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('disp_tuesday', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('disp_wednesday', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('disp_thursday', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('disp_friday', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('disp_saturday', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('disp_sunday', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);

        // Adding keys to table gmk_teacher_disponibility.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Conditionally launch create table for gmk_teacher_disponibility.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20230329007, 'local', 'grupomakro_core');
    }
    
     if ($oldversion < 20230329013) {

        // Define table gmk_reschedule_causes to be created.
        $table = new xmldb_table('gmk_reschedule_causes');

        // Adding fields to table gmk_reschedule_causes.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('causeshortname', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, null);
        $table->add_field('causename', XMLDB_TYPE_CHAR, '200', null, XMLDB_NOTNULL, null, null);

        // Adding keys to table gmk_reschedule_causes.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Conditionally launch create table for gmk_reschedule_causes.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20230329013, 'local', 'grupomakro_core');
    }
    
    if ($oldversion < 20230329014) {

        // Define table gmk_institution to be created.
        $table = new xmldb_table('gmk_institution');

        // Adding fields to table gmk_institution.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('name', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $table->add_field('institutionid', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null);

        // Adding keys to table gmk_institution.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Conditionally launch create table for gmk_institution.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        
        // Define table gmk_institution_contract to be created.
        $table = new xmldb_table('gmk_institution_contract');

        // Adding fields to table gmk_institution_contract.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('initdate', XMLDB_TYPE_INTEGER, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('expectedenddate', XMLDB_TYPE_INTEGER, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('budget', XMLDB_TYPE_NUMBER, '20, 2', null, XMLDB_NOTNULL, null, null);
        $table->add_field('billingcondition', XMLDB_TYPE_INTEGER, '3', null, XMLDB_NOTNULL, null, null);
        $table->add_field('institutionid', XMLDB_TYPE_INTEGER, '20', null, XMLDB_NOTNULL, null, null);

        // Adding keys to table gmk_institution_contract.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Conditionally launch create table for gmk_institution_contract.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        
        // Define table gmk_contract_user to be created.
        $table = new xmldb_table('gmk_contract_user');

        // Adding fields to table gmk_contract_user.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('contractids', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseids', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);

        // Adding keys to table gmk_contract_user.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Conditionally launch create table for gmk_contract_user.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        
        // Define field coursesectionid to be dropped from gmk_class.
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field('bbbclassroomid');

        // Conditionally launch drop field coursesectionid.
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20230329014, 'local', 'grupomakro_core');
    }
    
     if ($oldversion < 20230329016) {

        // Define field contractid to be added to gmk_institution_contract.
        $table = new xmldb_table('gmk_institution_contract');
        $field = new xmldb_field('contractid', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null, 'institutionid');

        // Conditionally launch add field contractid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20230329016, 'local', 'grupomakro_core');
    }
    
    if ($oldversion < 20230329017) {

        // Changing type of field contractids on table gmk_contract_user to char.
        $table = new xmldb_table('gmk_contract_user');
        $field = new xmldb_field('contractids', XMLDB_TYPE_CHAR, '128', null, XMLDB_NOTNULL, null, null, 'userid');

        // Launch change of type for field contractids.
        $dbman->change_field_type($table, $field);

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20230329017, 'local', 'grupomakro_core');
    }
  if ($oldversion < 20230329018) {
    
        // Rename field contractid on table gmk_contract_user to NEWNAMEGOESHERE.
        $table = new xmldb_table('gmk_contract_user');
        $field = new xmldb_field('contractids', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null, 'userid');
    
        // Launch rename field contractid.
        $dbman->rename_field($table, $field, 'contractid');
        
        // Changing type of field courseids on table gmk_contract_user to char.
        $table = new xmldb_table('gmk_contract_user');
        $field = new xmldb_field('courseids', XMLDB_TYPE_CHAR, '256', null, XMLDB_NOTNULL, null, null, 'contractid');

        // Launch change of type for field courseids.
        $dbman->change_field_type($table, $field);

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20230329018, 'local', 'grupomakro_core');

    }
    
    if ($oldversion < 20230329019) {
    
        // Rename field contractid on table gmk_contract_user to NEWNAMEGOESHERE.
        $table = new xmldb_table('gmk_contract_user');
        $field = new xmldb_field('courseids', XMLDB_TYPE_CHAR, '256', null, XMLDB_NOTNULL, null, null, 'userid');
    
        // Launch rename field contractid.
        $dbman->rename_field($table, $field, 'courseid');

        $field = new xmldb_field('courseid', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, null, 'contractid');

        // Launch change of type for field courseids.
        $dbman->change_field_type($table, $field);

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20230329019, 'local', 'grupomakro_core');

    }
    
     if ($oldversion < 20230329020) {

        // Define table gmk_contract_enrol_link to be created.
        $table = new xmldb_table('gmk_contract_enrol_link');

        // Adding fields to table gmk_contract_enrol_link.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('contractid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('token', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null);
        $table->add_field('expirationdate', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null);

        // Adding keys to table gmk_contract_enrol_link.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Conditionally launch create table for gmk_contract_enrol_link.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20230329020, 'local', 'grupomakro_core');
    }
    
    if ($oldversion < 20230623000) {

        // Define table gmk_class_session to be created.
        $table = new xmldb_table('gmk_class_session');

        // Adding fields to table gmk_class_session.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('classid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('sessionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('sessiontype', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('classroomid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('classroomsessionid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('startdate', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null);
        $table->add_field('enddate', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null);

        // Adding keys to table gmk_class_session.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Conditionally launch create table for gmk_class_session.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20230623000, 'local', 'grupomakro_core');
    }
    if ($oldversion < 20230627000) {

        // Define field classroomid to be added to gmk_class.
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field('classroomid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'coursesectionid');

        // Conditionally launch add field classroomid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20230627000, 'local', 'grupomakro_core');
    }
     if ($oldversion < 20230823000) {

        // Define field classroomcapacity to be added to gmk_class.
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field('classroomcapacity', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '40', 'classroomid');

        // Conditionally launch add field classroomcapacity.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20230823000, 'local', 'grupomakro_core');
        
        
        // Define table gmk_class_queue to be created.
        $table = new xmldb_table('gmk_class_queue');

        // Adding fields to table gmk_class_queue.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('classid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);

        // Adding keys to table gmk_class_queue.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Conditionally launch create table for gmk_class_queue.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20230823000, 'local', 'grupomakro_core');
    }
    
    if ($oldversion < 20230828000) {

        //Defined computed fields to be stored in the database in order to reduce computation
        
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field('typelabel', XMLDB_TYPE_CHAR, '15', null, null, null, null, 'classroomcapacity');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('corecourseid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'typelabel');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('instructorlpid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'corecourseid');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('instructorname', XMLDB_TYPE_CHAR, '128', null, null, null, null, 'instructorlpid');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('inithourformatted', XMLDB_TYPE_CHAR, '10', null, null, null, null, 'instructorname');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('endhourformatted', XMLDB_TYPE_CHAR, '10', null, null, null, null, 'inithourformatted');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('inittimets', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'endhourformatted');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('endtimets', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'inittimets');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('classduration', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'endtimets');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('companyname', XMLDB_TYPE_CHAR, '128', null, null, null, null, 'classduration');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('companycode', XMLDB_TYPE_CHAR, '30', null, null, null, null, 'companyname');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20230828000, 'local', 'grupomakro_core');
    }
    
    if ($oldversion < 20230913000) {

        // Define table gmk_class_pre_registration to be created.
        $table = new xmldb_table('gmk_class_pre_registration');

        // Adding fields to table gmk_class_pre_registration.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('classid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);

        // Adding keys to table gmk_class_pre_registration.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Conditionally launch create table for gmk_class_pre_registration.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        
        // Define table gmk_class_approval_message to be created.
        $table = new xmldb_table('gmk_class_approval_message');

        // Adding fields to table gmk_class_approval_message.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('classid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('approvalmessage', XMLDB_TYPE_TEXT, null, null, null, null, null);

        // Adding keys to table gmk_class_approval_message.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Conditionally launch create table for gmk_class_approval_message.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        
         // Define table gmk_class_deletion_message to be created.
        $table = new xmldb_table('gmk_class_deletion_message');

        // Adding fields to table gmk_class_deletion_message.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('classid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('deletionmessage', XMLDB_TYPE_TEXT, null, null, null, null, null);

        // Adding keys to table gmk_class_deletion_message.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Conditionally launch create table for gmk_class_deletion_message.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20230913000, 'local', 'grupomakro_core');
    }
    if ($oldversion < 20230919001) {

        // Define field approved to be added to gmk_class.
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field('approved', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'companycode');

        // Conditionally launch add field approved.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20230919001, 'local', 'grupomakro_core');
    }
    if ($oldversion < 20230921000) {

        // Define field closed to be added to gmk_class.
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field('closed', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'approved');

        // Conditionally launch add field closed.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // Define field instructorname to be dropped from gmk_class.
        $field = new xmldb_field('instructorname');

        // Conditionally launch drop field instructorname.
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20230921000, 'local', 'grupomakro_core');
    }
    if ($oldversion < 20231019000) {

        // Define field subperiodid to be added to gmk_class.
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field('subperiodid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'closed');

        // Conditionally launch add field subperiodid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        
        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20231019000, 'local', 'grupomakro_core');
    }
    if ($oldversion < 20231030000) {
        
        // Define table gmk_teacher_skill_relation to be created.
        $table = new xmldb_table('gmk_teacher_skill_relation');

        // Adding fields to table gmk_teacher_skill_relation.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('skillid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('academicperiodid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table gmk_teacher_skill_relation.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Conditionally launch create table for gmk_teacher_skill_relation.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        
        // Define table gmk_teacher_skill to be created.
        $table = new xmldb_table('gmk_teacher_skill');

        // Adding fields to table gmk_teacher_skill.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '64', null, null, null, null);
        $table->add_field('shortname', XMLDB_TYPE_CHAR, '16', null, null, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table gmk_teacher_skill.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Conditionally launch create table for gmk_teacher_skill.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        
        // Define field academicperiodid to be added to gmk_teacher_disponibility.
        $table = new xmldb_table('gmk_teacher_disponibility');
        $field = new xmldb_field('academicperiodid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'disp_sunday');

        // Conditionally launch add field academicperiodid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20231030000, 'local', 'grupomakro_core');
    }
    if ($oldversion < 20231127000) {

        // Define table gmk_course_progre to be created.
        $table = new xmldb_table('gmk_course_progre');

        // Adding fields to table gmk_course_progre.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('periodid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('periodname', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, 'unnamed');
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('coursename', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, 'unnamed');
        $table->add_field('progress', XMLDB_TYPE_NUMBER, '3, 2', null, null, null, '0.0');
        $table->add_field('grade', XMLDB_TYPE_NUMBER, '3, 2', null, XMLDB_NOTNULL, null, '0.0');
        $table->add_field('credits', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('prerequisites', XMLDB_TYPE_CHAR, '64', null, null, null, null);
        $table->add_field('tc', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('practicalhours', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('teoricalhours', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('learningplanid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('status', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table gmk_course_progre.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Conditionally launch create table for gmk_course_progre.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20231127000, 'local', 'grupomakro_core');
    }
    if ($oldversion < 20231127001) {

        // Define field bbbmoduleids to be added to gmk_class.
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field('bbbmoduleids', XMLDB_TYPE_TEXT, null, null, null, null, null, 'subperiodid');

        // Conditionally launch add field bbbmoduleids.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20231127001, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20231127002) {

        // Define field attendancemoduleid to be added to gmk_class.
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field('attendancemoduleid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'bbbmoduleids');

        // Conditionally launch add field attendancemoduleid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20231127002, 'local', 'grupomakro_core');
    }
    if ($oldversion < 20231207000) {

        // Define field classid to be added to gmk_course_progre.
        $table = new xmldb_table('gmk_course_progre');
        $classIdField = new xmldb_field('classid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'status');
        $groupIdField = new xmldb_field('groupid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'classid');

        // Conditionally launch add field classid.
        if (!$dbman->field_exists($table, $classIdField)) {
            $dbman->add_field($table, $classIdField);
        }
        if (!$dbman->field_exists($table, $groupIdField)) {
            $dbman->add_field($table, $groupIdField);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20231207000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20240102000) {

        // Define table gmk_academic_calendar to be created.
        $table = new xmldb_table('gmk_academic_calendar');

        // Adding fields to table gmk_academic_calendar.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('academicperiodid', XMLDB_TYPE_CHAR, '8', null, XMLDB_NOTNULL, null, null);
        $table->add_field('period', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, null);
        $table->add_field('year', XMLDB_TYPE_CHAR, '4', null, XMLDB_NOTNULL, null, null);
        $table->add_field('yearquarter', XMLDB_TYPE_CHAR, '1', null, XMLDB_NOTNULL, null, null);
        $table->add_field('bimester', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, null);
        $table->add_field('bimesternumber', XMLDB_TYPE_CHAR, '1', null, XMLDB_NOTNULL, null, null);
        $table->add_field('periodstart', XMLDB_TYPE_INTEGER, '16', null, XMLDB_NOTNULL, null, null);
        $table->add_field('periodend', XMLDB_TYPE_INTEGER, '16', null, XMLDB_NOTNULL, null, null);
        $table->add_field('induction', XMLDB_TYPE_INTEGER, '16', null, XMLDB_NOTNULL, null, null);
        $table->add_field('finalexamfrom', XMLDB_TYPE_INTEGER, '16', null, XMLDB_NOTNULL, null, null);
        $table->add_field('finalexamuntil', XMLDB_TYPE_INTEGER, '16', null, XMLDB_NOTNULL, null, null);
        $table->add_field('loadnotesandclosesubjects', XMLDB_TYPE_INTEGER, '16', null, XMLDB_NOTNULL, null, null);
        $table->add_field('delivoflistforrevalbyteach', XMLDB_TYPE_INTEGER, '16', null, XMLDB_NOTNULL, null, null);
        $table->add_field('notiftostudforrevalidations', XMLDB_TYPE_INTEGER, '16', null, XMLDB_NOTNULL, null, null);
        $table->add_field('deadlforpayofrevalidations', XMLDB_TYPE_INTEGER, '16', null, XMLDB_NOTNULL, null, null);
        $table->add_field('revalidationprocess', XMLDB_TYPE_INTEGER, '16', null, XMLDB_NOTNULL, null, null);
        $table->add_field('registrationsfrom', XMLDB_TYPE_INTEGER, '16', null, null, null, '0');
        $table->add_field('registrationsuntil', XMLDB_TYPE_INTEGER, '16', null, null, null, '0');
        $table->add_field('graduationdate', XMLDB_TYPE_INTEGER, '16', null, null, null, '0');

        // Adding keys to table gmk_academic_calendar.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table for gmk_academic_calendar.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20240102000, 'local', 'grupomakro_core');
    }
    if ($oldversion < 20240102001) {

        // Define field usermodified to be added to gmk_academic_calendar.
        $table = new xmldb_table('gmk_academic_calendar');
        $field = new xmldb_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'graduationdate');

        // Conditionally launch add field usermodified.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        
        $field = new xmldb_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'usermodified');

        // Conditionally launch add field timecreated.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        
        $field = new xmldb_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'timecreated');

        // Conditionally launch add field timemodified.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20240102001, 'local', 'grupomakro_core');
    }
    
    if ($oldversion < 20240709005) {

        // Define table gmk_class to be updated.
        $table = new xmldb_table('gmk_class');

        // Define field initdate to be added to gmk_class.
        $field = new xmldb_field('initdate', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'closed');

        // Conditionally launch add field initdate.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field enddate to be added to gmk_class.
        $field = new xmldb_field('enddate', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'initdate');
        
        // Conditionally launch add field enddate.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20240709005, 'local', 'grupomakro_core');
    }
    
    if ($oldversion < 20240116000) {

        // Define field usermodified to be added to gmk_academic_calendar.
        $table = new xmldb_table('local_grupomakro_attendance');
        
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('sessionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('studentid', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseid', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timetaken', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, null);
        $table->add_field('takenby', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, null);
        
        // Adding keys to table gmk_academic_calendar.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        
        // Conditionally launch create table for gmk_academic_calendar.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20240116000, 'local', 'grupomakro_core');
    }
    
    if ($oldversion < 20240116001) {

        // Define field usermodified to be added to gmk_academic_calendar.
        $table = new xmldb_table('local_grupomakro_attendance');
        $field = new xmldb_field('timetaken', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'takensession');

        // Conditionally launch add field usermodified.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20240116001, 'local', 'grupomakro_core');
    }
    
    if ($oldversion < 20240122000) {

        // Define field instance to be dropped from gmk_class.
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field('instance');

        // Conditionally launch drop field instance.
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20240122000, 'local', 'grupomakro_core');
    }
    if ($oldversion < 20240122001) {

        // Define field companyname to be dropped from gmk_class.
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field('companyname');

        // Conditionally launch drop field companyname.
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }
        
        // Define field companycode to be dropped from gmk_class.
        $field = new xmldb_field('companycode');
        
        // Conditionally launch drop field companycode.
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }
        
        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20240122001, 'local', 'grupomakro_core');
    }
    if ($oldversion < 20240129000) {
        
        // Define table gmk_attendance_temp to be renamed to gmk_attendance_temp.
        $table = new xmldb_table('local_grupomakro_attendance');

        // Launch rename table for gmk_attendance_temp.
        $dbman->rename_table($table, 'gmk_attendance_temp');

        // Changing type of field courseid on table gmk_attendance_temp to int.
        $table = new xmldb_table('gmk_attendance_temp');
        $field = new xmldb_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'studentid');

        // Launch change of type for field courseid.
        $dbman->change_field_type($table, $field);

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20240129000, 'local', 'grupomakro_core');
    }
    
    if ($oldversion < 20240130000) {

        // Define table gmk_bbb_attendance_relation to be created.
        $table = new xmldb_table('gmk_bbb_attendance_relation');

        // Adding fields to table gmk_bbb_attendance_relation.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('attendancesessionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('bbbmoduleid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('classid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table gmk_bbb_attendance_relation.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Conditionally launch create table for gmk_bbb_attendance_relation.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20240130000, 'local', 'grupomakro_core');
    }
  if ($oldversion < 20240130001) {

        // Define field attendancemoduleid to be added to gmk_bbb_attendance_relation.
        $table = new xmldb_table('gmk_bbb_attendance_relation');
        $field = new xmldb_field('attendancemoduleid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'timemodified');

        // Conditionally launch add field attendancemoduleid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        
        $field = new xmldb_field('attendanceid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'attendancemoduleid');

        // Conditionally launch add field attendanceid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        
        $field = new xmldb_field('sectionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'attendanceid');

        // Conditionally launch add field attendanceid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        
        // Define field companyname to be dropped from gmk_class.
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field('bbbmoduleids');

        // Conditionally launch drop field companyname.
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20240130001, 'local', 'grupomakro_core');
    }
    
    if ($oldversion < 20240327000) {

        // Define field bbbmoduleids to be added to gmk_class.
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field('bbbmoduleids', XMLDB_TYPE_TEXT, null, null, null, null, null, 'attendancemoduleid');

        // Conditionally launch add field bbbmoduleids.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20240327000, 'local', 'grupomakro_core');
    }   
    if ($oldversion < 20240429000) {

        // Define field gradecategoryid to be added to gmk_class.
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field('gradecategoryid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'bbbmoduleids');

        // Conditionally launch add field gradecategoryid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20240429000, 'local', 'grupomakro_core');
    }
    if ($oldversion < 20240512000) {

        // Define field bbbid to be added to gmk_bbb_attendance_relation.
        $table = new xmldb_table('gmk_bbb_attendance_relation');
        $field = new xmldb_field('bbbid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'sectionid');

        // Conditionally launch add field bbbid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20240512000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20240709000) {

        // Changing precision of field name on table gmk_teacher_skill to (128).
        $table = new xmldb_table('gmk_teacher_skill');
        $field = new xmldb_field('name', XMLDB_TYPE_CHAR, '128', null, null, null, null, 'id');

        // Launch change of precision for field name.
        $dbman->change_field_precision($table, $field);

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20240709000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20240709003) {

        // Define field courseid to be added to gmk_teacher_skill.
        $table = new xmldb_table('gmk_teacher_skill');
        $field = new xmldb_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'timemodified');

        // Conditionally launch add field courseid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20240709003, 'local', 'grupomakro_core');
    }
    if ($oldversion < 20240709004) {

        // Changing the default of field groupid on table gmk_class to 0.
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field('groupid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'timemodified');

        // Launch change of default for field groupid.
        $dbman->change_field_default($table, $field);

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20240709004, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20251218006) {

        // Define field initdate to be added to gmk_class.
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field('initdate', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'endtime');

        // Conditionally launch add field initdate.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field enddate to be added to gmk_class.
        $field = new xmldb_field('enddate', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'initdate');

        // Conditionally launch add field enddate.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20251218006, 'local', 'grupomakro_core');
    }
    if ($oldversion < 20251230001) {
        $table = new xmldb_table('gmk_course_progre');
        
        // Changing precision of field progress on table gmk_course_progre to (5, 2).
        $fieldProgress = new xmldb_field('progress', XMLDB_TYPE_NUMBER, '5, 2', null, null, null, '0.0', 'coursename');
        if ($dbman->field_exists($table, $fieldProgress)) {
            $dbman->change_field_precision($table, $fieldProgress);
        }

        // Changing precision of field grade on table gmk_course_progre to (5, 2).
        $fieldGrade = new xmldb_field('grade', XMLDB_TYPE_NUMBER, '5, 2', null, XMLDB_NOTNULL, null, '0.0', 'progress');
        if ($dbman->field_exists($table, $fieldGrade)) {
            $dbman->change_field_precision($table, $fieldGrade);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20251230001, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260102001) {

        // Define table gmk_financial_status to be created.
        $table = new xmldb_table('gmk_financial_status');

        // Adding fields to table gmk_financial_status.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'none');
        $table->add_field('reason', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('json_data', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('lastupdated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table gmk_financial_status.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);

        // Adding indexes to table gmk_financial_status.
        $table->add_index('status_idx', XMLDB_INDEX_NOTUNIQUE, ['status']);

        // Conditionally launch create table for gmk_financial_status.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20260102001, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260102002) {
        $table = new xmldb_table('gmk_financial_status');

        // Drop index first to avoid dependency error
        $index = new xmldb_index('status_idx', XMLDB_INDEX_NOTUNIQUE, ['status']);
        if ($dbman->index_exists($table, $index)) {
            $dbman->drop_index($table, $index);
        }

        // Change status field to char(50)
        $fieldStatus = new xmldb_field('status', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, 'none', 'userid');
        if ($dbman->field_exists($table, $fieldStatus)) {
            $dbman->change_field_precision($table, $fieldStatus);
        }

        // Recreate index
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Change reason field to char(255)
        $fieldReason = new xmldb_field('reason', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'status');
        if ($dbman->field_exists($table, $fieldReason)) {
            $dbman->change_field_precision($table, $fieldReason);
        }

        upgrade_plugin_savepoint(true, 20260102002, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260105001) {

        // Define table gmk_academic_periods to be created.
        $table = new xmldb_table('gmk_academic_periods');

        // Adding fields to table gmk_academic_periods.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $table->add_field('startdate', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('enddate', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('status', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table gmk_academic_periods.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        // Conditionally launch create table for gmk_academic_periods.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Define table gmk_academic_planning to be created.
        $table = new xmldb_table('gmk_academic_planning');

        // Adding fields to table gmk_academic_planning.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('academicperiodid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('learningplanid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('periodid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('projected_students', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('status', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table gmk_academic_planning.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('academicperiodid', XMLDB_KEY_FOREIGN, ['academicperiodid'], 'gmk_academic_periods', ['id']);

        // Conditionally launch create table for gmk_academic_planning.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20260105001, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260212000) {

        // Define field block1start to be added to gmk_academic_calendar.
        $table = new xmldb_table('gmk_academic_calendar');
        $field1 = new xmldb_field('block1start', XMLDB_TYPE_INTEGER, '16', null, null, null, '0', 'graduationdate');
        $field2 = new xmldb_field('block1end', XMLDB_TYPE_INTEGER, '16', null, null, null, '0', 'block1start');
        $field3 = new xmldb_field('block2start', XMLDB_TYPE_INTEGER, '16', null, null, null, '0', 'block1end');
        $field4 = new xmldb_field('block2end', XMLDB_TYPE_INTEGER, '16', null, null, null, '0', 'block2start');
        $field5 = new xmldb_field('hassubperiods', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'block2end');

        if (!$dbman->field_exists($table, $field1)) {
            $dbman->add_field($table, $field1);
        }
        if (!$dbman->field_exists($table, $field2)) {
            $dbman->add_field($table, $field2);
        }
        if (!$dbman->field_exists($table, $field3)) {
            $dbman->add_field($table, $field3);
        }
        if (!$dbman->field_exists($table, $field4)) {
            $dbman->add_field($table, $field4);
        }
        if (!$dbman->field_exists($table, $field5)) {
            $dbman->add_field($table, $field5);
        }

        // Define table gmk_academic_period_lps to be created.
        $tableLp = new xmldb_table('gmk_academic_period_lps');
        $tableLp->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $tableLp->add_field('academicperiodid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $tableLp->add_field('learningplanid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $tableLp->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $tableLp->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $tableLp->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $tableLp->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        if (!$dbman->table_exists($tableLp)) {
            $dbman->create_table($tableLp);
        }

        // Define table gmk_student_suspension to be created.
        $tableSusp = new xmldb_table('gmk_student_suspension');
        $tableSusp->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $tableSusp->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $tableSusp->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $tableSusp->add_field('reason', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $tableSusp->add_field('targetperiodid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $tableSusp->add_field('active_courses_dropped', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $tableSusp->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $tableSusp->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $tableSusp->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $tableSusp->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        if (!$dbman->table_exists($tableSusp)) {
            $dbman->create_table($tableSusp);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20260212000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260212001) {

        // 1. Define table gmk_classrooms
        $table = new xmldb_table('gmk_classrooms');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
        $table->add_field('capacity', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '40');
        $table->add_field('type', XMLDB_TYPE_CHAR, '20', null, null, null, 'general');
        $table->add_field('active', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_index('active_idx', XMLDB_INDEX_NOTUNIQUE, ['active']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // 2. Define table gmk_holidays
        $table = new xmldb_table('gmk_holidays');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('academicperiodid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('date', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('type', XMLDB_TYPE_CHAR, '20', null, null, null, 'feriado');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_index('academicperiod_idx', XMLDB_INDEX_NOTUNIQUE, ['academicperiodid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // 3. Define table gmk_subject_loads
        $table = new xmldb_table('gmk_subject_loads');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('academicperiodid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('subjectname', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('total_hours', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '64');
        $table->add_field('intensity', XMLDB_TYPE_NUMBER, '4, 2', null, null, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_index('academicperiod_idx', XMLDB_INDEX_NOTUNIQUE, ['academicperiodid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // 4. Define table gmk_class_schedules
        $table = new xmldb_table('gmk_class_schedules');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('classid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('day', XMLDB_TYPE_CHAR, '15', null, XMLDB_NOTNULL, null, null);
        $table->add_field('start_time', XMLDB_TYPE_CHAR, '5', null, XMLDB_NOTNULL, null, null);
        $table->add_field('end_time', XMLDB_TYPE_CHAR, '5', null, XMLDB_NOTNULL, null, null);
        $table->add_field('classroomid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('class_fk', XMLDB_KEY_FOREIGN, ['classid'], 'gmk_class', ['id']);
        $table->add_key('classroom_fk', XMLDB_KEY_FOREIGN, ['classroomid'], 'gmk_classrooms', ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // 5. Define table gmk_academic_projections
        $table = new xmldb_table('gmk_academic_projections');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('academicperiodid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('career', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
        $table->add_field('shift', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('count', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_index('academicperiod_idx', XMLDB_INDEX_NOTUNIQUE, ['academicperiodid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20260212001, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260220000) {
        // Define table gmk_academic_deferrals to be created.
        $table = new xmldb_table('gmk_academic_deferrals');

        // Adding fields to table gmk_academic_deferrals.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('academicperiodid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('career', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('shift', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('current_level', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('target_period_index', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table gmk_academic_deferrals.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_index('academicperiod_idx', XMLDB_INDEX_NOTUNIQUE, ['academicperiodid']);

        // Conditionally launch create table for gmk_academic_deferrals.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20260220000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260220001) {

        // Define field configsettings to be added to gmk_academic_periods
        $table = new xmldb_table('gmk_academic_periods');
        $field = new xmldb_field('configsettings', XMLDB_TYPE_TEXT, null, null, null, null, null, null);

        // Conditionally launch add field configsettings The
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20260220001, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260220003) {
        // Define table gmk_planning_period_maps to be created.
        $table = new xmldb_table('gmk_planning_period_maps');

        // Adding fields to table gmk_planning_period_maps.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('base_period_id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('relative_index', XMLDB_TYPE_INTEGER, '3', null, XMLDB_NOTNULL, null, null);
        $table->add_field('target_period_id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table gmk_planning_period_maps.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('base_period_id', XMLDB_KEY_FOREIGN, ['base_period_id'], 'gmk_academic_periods', ['id']);
        $table->add_key('target_period_id', XMLDB_KEY_FOREIGN, ['target_period_id'], 'gmk_academic_periods', ['id']);

        // Adding indexes to table gmk_planning_period_maps.
        $table->add_index('base_index_idx', XMLDB_INDEX_UNIQUE, ['base_period_id', 'relative_index']);

        // Conditionally launch create table for gmk_planning_period_maps.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20260220003, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260221000) {

        // Define fields to be added to gmk_class.
        $table = new xmldb_table('gmk_class');
        
        $field_shift = new xmldb_field('shift', XMLDB_TYPE_CHAR, '50', null, null, null, null, 'gradecategoryid');
        $field_level = new xmldb_field('level_label', XMLDB_TYPE_CHAR, '100', null, null, null, null, 'shift');
        $field_career = new xmldb_field('career_label', XMLDB_TYPE_TEXT, null, null, null, null, null, 'level_label');

        // Conditionally launch add field shift.
        if (!$dbman->field_exists($table, $field_shift)) {
            $dbman->add_field($table, $field_shift);
        }

        // Conditionally launch add field level_label.
        if (!$dbman->field_exists($table, $field_level)) {
            $dbman->add_field($table, $field_level);
        }

        // Conditionally launch add field career_label.
        if (!$dbman->field_exists($table, $field_career)) {
            $dbman->add_field($table, $field_career);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20260221000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260221001) {

        // Changing the type of field userid on table gmk_class_queue to char.
        $table = new xmldb_table('gmk_class_queue');
        $field = new xmldb_field('userid', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null, 'timemodified');

        // Launch change of type for field userid.
        $dbman->change_field_type($table, $field);

        // Changing the type of field userid on table gmk_class_pre_registration to char.
        $table = new xmldb_table('gmk_class_pre_registration');
        $field = new xmldb_field('userid', XMLDB_TYPE_CHAR, '100', null, null, null, null, 'timemodified');

        // Launch change of type for field userid.
        $dbman->change_field_type($table, $field);

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20260221001, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260221002) {

        // Changing the type of field level_label on table gmk_class to text.
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field('level_label', XMLDB_TYPE_TEXT, null, null, null, null, null, 'shift');

        // Launch change of type for field level_label.
        $dbman->change_field_type($table, $field);

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20260221002, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260221003) {

        // Define field excluded_dates to be added to gmk_class_schedules.
        $table = new xmldb_table('gmk_class_schedules');
        $field = new xmldb_field('excluded_dates', XMLDB_TYPE_TEXT, null, null, null, null, null, 'timemodified');

        // Conditionally launch add field excluded_dates.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20260221003, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260224000) {

        // Define field draft_schedules to be added to gmk_academic_periods.
        $table = new xmldb_table('gmk_academic_periods');
        $field = new xmldb_field('draft_schedules', XMLDB_TYPE_TEXT, 'big', null, null, null, null, 'configsettings');

        // Conditionally launch add field draft_schedules.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20260224000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260226000) {

        // Define field coursename to be expanded in gmk_course_progre.
        $table = new xmldb_table('gmk_course_progre');
        $field = new xmldb_field('coursename', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, 'unnamed', 'courseid');

        // Conditionally expand field coursename from 64 to 255 characters.
        if ($dbman->field_exists($table, $field)) {
            $dbman->change_field_precision($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20260226000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260226001) {
        // Define field status to be expanded in gmk_course_progre.
        $table = new xmldb_table('gmk_course_progre');
        $field = new xmldb_field('status', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0', 'learningplanid');

        // Conditionally expand field status from 1 to 2 digits.
        if ($dbman->field_exists($table, $field)) {
            $dbman->change_field_precision($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20260226001, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260304000) {
        // Add assigned_dates column to gmk_class_schedules to store planning-board session dates.
        $table = new xmldb_table('gmk_class_schedules');
        $field = new xmldb_field('assigned_dates', XMLDB_TYPE_TEXT, null, null, null, null, null, 'excluded_dates');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20260304000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260310000) {
        // Create gmk_grace_period table for first-login grace periods.
        $table = new xmldb_table('gmk_grace_period');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('documentnumber', XMLDB_TYPE_CHAR, '50');
        $table->add_field('graceuntil', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userid', XMLDB_KEY_UNIQUE, ['userid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        upgrade_plugin_savepoint(true, 20260310000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260323000) {
        // Letter types catalog.
        $table = new xmldb_table('gmk_letter_type');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('code', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL);
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL);
        $table->add_field('warningtext', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('cost', XMLDB_TYPE_NUMBER, '10,2', null, XMLDB_NOTNULL, null, '0.00');
        $table->add_field('active', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('deliverymode', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'digital');
        $table->add_field('generationmode', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'auto');
        $table->add_field('autostamp', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('autosignature', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('stampimageurl', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('signatureimageurl', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('odoo_product_id', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('template_html', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('codeuniq', XMLDB_KEY_UNIQUE, ['code']);
        $table->add_key('usermodifiedfk', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_index('activeidx', XMLDB_INDEX_NOTUNIQUE, ['active']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Dataset definitions for letter templates.
        $table = new xmldb_table('gmk_letter_dataset_def');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('code', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL);
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL);
        $table->add_field('description', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('enabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('codeuniq', XMLDB_KEY_UNIQUE, ['code']);
        $table->add_key('usermodifiedfk', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Relation between letter types and datasets.
        $table = new xmldb_table('gmk_letter_type_dataset');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('lettertypeid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('datasetdefid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('uniq', XMLDB_KEY_UNIQUE, ['lettertypeid', 'datasetdefid']);
        $table->add_key('letterfk', XMLDB_KEY_FOREIGN, ['lettertypeid'], 'gmk_letter_type', ['id']);
        $table->add_key('datasetfk', XMLDB_KEY_FOREIGN, ['datasetdefid'], 'gmk_letter_dataset_def', ['id']);
        $table->add_key('usermodifiedfk', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Student letter requests.
        $table = new xmldb_table('gmk_letter_request');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('lettertypeid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('status', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, 'solicitada');
        $table->add_field('observation', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('warning_snapshot', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('cost_snapshot', XMLDB_TYPE_NUMBER, '10,2', null, XMLDB_NOTNULL, null, '0.00');
        $table->add_field('deliverymode_snapshot', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'digital');
        $table->add_field('generationmode_snapshot', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'auto');
        $table->add_field('invoice_id', XMLDB_TYPE_CHAR, '64', null, null, null, null);
        $table->add_field('invoice_number', XMLDB_TYPE_CHAR, '64', null, null, null, null);
        $table->add_field('payment_link', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('paid_at', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('rejection_reason', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('cancel_reason', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('extra_data', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userfk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_key('lettertypefk', XMLDB_KEY_FOREIGN, ['lettertypeid'], 'gmk_letter_type', ['id']);
        $table->add_key('usermodifiedfk', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_index('statusidx', XMLDB_INDEX_NOTUNIQUE, ['status']);
        $table->add_index('invoiceidx', XMLDB_INDEX_NOTUNIQUE, ['invoice_id']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Request lifecycle events.
        $table = new xmldb_table('gmk_letter_request_event');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('requestid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('oldstatus', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('newstatus', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('eventtype', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, 'status_change');
        $table->add_field('message', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('metadata', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('requestfk', XMLDB_KEY_FOREIGN, ['requestid'], 'gmk_letter_request', ['id']);
        $table->add_key('usermodifiedfk', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_index('eventidx', XMLDB_INDEX_NOTUNIQUE, ['eventtype']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Generated letter documents.
        $table = new xmldb_table('gmk_letter_document');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('requestid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('versionno', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('filename', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL);
        $table->add_field('mimetype', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, 'application/pdf');
        $table->add_field('filesize', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('fileitemid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('odoo_attachment_id', XMLDB_TYPE_CHAR, '64', null, null, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('requestfk', XMLDB_KEY_FOREIGN, ['requestid'], 'gmk_letter_request', ['id']);
        $table->add_key('usermodifiedfk', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Seed predefined datasets for v1.
        $now = time();
        $datasets = [
            ['code' => 'asignaturas_cursadas', 'name' => 'Asignaturas cursadas', 'description' => 'Lista de asignaturas, nota y crÃ¢â€Å“ÃƒÂ¢Ã¢â€Â¬Ã‚Â®ditos por estudiante.'],
            ['code' => 'resumen_creditos', 'name' => 'Resumen de crÃ¢â€Å“ÃƒÂ¢Ã¢â€Â¬Ã‚Â®ditos', 'description' => 'Totales de crÃ¢â€Å“ÃƒÂ¢Ã¢â€Â¬Ã‚Â®ditos cursados y aprobados.'],
            ['code' => 'periodo_actual', 'name' => 'Periodo actual', 'description' => 'Resumen del periodo acadÃ¢â€Å“ÃƒÂ¢Ã¢â€Â¬Ã‚Â®mico actual del estudiante.'],
        ];
        foreach ($datasets as $dataset) {
            if (!$DB->record_exists('gmk_letter_dataset_def', ['code' => $dataset['code']])) {
                $record = (object) [
                    'code' => $dataset['code'],
                    'name' => $dataset['name'],
                    'description' => $dataset['description'],
                    'enabled' => 1,
                    'usermodified' => 0,
                    'timecreated' => $now,
                    'timemodified' => $now,
                ];
                $DB->insert_record('gmk_letter_dataset_def', $record);
            }
        }

        // Ensure capabilities are assigned to internal roles after introducing new ones.
        assign_capabilities_to_internal_roles();

        upgrade_plugin_savepoint(true, 20260323000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260324000) {
        // Seed default letter types for pilot (only when missing by code).
        if ($dbman->table_exists(new xmldb_table('gmk_letter_type'))
            && $dbman->table_exists(new xmldb_table('gmk_letter_dataset_def'))
            && $dbman->table_exists(new xmldb_table('gmk_letter_type_dataset'))) {

            $now = time();
            $systemuserid = (int)$DB->get_field('user', 'id', ['username' => 'admin'], IGNORE_MISSING);
            if ($systemuserid <= 0) {
                $systemuserid = 0;
            }

            $defaultletters = [
                [
                    'code' => 'constancia_estudios',
                    'name' => 'Constancia de estudios',
                    'warningtext' => 'Verifique que sus datos personales esten actualizados antes de solicitar esta carta.',
                    'cost' => 0.00,
                    'deliverymode' => 'digital',
                    'generationmode' => 'auto',
                    'autostamp' => 1,
                    'autosignature' => 1,
                    'template_html' => '<h1>Constancia de estudios</h1><p>Por medio de la presente se certifica que <strong>{{student.fullname}}</strong>, con documento <strong>{{student.document_number}}</strong>, es estudiante activo de la institucion.</p><p>Fecha de expedicion: {{date.today}}</p><p>{{request.observation}}</p>{{DATASET:periodo_actual}}',
                    'datasets' => ['periodo_actual'],
                ],
                [
                    'code' => 'carta_practica_profesional',
                    'name' => 'Carta para practica profesional',
                    'warningtext' => 'Para esta carta el estudiante debe estar cursando su ultimo cuatrimestre y cumplir las condiciones academicas definidas por la institucion.',
                    'cost' => 0.00,
                    'deliverymode' => 'fisica',
                    'generationmode' => 'manual',
                    'autostamp' => 0,
                    'autosignature' => 0,
                    'template_html' => '<h1>Carta de practica profesional</h1><p>Se certifica que <strong>{{student.fullname}}</strong>, identificado con <strong>{{student.document_number}}</strong>, es estudiante de la institucion y solicita esta carta para fines de practica profesional.</p><p>Fecha: {{date.today}}</p><p>{{request.observation}}</p>{{DATASET:resumen_creditos}}',
                    'datasets' => ['resumen_creditos'],
                ],
                [
                    'code' => 'certificacion_creditos',
                    'name' => 'Certificacion de creditos y asignaturas',
                    'warningtext' => 'Esta solicitud genera factura y se procesa automaticamente despues del pago.',
                    'cost' => 10.00,
                    'deliverymode' => 'digital',
                    'generationmode' => 'auto',
                    'autostamp' => 1,
                    'autosignature' => 1,
                    'template_html' => '<h1>Certificacion de creditos y asignaturas</h1><p>Se certifica el avance academico de <strong>{{student.fullname}}</strong>, documento <strong>{{student.document_number}}</strong>.</p><p>Fecha: {{date.today}}</p>{{DATASET:resumen_creditos}}{{DATASET:asignaturas_cursadas}}',
                    'datasets' => ['resumen_creditos', 'asignaturas_cursadas'],
                ],
            ];

            $datasetbycode = [];
            $datasetrecords = $DB->get_records('gmk_letter_dataset_def', []);
            foreach ($datasetrecords as $datasetrecord) {
                $datasetbycode[(string)$datasetrecord->code] = (int)$datasetrecord->id;
            }

            foreach ($defaultletters as $def) {
                $type = $DB->get_record('gmk_letter_type', ['code' => $def['code']], '*', IGNORE_MISSING);
                if (!$type) {
                    $typeid = $DB->insert_record('gmk_letter_type', (object)[
                        'code' => $def['code'],
                        'name' => $def['name'],
                        'warningtext' => $def['warningtext'],
                        'cost' => $def['cost'],
                        'active' => 1,
                        'deliverymode' => $def['deliverymode'],
                        'generationmode' => $def['generationmode'],
                        'autostamp' => $def['autostamp'],
                        'autosignature' => $def['autosignature'],
                        'stampimageurl' => '',
                        'signatureimageurl' => '',
                        'odoo_product_id' => 0,
                        'template_html' => $def['template_html'],
                        'usermodified' => $systemuserid,
                        'timecreated' => $now,
                        'timemodified' => $now,
                    ]);
                } else {
                    $typeid = (int)$type->id;
                }

                $sortorder = 1;
                foreach ($def['datasets'] as $datasetcode) {
                    if (empty($datasetbycode[$datasetcode])) {
                        continue;
                    }
                    $datasetid = (int)$datasetbycode[$datasetcode];
                    if (!$DB->record_exists('gmk_letter_type_dataset', ['lettertypeid' => $typeid, 'datasetdefid' => $datasetid])) {
                        $DB->insert_record('gmk_letter_type_dataset', (object)[
                            'lettertypeid' => $typeid,
                            'datasetdefid' => $datasetid,
                            'sortorder' => $sortorder,
                            'usermodified' => $systemuserid,
                            'timecreated' => $now,
                            'timemodified' => $now,
                        ]);
                    }
                    $sortorder++;
                }
            }
        }

        upgrade_plugin_savepoint(true, 20260324000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260324010) {
        // Add public verification fields to generated letter documents.
        $table = new xmldb_table('gmk_letter_document');

        $field = new xmldb_field('verificationtoken', XMLDB_TYPE_CHAR, '64', null, null, null, null, 'odoo_attachment_id');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('verificationurl', XMLDB_TYPE_TEXT, null, null, null, null, null, 'verificationtoken');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $index = new xmldb_index('verificationtokenux', XMLDB_INDEX_UNIQUE, ['verificationtoken']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Backfill existing documents so old letters can also be verified publicly.
        $records = $DB->get_records_select('gmk_letter_document', '(verificationtoken IS NULL OR verificationtoken = :empty)', ['empty' => '']);
        foreach ($records as $record) {
            do {
                try {
                    $token = bin2hex(random_bytes(20));
                } catch (Throwable $ex) {
                    $token = sha1(uniqid((string)time(), true) . mt_rand());
                }
            } while ($DB->record_exists('gmk_letter_document', ['verificationtoken' => $token]));

            $record->verificationtoken = $token;
            $record->verificationurl = rtrim($CFG->wwwroot, '/') . '/local/grupomakro_core/pages/letter_verify.php?t=' . $token;
            $DB->update_record('gmk_letter_document', $record);
        }

        upgrade_plugin_savepoint(true, 20260324010, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260324020) {
        // Ensure absence dashboard capability exists and is assigned to internal administrative role.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20260324020, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260324030) {
        // Add is_module and module_deadline_days fields to gmk_class for independent study modules.
        $table = new xmldb_table('gmk_class');

        $field_is_module = new xmldb_field('is_module', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'career_label');
        if (!$DB->get_manager()->field_exists($table, $field_is_module)) {
            $DB->get_manager()->add_field($table, $field_is_module);
        }

        $field_deadline = new xmldb_field('module_deadline_days', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '25', 'is_module');
        if (!$DB->get_manager()->field_exists($table, $field_deadline)) {
            $DB->get_manager()->add_field($table, $field_deadline);
        }

        // Create gmk_module_enrollment table.
        $enroll_table = new xmldb_table('gmk_module_enrollment');
        if (!$DB->get_manager()->table_exists($enroll_table)) {
            $enroll_table->add_field('id',           XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $enroll_table->add_field('classid',      XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $enroll_table->add_field('userid',       XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $enroll_table->add_field('enrolldate',   XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $enroll_table->add_field('duedate',      XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $enroll_table->add_field('status',       XMLDB_TYPE_CHAR,    '20', null, XMLDB_NOTNULL, null, 'active');
            $enroll_table->add_field('timecreated',  XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $enroll_table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $enroll_table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

            $enroll_table->add_key('primary',  XMLDB_KEY_PRIMARY,  ['id']);
            $enroll_table->add_key('classfk',  XMLDB_KEY_FOREIGN,  ['classid'], 'gmk_class', ['id']);
            $enroll_table->add_key('userfk',   XMLDB_KEY_FOREIGN,  ['userid'],  'user',       ['id']);

            $enroll_table->add_index('classuser_unique', XMLDB_INDEX_UNIQUE, ['classid', 'userid']);

            $DB->get_manager()->create_table($enroll_table);
        }

        upgrade_plugin_savepoint(true, 20260324030, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260414010) {
        $obs_table = new xmldb_table('gmk_student_observations');
        if (!$DB->get_manager()->table_exists($obs_table)) {
            $obs_table->add_field('id',           XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $obs_table->add_field('userid',       XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $obs_table->add_field('classid',      XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $obs_table->add_field('teacherid',    XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $obs_table->add_field('observation',  XMLDB_TYPE_TEXT,    null, null, XMLDB_NOTNULL, null, null);
            $obs_table->add_field('timecreated',  XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $obs_table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $obs_table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $obs_table->add_index('userid_classid', XMLDB_INDEX_NOTUNIQUE, ['userid', 'classid']);
            $DB->get_manager()->create_table($obs_table);
        }
        upgrade_plugin_savepoint(true, 20260414010, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260414020) {
        // Deduplicate gmk_financial_status: keep only the row with the highest id per userid,
        // then add a UNIQUE index on userid to prevent future duplicates.
        // The subquery alias is required by MySQL to avoid "can't reopen table" error.
        $DB->execute("
            DELETE FROM {gmk_financial_status}
            WHERE id NOT IN (
                SELECT max_id FROM (
                    SELECT MAX(id) AS max_id FROM {gmk_financial_status} GROUP BY userid
                ) AS latest
            )
        ");

        $table = new xmldb_table('gmk_financial_status');
        $index = new xmldb_index('userid_unique', XMLDB_INDEX_UNIQUE, ['userid']);
        if (!$DB->get_manager()->index_exists($table, $index)) {
            $DB->get_manager()->add_index($table, $index);
        }

        upgrade_plugin_savepoint(true, 20260414020, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260420001) {
        // Add original_status column to gmk_module_enrollment to store the course status
        // before enrolling in a module, so it can be restored when the module is removed.
        $table = new xmldb_table('gmk_module_enrollment');
        $field = new xmldb_field('original_status', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'status');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 20260420001, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260423002) {
        // Define table gmk_student_deferrals to be created.
        // NOTE: Table name shortened from gmk_academic_student_deferrals (33 chars)
        // to gmk_student_deferrals (22 chars) to comply with Moodle's 28-char limit.
        $table = new xmldb_table('gmk_student_deferrals');

        // Adding fields to table gmk_student_deferrals.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('academicperiodid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('career', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('shift', XMLDB_TYPE_CHAR, '50', null, null, null, null);
        $table->add_field('current_level', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('target_period_index', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table gmk_student_deferrals.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Adding indexes to table gmk_student_deferrals.
        $table->add_index('uniq_period_user_course', XMLDB_INDEX_UNIQUE, ['academicperiodid', 'userid', 'courseid']);
        $table->add_index('academicperiod_idx', XMLDB_INDEX_NOTUNIQUE, ['academicperiodid']);
        $table->add_index('courseid_idx', XMLDB_INDEX_NOTUNIQUE, ['courseid']);
        

        // Conditionally launch create table for gmk_student_deferrals.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20260423002, 'local', 'grupomakro_core');
    }

    // 20260424001 - FASE 4: Crear tabla gmk_course_projections para proyecciones de asignaturas por jornada
    if ($oldversion < 20260424001) {
        // Define table gmk_course_projections to be created.
        // Esta tabla almacena la proyecciÃ¢â€Å“ÃƒÂ¢Ã¢â€Â¬Ã¢â€â€šn de una asignatura para un subperiodo especÃ¢â€Å“ÃƒÂ¢Ã¢â€Â¬Ã‚Â¡fico y jornada.
        // Permite hacer drag-drop desde el panel de asignaturas hacia los bloques de bimestre.
        $table = new xmldb_table('gmk_course_projections');

        // Adding fields to table gmk_course_projections.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('learning_courses_id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);  // FK a local_learning_courses.id
        $table->add_field('subperiodid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);          // FK a local_learning_subperiods.id
        $table->add_field('jornada', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);                 // Diurna, Nocturna, Sabatina
        $table->add_field('projected_opening_date', XMLDB_TYPE_INTEGER, '10', null, null, null, null);        // timestamp opcional
        $table->add_field('status', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');               // 0=planned, 1=confirmed, 2=cancelled
        $table->add_field('notes', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table gmk_course_projections.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('fk_learning_courses', XMLDB_KEY_FOREIGN, ['learning_courses_id'], 'local_learning_courses', ['id']);
        $table->add_key('fk_subperiod', XMLDB_KEY_FOREIGN, ['subperiodid'], 'local_learning_subperiods', ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Adding indexes to table gmk_course_projections.
        // La combinaciÃ¢â€Å“ÃƒÂ¢Ã¢â€Â¬Ã¢â€â€šn learning_courses_id + subperiodid + jornada debe ser Ã¢â€Å“ÃƒÂ¢Ã¢â€Â¬Ã¢â€¢â€˜nica
        $table->add_index('idx_lc_sp_jornada', XMLDB_INDEX_UNIQUE, ['learning_courses_id', 'subperiodid', 'jornada']);
        $table->add_index('idx_jornada', XMLDB_INDEX_NOTUNIQUE, ['jornada']);
        // Nota: No agregamos Ã¢â€Å“ÃƒÂ¢Ã¢â€Â¬Ã‚Â¡ndice para subperiodid porque ya existe como parte de la FK

        // Conditionally launch create table for gmk_course_projections.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Grupomakro_core savepoint reached.
        upgrade_plugin_savepoint(true, 20260424001, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260507001) {
        // Create gmk_class_closure_log table for grade closure audit trail.
        $table = new xmldb_table('gmk_class_closure_log');
        $table->add_field('id',         XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('classid',    XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('closedby',   XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timeclosed', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('approved',   XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('failed',     XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('revalid',    XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('no_grade',   XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('notes',      XMLDB_TYPE_TEXT,    null, null, null,          null, null);

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('classid_idx', XMLDB_INDEX_NOTUNIQUE, ['classid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20260507001, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260609001) {
        // Create gmk_revalidations table for teacher-driven revalidation management.
        $table = new xmldb_table('gmk_revalidations');
        $table->add_field('id',             XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('classid',        XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid',         XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('corecourseid',   XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('learningplanid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('progreid',       XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('originalgrade',  XMLDB_TYPE_NUMBER,  '5, 2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('revalidgrade',   XMLDB_TYPE_NUMBER,  '5, 2', null, null,          null, null);
        $table->add_field('result',         XMLDB_TYPE_CHAR,    '20', null, XMLDB_NOTNULL, null, 'pending');
        $table->add_field('bbbcmid',        XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sessionstart',   XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sessionend',     XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('invoice_extref', XMLDB_TYPE_CHAR,    '64', null, null,          null, null);
        $table->add_field('invoice_id',     XMLDB_TYPE_CHAR,    '32', null, null,          null, null);
        $table->add_field('invoice_number', XMLDB_TYPE_CHAR,    '64', null, null,          null, null);
        $table->add_field('payment_link',   XMLDB_TYPE_CHAR,    '1333', null, null,        null, null);
        $table->add_field('payment_state',  XMLDB_TYPE_CHAR,    '20', null, XMLDB_NOTNULL, null, 'unpaid');
        $table->add_field('paidat',         XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('status',         XMLDB_TYPE_CHAR,    '20', null, XMLDB_NOTNULL, null, 'scheduled');
        $table->add_field('createdby',      XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated',    XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified',   XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('class_user_uix', XMLDB_INDEX_UNIQUE, ['classid', 'userid']);
        
        $table->add_index('invoice_extref_idx', XMLDB_INDEX_NOTUNIQUE, ['invoice_extref']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20260609001, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260611001) {
        // Create gmk_academic_alerts table for persistent academic alerts
        // (e.g. students who finished their cycle but still have pending courses).
        $table = new xmldb_table('gmk_academic_alerts');
        $table->add_field('id',               XMLDB_TYPE_INTEGER, '20',  null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid',           XMLDB_TYPE_INTEGER, '20',  null, XMLDB_NOTNULL, null, '0');
        $table->add_field('learningplanid',   XMLDB_TYPE_INTEGER, '20',  null, null,          null, null);
        $table->add_field('type',             XMLDB_TYPE_CHAR,    '64',  null, XMLDB_NOTNULL, null, 'finished_cycle_with_pending');
        $table->add_field('detail_json',      XMLDB_TYPE_TEXT,    'long', null, null,         null, null);
        $table->add_field('messagetext',      XMLDB_TYPE_TEXT,    'long', null, null,         null, null);
        $table->add_field('status',           XMLDB_TYPE_CHAR,    '20',  null, XMLDB_NOTNULL, null, 'active');
        $table->add_field('timecreated',      XMLDB_TYPE_INTEGER, '20',  null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timeacknowledged', XMLDB_TYPE_INTEGER, '20',  null, null,          null, null);
        $table->add_field('usermodified',     XMLDB_TYPE_INTEGER, '20',  null, null,          null, null);
        $table->add_field('timemodified',     XMLDB_TYPE_INTEGER, '20',  null, null,          null, null);

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('userid_idx',       XMLDB_INDEX_NOTUNIQUE, ['userid']);
        $table->add_index('status_idx',       XMLDB_INDEX_NOTUNIQUE, ['status']);
        $table->add_index('type_idx',         XMLDB_INDEX_NOTUNIQUE, ['type']);
        $table->add_index('userplan_type_idx', XMLDB_INDEX_NOTUNIQUE, ['userid', 'learningplanid', 'type']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20260611001, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260612001) {
        // Create gmk_bbb_presence table: accumulates per-student presence time in BBB
        // virtual sessions for the 70%-permanence auto-attendance.
        $table = new xmldb_table('gmk_bbb_presence');
        $table->add_field('id',                  XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('attendancesessionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('classid',             XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('bbbid',               XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid',              XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('ismoderator',         XMLDB_TYPE_INTEGER, '1',  null, XMLDB_NOTNULL, null, '0');
        $table->add_field('present_seconds',     XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sample_count',        XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('first_seen',          XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('last_seen',           XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('reconciled',          XMLDB_TYPE_INTEGER, '1',  null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated',         XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified',        XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('session_user_uix', XMLDB_INDEX_UNIQUE, ['attendancesessionid', 'userid']);
        $table->add_index('reconcile_idx',     XMLDB_INDEX_NOTUNIQUE, ['reconciled', 'last_seen']);
        $table->add_index('classid_idx',       XMLDB_INDEX_NOTUNIQUE, ['classid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20260612001, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260618001) {
        // Diploma templates: visual layout for graduation certificates.
        $table = new xmldb_table('gmk_diploma_template');
        $table->add_field('id',                  XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('name',                XMLDB_TYPE_CHAR,    '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('description',         XMLDB_TYPE_TEXT,    'long', null, null, null, null);
        $table->add_field('orientation',         XMLDB_TYPE_CHAR,    '20',  null, XMLDB_NOTNULL, null, 'landscape');
        $table->add_field('width_mm',            XMLDB_TYPE_NUMBER,  '6, 2', null, XMLDB_NOTNULL, null, '297');
        $table->add_field('height_mm',           XMLDB_TYPE_NUMBER,  '6, 2', null, XMLDB_NOTNULL, null, '210');
        $table->add_field('background_fileid',   XMLDB_TYPE_INTEGER, '10',  null, null, null, '0');
        $table->add_field('background_filename', XMLDB_TYPE_CHAR,    '255', null, null, null, null);
        $table->add_field('background_mimetype', XMLDB_TYPE_CHAR,    '100', null, null, null, null);
        $table->add_field('active',              XMLDB_TYPE_INTEGER, '1',   null, XMLDB_NOTNULL, null, '1');
        $table->add_field('usermodified',        XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated',         XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified',        XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary',        XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodifiedfk', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_index('active_idx', XMLDB_INDEX_NOTUNIQUE, ['active']);
        $table->add_index('name_idx',   XMLDB_INDEX_NOTUNIQUE, ['name']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Layout fields/variables positioned inside a diploma template.
        $table = new xmldb_table('gmk_diploma_tpl_field');
        $table->add_field('id',            XMLDB_TYPE_INTEGER, '10',     null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('templateid',    XMLDB_TYPE_INTEGER, '10',     null, XMLDB_NOTNULL, null, '0');
        $table->add_field('field_type',    XMLDB_TYPE_CHAR,    '20',     null, XMLDB_NOTNULL, null, 'variable');
        $table->add_field('variable_code', XMLDB_TYPE_CHAR,    '50',     null, null, null, null);
        $table->add_field('custom_text',   XMLDB_TYPE_TEXT,    'medium', null, null, null, null);
        $table->add_field('static_text',   XMLDB_TYPE_TEXT,    'medium', null, null, null, null);
        $table->add_field('x_mm',          XMLDB_TYPE_NUMBER,  '7, 2',   null, XMLDB_NOTNULL, null, '20');
        $table->add_field('y_mm',          XMLDB_TYPE_NUMBER,  '7, 2',   null, XMLDB_NOTNULL, null, '20');
        $table->add_field('width_mm',      XMLDB_TYPE_NUMBER,  '7, 2',   null, XMLDB_NOTNULL, null, '80');
        $table->add_field('height_mm',     XMLDB_TYPE_NUMBER,  '7, 2',   null, XMLDB_NOTNULL, null, '12');
        $table->add_field('rotation',      XMLDB_TYPE_NUMBER,  '6, 2',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('font_family',   XMLDB_TYPE_CHAR,    '80',     null, XMLDB_NOTNULL, null, 'helvetica');
        $table->add_field('font_size',     XMLDB_TYPE_NUMBER,  '5, 2',   null, XMLDB_NOTNULL, null, '14');
        $table->add_field('font_weight',   XMLDB_TYPE_CHAR,    '20',     null, XMLDB_NOTNULL, null, 'normal');
        $table->add_field('font_color',    XMLDB_TYPE_CHAR,    '15',     null, XMLDB_NOTNULL, null, '#000000');
        $table->add_field('align',         XMLDB_TYPE_CHAR,    '10',     null, XMLDB_NOTNULL, null, 'center');
        $table->add_field('line_height',   XMLDB_TYPE_NUMBER,  '4, 2',   null, XMLDB_NOTNULL, null, '1.2');
        $table->add_field('z_index',       XMLDB_TYPE_INTEGER, '10',     null, XMLDB_NOTNULL, null, '0');
        $table->add_field('usermodified',  XMLDB_TYPE_INTEGER, '10',     null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated',   XMLDB_TYPE_INTEGER, '10',     null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified',  XMLDB_TYPE_INTEGER, '10',     null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary',         XMLDB_KEY_PRIMARY,  ['id']);
        $table->add_key('templatefk',      XMLDB_KEY_FOREIGN,  ['templateid'],   'gmk_diploma_template', ['id']);
        $table->add_key('usermodifiedfk',  XMLDB_KEY_FOREIGN,  ['usermodified'], 'user', ['id']);
        $table->add_index('zindex_idx',     XMLDB_INDEX_NOTUNIQUE, ['templateid', 'z_index']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Generated diploma records (one per student per template issuance).
        $table = new xmldb_table('gmk_diploma_generation');
        $table->add_field('id',                 XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('templateid',         XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid',             XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('learningplanid',     XMLDB_TYPE_INTEGER, '10',   null, null, null, '0');
        $table->add_field('diploma_number',     XMLDB_TYPE_CHAR,    '64',   null, XMLDB_NOTNULL, null, null);
        $table->add_field('version',            XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '1');
        $table->add_field('status',             XMLDB_TYPE_CHAR,    '20',   null, XMLDB_NOTNULL, null, 'generated');
        $table->add_field('verification_token', XMLDB_TYPE_CHAR,    '64',   null, XMLDB_NOTNULL, null, null);
        $table->add_field('verification_url',   XMLDB_TYPE_CHAR,    '255',  null, XMLDB_NOTNULL, null, null);
        $table->add_field('snapshot_json',      XMLDB_TYPE_TEXT,    'long', null, null, null, null);
        $table->add_field('issued_by',          XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('issued_at',          XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('revoked_by',         XMLDB_TYPE_INTEGER, '10',   null, null, null, '0');
        $table->add_field('revoked_at',         XMLDB_TYPE_INTEGER, '10',   null, null, null, '0');
        $table->add_field('revoke_reason',      XMLDB_TYPE_TEXT,    'medium', null, null, null, null);
        $table->add_field('usermodified',       XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated',        XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified',       XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary',         XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('templatefk',      XMLDB_KEY_FOREIGN, ['templateid'],  'gmk_diploma_template', ['id']);
        $table->add_key('userfk',          XMLDB_KEY_FOREIGN, ['userid'],      'user', ['id']);
        $table->add_key('issuedfk',        XMLDB_KEY_FOREIGN, ['issued_by'],   'user', ['id']);
        $table->add_key('revokedfk',       XMLDB_KEY_FOREIGN, ['revoked_by'],  'user', ['id']);
        $table->add_key('usermodifiedfk',  XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_index('token_uix',         XMLDB_INDEX_UNIQUE,   ['verification_token']);
        $table->add_index('user_template_idx', XMLDB_INDEX_NOTUNIQUE, ['userid', 'templateid']);
        $table->add_index('user_plan_idx',     XMLDB_INDEX_NOTUNIQUE, ['userid', 'learningplanid']);
        $table->add_index('status_idx',        XMLDB_INDEX_NOTUNIQUE, ['status']);
        $table->add_index('issued_at_idx',     XMLDB_INDEX_NOTUNIQUE, ['issued_at']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // File storage metadata for generated diploma PDFs.
        $table = new xmldb_table('gmk_diploma_document');
        $table->add_field('id',            XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('generationid',  XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('fileitemid',    XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('filename',      XMLDB_TYPE_CHAR,    '255',  null, XMLDB_NOTNULL, null, null);
        $table->add_field('mimetype',      XMLDB_TYPE_CHAR,    '100',  null, XMLDB_NOTNULL, null, 'application/pdf');
        $table->add_field('version',       XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '1');
        $table->add_field('filesize',      XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('contenthash',   XMLDB_TYPE_CHAR,    '64',   null, null, null, null);
        $table->add_field('usermodified',  XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated',   XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified',  XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary',         XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('generationfk',    XMLDB_KEY_FOREIGN, ['generationid'],  'gmk_diploma_generation', ['id']);
        $table->add_key('usermodifiedfk',  XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $table->add_index('version_idx',    XMLDB_INDEX_NOTUNIQUE, ['generationid', 'version']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20260618001, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260623001) {
        // Absence alert system: extend gmk_course_progre with class-level access flags
        // and add the gmk_class_absence_state + gmk_class_absence_history tables.

        $table = new xmldb_table('gmk_course_progre');
        $field = new xmldb_field('blocked_by_absence', XMLDB_TYPE_INTEGER, '1', null, null, null, '0', 'groupid');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('blocked_by_absence_at', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'blocked_by_absence');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $index = new xmldb_index('blocked_idx', XMLDB_INDEX_NOTUNIQUE, ['userid', 'classid', 'blocked_by_absence']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Per (user, class) absence state.
        $table = new xmldb_table('gmk_class_absence_state');
        $table->add_field('id',                 XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid',             XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('classid',            XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('courseid',           XMLDB_TYPE_INTEGER, '10', null, null,        null, '0');
        $table->add_field('absence_count',      XMLDB_TYPE_INTEGER, '4',  null, XMLDB_NOTNULL, null, '0');
        $table->add_field('last_session_id',    XMLDB_TYPE_INTEGER, '10', null, null,        null, '0');
        $table->add_field('last_calculated',    XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('alert_level',        XMLDB_TYPE_INTEGER, '1',  null, XMLDB_NOTNULL, null, '0');
        $table->add_field('info_dismissed_at',  XMLDB_TYPE_INTEGER, '10', null, null,        null, '0');
        $table->add_field('warning_dismissed_at', XMLDB_TYPE_INTEGER, '10', null, null,      null, '0');
        $table->add_field('blocked_at',         XMLDB_TYPE_INTEGER, '10', null, null,        null, '0');
        $table->add_field('unblocked_at',       XMLDB_TYPE_INTEGER, '10', null, null,        null, '0');
        $table->add_field('block_reason',       XMLDB_TYPE_CHAR,    '255', null, null,       null, null);
        $table->add_field('usermodified',       XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated',        XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified',       XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userfk',  XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_index('userclass_uix', XMLDB_INDEX_UNIQUE,   ['userid', 'classid']);
        $table->add_index('alert_idx',     XMLDB_INDEX_NOTUNIQUE, ['userid', 'alert_level']);
        $table->add_index('class_idx',     XMLDB_INDEX_NOTUNIQUE, ['classid', 'alert_level']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Append-only audit log of state transitions.
        $table = new xmldb_table('gmk_class_absence_history');
        $table->add_field('id',           XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid',       XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('classid',      XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sessionid',    XMLDB_TYPE_INTEGER, '10', null, null,        null, '0');
        $table->add_field('count_after',  XMLDB_TYPE_INTEGER, '4',  null, XMLDB_NOTNULL, null, '0');
        $table->add_field('level_after',  XMLDB_TYPE_INTEGER, '1',  null, XMLDB_NOTNULL, null, '0');
        $table->add_field('action',       XMLDB_TYPE_CHAR,    '32', null, XMLDB_NOTNULL, null, 'recompute');
        $table->add_field('details',      XMLDB_TYPE_TEXT,    'medium', null, null,    null, null);
        $table->add_field('timecreated',  XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userfk',  XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_index('userclass_idx', XMLDB_INDEX_NOTUNIQUE, ['userid', 'classid']);
        $table->add_index('time_idx',      XMLDB_INDEX_NOTUNIQUE, ['timecreated']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20260623001, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260701001) {
        // MitigaciÃ¢â€Å“ÃƒÂ¢Ã¢â€Â¬Ã¢â€â€šn de despliegue a mitad de perÃ¢â€Å“ÃƒÂ¢Ã¢â€Â¬Ã‚Â¡odo: el feature flag de
        // blocking se introduce como setting separado (enable_absence_blocking)
        // y se mantiene apagado hasta que se decida activar. No requiere
        // cambios de esquema; la guarda se aplica en absence_helpers.
        upgrade_plugin_savepoint(true, 20260701001, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260701002) {
        // Force Moodle to re-register the message providers declared in
        // db/messages.php (added in this version: absence_info_alert,
        // absence_warning_alert, absence_block_alert). The actual savepoint
        // call below triggers the message provider reload.
        upgrade_plugin_savepoint(true, 20260701002, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260701004) {
        // Homologation feature: track source and reason on gmk_course_progre
        // so the academic panel can show a chip per asignatura indicating how
        // the consolidated "Nota Final Integrada" was assigned (suficiencia /
        // migracion / homologacion). All four fields are nullable so legacy
        // rows stay untouched.
        $table = new xmldb_table('gmk_course_progre');

        $field = new xmldb_field('homologation_type', XMLDB_TYPE_CHAR, '20', null, null, null, '', 'blocked_by_absence_at');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('homologation_note', XMLDB_TYPE_TEXT, 'medium', null, null, null, null, 'homologation_type');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('homologation_at', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'homologation_note');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('homologation_by', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'homologation_at');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 20260701004, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260701008) {
        // Module invoice requests: gate module enrollment behind a paid Odoo invoice.
        // Mirrors the revalidation flow (gmk_revalidations + REVALID_REQ: ref) but
        // uses MODULE_REQ:<id> as the invoice ref prefix.
        $table = new xmldb_table('gmk_module_invoice_requests');

        $table->add_field('id',               XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid',           XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('corecourseid',     XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('learningplanid',   XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('module_type',      XMLDB_TYPE_CHAR,    '32',   null, XMLDB_NOTNULL, null, 'tronco_comun');
        $table->add_field('invoice_extref',   XMLDB_TYPE_CHAR,    '64',   null, null,          null, null);
        $table->add_field('invoice_id',       XMLDB_TYPE_CHAR,    '32',   null, null,          null, null);
        $table->add_field('invoice_number',   XMLDB_TYPE_CHAR,    '64',   null, null,          null, null);
        $table->add_field('payment_link',     XMLDB_TYPE_CHAR,    '1333', null, null,          null, null);
        $table->add_field('amount',           XMLDB_TYPE_NUMBER,  '10',   null, XMLDB_NOTNULL, null, '0', null, '2');
        $table->add_field('payment_state',    XMLDB_TYPE_CHAR,    '20',   null, XMLDB_NOTNULL, null, 'unpaid');
        $table->add_field('status',           XMLDB_TYPE_CHAR,    '20',   null, XMLDB_NOTNULL, null, 'pending_payment');
        $table->add_field('enrolled_classid', XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('expires_at',       XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('paidat',           XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('createdby',        XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated',      XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified',     XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary',  XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userfk',   XMLDB_KEY_FOREIGN, ['userid'],       'user',   ['id']);
        $table->add_key('coursefk', XMLDB_KEY_FOREIGN, ['corecourseid'], 'course', ['id']);

        $table->add_index('user_course_status_idx', XMLDB_INDEX_NOTUNIQUE, ['userid', 'corecourseid', 'status']);
        $table->add_index('invoice_extref_idx',     XMLDB_INDEX_NOTUNIQUE, ['invoice_extref']);
        $table->add_index('status_idx',             XMLDB_INDEX_NOTUNIQUE, ['status']);
        $table->add_index('expires_idx',            XMLDB_INDEX_NOTUNIQUE, ['expires_at']);
        $table->add_index('user_status_idx',        XMLDB_INDEX_NOTUNIQUE, ['userid', 'status']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20260701008, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260801002) {
        // Extemporaneous revalidations: when the academic director creates a
        // revalidation request outside the normal calendar window, the row is
        // marked with extemporaneous=1 and stores the actor + reason + timestamp
        // for audit purposes. Existing rows default to extemporaneous=0.
        $table = new xmldb_table('gmk_revalidations');

        $field = new xmldb_field('extemporaneous', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'timemodified');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('extemporaneous_by', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'extemporaneous');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('extemporaneous_at', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'extemporaneous_by');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('extemporaneous_reason', XMLDB_TYPE_TEXT, 'medium', null, null, null, null, 'extemporaneous_at');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $index = new xmldb_index('extemp_idx', XMLDB_INDEX_NOTUNIQUE, ['classid', 'userid', 'extemporaneous']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        upgrade_plugin_savepoint(true, 20260801002, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260803000) {
        // Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼
        // Admin broadcast messages (info / warning to student LXP).
        //
        // gmk_admin_message           Ã¢â€Å“ÃƒÂ³Ãƒâ€ÃƒÂ©Ã‚Â¼Ãƒâ€Ãƒâ€¡Ã‚Â£ the publishable announcement
        // gmk_admin_message_ack       Ã¢â€Å“ÃƒÂ³Ãƒâ€ÃƒÂ©Ã‚Â¼Ãƒâ€Ãƒâ€¡Ã‚Â£ per-user acknowledgement rows
        // gmk_admin_message_user      Ã¢â€Å“ÃƒÂ³Ãƒâ€ÃƒÂ©Ã‚Â¼Ãƒâ€Ãƒâ€¡Ã‚Â£ materialised audience so we can
        //                               group stats by career without
        //                               recomputing audience every load.
        //
        // These tables give the academic area a delivery channel for
        // administrative notices that take precedence over the absence
        // alert system (priority column on the message row).
        // Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼

        // gmk_admin_message
        $table = new xmldb_table('gmk_admin_message');

        $table->add_field('id',                 XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('usermodified',       XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated',        XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified',       XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('authorid',           XMLDB_TYPE_INTEGER, '10',   null, XMLDB_NOTNULL, null, '0');
        $table->add_field('title',              XMLDB_TYPE_CHAR,    '255',  null, XMLDB_NOTNULL, null, null);
        $table->add_field('messagetext',        XMLDB_TYPE_TEXT,    'long', null, XMLDB_NOTNULL, null, null);
        $table->add_field('messagetype',        XMLDB_TYPE_CHAR,    '20',   null, XMLDB_NOTNULL, null, 'info');
        $table->add_field('audience_scope',     XMLDB_TYPE_CHAR,    '20',   null, XMLDB_NOTNULL, null, 'all');
        $table->add_field('audience_careerid',  XMLDB_TYPE_INTEGER, '10',   null, null,          null, '0');
        $table->add_field('audience_groupid',   XMLDB_TYPE_INTEGER, '10',   null, null,          null, '0');
        $table->add_field('require_ack',        XMLDB_TYPE_INTEGER, '1',    null, XMLDB_NOTNULL, null, '1');
        $table->add_field('ack_label',          XMLDB_TYPE_CHAR,    '255',  null, null,          null, null);
        $table->add_field('priority',           XMLDB_TYPE_INTEGER, '4',    null, XMLDB_NOTNULL, null, '50');
        $table->add_field('starts_at',          XMLDB_TYPE_INTEGER, '10',   null, null,          null, '0');
        $table->add_field('ends_at',            XMLDB_TYPE_INTEGER, '10',   null, null,          null, '0');
        $table->add_field('active',             XMLDB_TYPE_INTEGER, '1',    null, XMLDB_NOTNULL, null, '1');

        $table->add_key('primary',       XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('authorfk',      XMLDB_KEY_FOREIGN, ['authorid'],     'user',               ['id']);
        $table->add_key('usermodifiedfk', XMLDB_KEY_FOREIGN, ['usermodified'], 'user',               ['id']);
        $table->add_key('careerfk',      XMLDB_KEY_FOREIGN, ['audience_careerid'], 'local_learning_plans', ['id']);

        $table->add_index('active_idx',       XMLDB_INDEX_NOTUNIQUE, ['active']);
        $table->add_index('timecreated_idx',  XMLDB_INDEX_NOTUNIQUE, ['timecreated']);
        $table->add_index('priority_idx',     XMLDB_INDEX_NOTUNIQUE, ['priority', 'active']);
        $table->add_index('scope_idx',        XMLDB_INDEX_NOTUNIQUE, ['audience_scope', 'audience_careerid', 'audience_groupid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // gmk_admin_message_ack
        $table = new xmldb_table('gmk_admin_message_ack');

        $table->add_field('id',               XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('messageid',        XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid',           XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('acknowledged',     XMLDB_TYPE_INTEGER, '1',  null, XMLDB_NOTNULL, null, '1');
        $table->add_field('timeacknowledged', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary',   XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('messagefk', XMLDB_KEY_FOREIGN, ['messageid'], 'gmk_admin_message', ['id']);
        $table->add_key('userfk',    XMLDB_KEY_FOREIGN, ['userid'],    'user',              ['id']);

        // Moodle auto-creates a non-unique index on each FK column, so we
        // only declare the additional indexes that are not redundant with
        // a FK (messageid has an FK -> no manual message_idx; userid too).
        $table->add_index('message_user_uix', XMLDB_INDEX_UNIQUE, ['messageid', 'userid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // gmk_admin_message_user
        $table = new xmldb_table('gmk_admin_message_user');

        $table->add_field('id',          XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('messageid',   XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid',      XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('careerid',    XMLDB_TYPE_INTEGER, '10', null, null,          null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary',   XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('messagefk', XMLDB_KEY_FOREIGN, ['messageid'], 'gmk_admin_message', ['id']);
        $table->add_key('userfk',    XMLDB_KEY_FOREIGN, ['userid'],    'user',              ['id']);

        // No manual message_idx (covered by the messagefk FK).
        $table->add_index('message_user_uix',   XMLDB_INDEX_UNIQUE, ['messageid', 'userid']);
        $table->add_index('message_career_idx', XMLDB_INDEX_NOTUNIQUE, ['messageid', 'careerid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20260803000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260805000) {
        // Individual course certificates: which courses are eligible for
        // per-student certificate generation + a nullable courseid column
        // on gmk_diploma_generation so the same table can store both
        // learning-plan diplomas (courseid NULL) and per-course diplomas.

        // 1) gmk_diploma_eligible_course (admin-managed eligibility).
        $table = new xmldb_table('gmk_diploma_eligible_course');
        $table->add_field('id',           XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('courseid',     XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('enabled',      XMLDB_TYPE_INTEGER, '1',  null, XMLDB_NOTNULL, null, '1');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated',  XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary',   XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('coursefk',  XMLDB_KEY_FOREIGN_UNIQUE, ['courseid'], 'course', ['id']);
        $table->add_index('enabled_idx', XMLDB_INDEX_NOTUNIQUE, ['enabled']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // 2) Add courseid column to gmk_diploma_generation.
        $gtable = new xmldb_table('gmk_diploma_generation');
        $gfield = new xmldb_field('courseid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'learningplanid');
        if (!$dbman->field_exists($gtable, $gfield)) {
            $dbman->add_field($gtable, $gfield);
        }

        upgrade_plugin_savepoint(true, 20260805000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260805002) {
        // Homologation audit log: gmk_homologation_audit captures every
        // homologate/revert action with the (user, course, plan) context, the
        // grade and type that were set/cleared, the previous state for reverts
        // and the director who applied the change. Powers the timeline view
        // in the academic panel grades modal.

        $table = new xmldb_table('gmk_homologation_audit');
        $table->add_field('id',                  XMLDB_TYPE_INTEGER, '10',    null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid',              XMLDB_TYPE_INTEGER, '10',    null, XMLDB_NOTNULL, null, '0');
        $table->add_field('corecourseid',        XMLDB_TYPE_INTEGER, '10',    null, XMLDB_NOTNULL, null, '0');
        $table->add_field('learningplanid',      XMLDB_TYPE_INTEGER, '10',    null, XMLDB_NOTNULL, null, '0');
        $table->add_field('gcp_id',              XMLDB_TYPE_INTEGER, '10',    null, null,          null, null);
        $table->add_field('action',              XMLDB_TYPE_CHAR,    '16',    null, XMLDB_NOTNULL, null, 'homologate');
        $table->add_field('type',                XMLDB_TYPE_CHAR,    '20',    null, null,          null, null);
        $table->add_field('grade',               XMLDB_TYPE_NUMBER,  '5',     null, null,          null, null, '2');
        $table->add_field('course_status',       XMLDB_TYPE_INTEGER, '2',     null, null,          null, null);
        $table->add_field('observation',         XMLDB_TYPE_TEXT,    'medium', null, null,         null, null);
        $table->add_field('previous_observation', XMLDB_TYPE_TEXT,   'medium', null, null,         null, null);
        $table->add_field('previous_grade',      XMLDB_TYPE_NUMBER,  '5',     null, null,          null, null, '2');
        $table->add_field('previous_status',     XMLDB_TYPE_INTEGER, '2',     null, null,          null, null);
        $table->add_field('previous_type',       XMLDB_TYPE_CHAR,    '20',    null, null,          null, null);
        $table->add_field('applied_by',          XMLDB_TYPE_INTEGER, '10',    null, XMLDB_NOTNULL, null, '0');
        $table->add_field('applied_at',          XMLDB_TYPE_INTEGER, '10',    null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('user_course_idx', XMLDB_INDEX_NOTUNIQUE, ['userid', 'corecourseid', 'learningplanid']);
        $table->add_index('action_idx',      XMLDB_INDEX_NOTUNIQUE, ['action']);
        $table->add_index('applied_at_idx',  XMLDB_INDEX_NOTUNIQUE, ['applied_at']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20260805002, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260806000) {
        // Per-session "is_revalida" flag so the attendance-grade calculations
        // (academicpanel, teacher dashboard, LXP gradebook, student
        // absences, 3-strikes inactivation) and the per-class weighted grade
        // resolver exclude the makeup/revalidation session that closes a
        // course. Defaults to 0 (regular session); teachers can toggle it
        // from the AttendancePanel / ManageClass UI.
        $atable = new xmldb_table('attendance_sessions');
        $afield = new xmldb_field('is_revalida',
            XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'lasttakenby');
        if (!$dbman->field_exists($atable, $afield)) {
            $dbman->add_field($atable, $afield);
        }
        $aindex = new xmldb_index('att_sess_is_revalida_idx',
            XMLDB_INDEX_NOTUNIQUE, ['is_revalida']);
        if (!$dbman->index_exists($atable, $aindex)) {
            $dbman->add_index($atable, $aindex);
        }

        // Backfill for this week (Mon 06-Jul-2026 .. Sat 11-Jul-2026 Panama
        // time = UTC-5, no DST): mark the LAST attendance session per class
        // as is_revalida=1 if it falls in that window. The same logic is
        // also available as a SELECT-only dry-run script:
        //   cli/mark_revalida_window_jul6_jul11.php
        // Any subsequent week is handled either by the UI toggle (Phase 2)
        // or by an at-creation auto-marker (Phase 3, future).
        $rvStart = gmmktime(5, 0, 0, 7, 6, 2026);  // 06-Jul 00:00 Panama.
        $rvEnd   = gmmktime(5, 0, 0, 7, 12, 2026); // 12-Jul 00:00 Panama (excl).
        $rvNow   = time();
        // Find ids of "last per attendance" sessions in the window.
        $rvIds = $DB->get_fieldset_sql(
            "SELECT s.id
               FROM {attendance_sessions} s
              WHERE s.sessdate >= :start
                AND s.sessdate <  :end
                AND s.sessdate = (
                       SELECT MAX(s2.sessdate)
                         FROM {attendance_sessions} s2
                        WHERE s2.attendanceid = s.attendanceid
                    )",
            ['start' => $rvStart, 'end' => $rvEnd]
        );
        if (!empty($rvIds)) {
            list($rvinsql, $rvparams) = $DB->get_in_or_equal($rvIds, SQL_PARAMS_NAMED, 'rv');
            $DB->execute(
                "UPDATE {attendance_sessions}
                    SET is_revalida = 1, timemodified = :now
                  WHERE id $rvinsql",
                ['now' => $rvNow] + $rvparams
            );
        }
        $rvMarked = is_array($rvIds) ? count($rvIds) : 0;
        $rvMessage = "Phase 1: is_revalida flag added; backfilled " . (int)$rvMarked
            . " session(s) in [Mon 06-Jul .. Sat 11-Jul 2026] that are the last of their class.";
        gmk_log('INFO: ' . $rvMessage);
        // Visible in the upgrade output.
        echo PHP_EOL . "[grupomakro_core] " . $rvMessage . PHP_EOL;

        upgrade_plugin_savepoint(true, 20260806000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260809001) {
        // Indexes for the paginated classmanagement view (WS
        // local_grupomakro_list_classes_paged). The gmk_class table only
        // had the primary key + a single FK on usermodified, so every
        // filter (closed, periodid, learningplanid, corecourseid) and the
        // default ORDER BY timecreated DESC were full-table scans. These
        // indexes bring that down to index range scans, which is what
        // makes the new server-side paginated view viable at scale.
        $ctable = new xmldb_table('gmk_class');

        $cindexes = [
            ['name' => 'gmkcls_closed_idx',         'fields' => ['closed']],
            ['name' => 'gmkcls_period_idx',         'fields' => ['periodid']],
            ['name' => 'gmkcls_lp_idx',             'fields' => ['learningplanid']],
            ['name' => 'gmkcls_corecourse_idx',     'fields' => ['corecourseid']],
            ['name' => 'gmkcls_timecreated_idx',    'fields' => ['timecreated']],
            // Composite covering the most common query in classmanagement:
            // "Active classes of the current period, newest first".
            ['name' => 'gmkcls_closed_period_tc_idx', 'fields' => ['closed', 'periodid', 'timecreated']],
            // Covers list_classes's JOIN path gmk_class.courseid =
            // local_learning_courses.id (subject resolution).
            ['name' => 'gmkcls_courseid_idx',       'fields' => ['courseid']],
        ];
        foreach ($cindexes as $idxdef) {
            $idx = new xmldb_index($idxdef['name'], XMLDB_INDEX_NOTUNIQUE, $idxdef['fields']);
            if (!$dbman->index_exists($ctable, $idx)) {
                $dbman->add_index($ctable, $idx);
            }
        }

        // Index for the LIKE search on course.fullname triggered by the
        // classmanagement search box. The default Moodle install already
        // creates an index on course.shortname but not on fullname; this
        // adds one explicitly. Without it the search LIKE has to full-
        // scan the course table, which is acceptable in dev but painful
        // in production.
        $coursetable = new xmldb_table('course');
        $cfullnameidx = new xmldb_index('course_fullname_search_idx', XMLDB_INDEX_NOTUNIQUE, ['fullname']);
        if (!$dbman->index_exists($coursetable, $cfullnameidx)) {
            $dbman->add_index($coursetable, $cfullnameidx);
        }

        upgrade_plugin_savepoint(true, 20260809001, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260812000) {
        // Homologation Manager: reusable origin->destination course homologation rules.
        $table = new xmldb_table('gmk_homologation_rules');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('origin_planid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('origin_courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('dest_planid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('dest_courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('homologation_type', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'homologacion');
            $table->add_field('active', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '1');
            $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_index('rule_unique_idx', XMLDB_INDEX_UNIQUE, ['origin_planid', 'origin_courseid', 'dest_planid', 'dest_courseid']);
            $table->add_index('dest_plan_idx', XMLDB_INDEX_NOTUNIQUE, ['dest_planid']);
            $table->add_index('origin_plan_idx', XMLDB_INDEX_NOTUNIQUE, ['origin_planid']);
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20260812000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260813000) {
        // Diploma consecutive bundles: let admins group templates that
        // share an external sequence (e.g. so all "Faculty of Engineering"
        // templates keep a single counter regardless of how many of each
        // variant get issued). The bundle owns the prefix (optional) and
        // the next_number; templates linked to a bundle inherit that
        // counter and bump it after each generation.

        // 1) gmk_diploma_bundle (short name: MySQL 28-char limit).
        $btable = new xmldb_table('gmk_diploma_bundle');
        $btable->add_field('id',           XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $btable->add_field('name',         XMLDB_TYPE_CHAR,    '100', null, XMLDB_NOTNULL, null, '');
        $btable->add_field('prefix',       XMLDB_TYPE_CHAR,    '40',  null, null, null, '');
        $btable->add_field('next_number',  XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, null, '1');
        $btable->add_field('active',       XMLDB_TYPE_INTEGER, '1',   null, XMLDB_NOTNULL, null, '1');
        $btable->add_field('usermodified', XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, null, '0');
        $btable->add_field('timecreated',  XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, null, '0');
        $btable->add_field('timemodified', XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, null, '0');

        $btable->add_key('primary',  XMLDB_KEY_PRIMARY, ['id']);
        $btable->add_index('name_uix', XMLDB_INDEX_UNIQUE, ['name']);
        $btable->add_index('active_idx', XMLDB_INDEX_NOTUNIQUE, ['active']);

        if (!$dbman->table_exists($btable)) {
            $dbman->create_table($btable);
        }

        // 2) Nullable bundle_id on gmk_diploma_template.
        $gtable = new xmldb_table('gmk_diploma_template');
        $bfield = new xmldb_field('bundle_id', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'active');
        if (!$dbman->field_exists($gtable, $bfield)) {
            $dbman->add_field($gtable, $bfield);
        }
        $gkey = new xmldb_key('bundlefk', XMLDB_KEY_FOREIGN, ['bundle_id'], 'gmk_diploma_bundle', ['id']);
        $dbman->add_key($gtable, $gkey);

        upgrade_plugin_savepoint(true, 20260813000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260815000) {
        // Academic Movements Phase 1: persist per-attempt history and append-only
        // academic movements so the resolver can pick the best grade across
        // re-enrolments without overwriting prior evidence. See
        // classes/local/academic_movement_manager.php and academic_grade_resolver.php.

        // 1) gmk_course_attempts: immutable per-attempt record (regular or module).
        $atable = new xmldb_table('gmk_course_attempts');
        if (!$dbman->table_exists($atable)) {
            $atable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $atable->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $atable->add_field('learningplanid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $atable->add_field('corecourseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $atable->add_field('classid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $atable->add_field('attempt_no', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '1');
            $atable->add_field('is_module', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
            $atable->add_field('enroll_date', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $atable->add_field('end_date', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $atable->add_field('status', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, 'active');
            $atable->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $atable->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $atable->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

            $atable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $atable->add_key('userfk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $atable->add_index('attempt_uix', XMLDB_INDEX_UNIQUE, ['userid', 'learningplanid', 'corecourseid', 'attempt_no']);
            $atable->add_index('attempt_lookup_idx', XMLDB_INDEX_NOTUNIQUE, ['userid', 'learningplanid', 'corecourseid', 'status']);

            $dbman->create_table($atable);
        }

        // 2) gmk_academic_movements: append-only per-event record.
        $mtable = new xmldb_table('gmk_academic_movements');
        if (!$dbman->table_exists($mtable)) {
            $mtable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $mtable->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $mtable->add_field('learningplanid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $mtable->add_field('corecourseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $mtable->add_field('attempt_id', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $mtable->add_field('classid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $mtable->add_field('source', XMLDB_TYPE_CHAR, '24', null, XMLDB_NOTNULL, null, 'class_close');
            $mtable->add_field('source_record_id', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $mtable->add_field('grade', XMLDB_TYPE_NUMBER, '5', null, null, null, null);
            $mtable->add_field('course_status', XMLDB_TYPE_INTEGER, '2', null, null, null, null);
            $mtable->add_field('effective_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $mtable->add_field('annulled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
            $mtable->add_field('annulled_by', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $mtable->add_field('annulled_at', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $mtable->add_field('annul_reason', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $mtable->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $mtable->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $mtable->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

            $mtable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $mtable->add_key('userfk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $mtable->add_key('attemptfk', XMLDB_KEY_FOREIGN, ['attempt_id'], 'gmk_course_attempts', ['id']);
            $mtable->add_index('resolve_idx', XMLDB_INDEX_NOTUNIQUE, ['userid', 'learningplanid', 'corecourseid', 'annulled', 'effective_at']);
            $mtable->add_index('attempt_idx', XMLDB_INDEX_NOTUNIQUE, ['attempt_id', 'annulled']);
            $mtable->add_index('source_idx', XMLDB_INDEX_NOTUNIQUE, ['source', 'source_record_id']);

            $dbman->create_table($mtable);
        }

        // 3) gmk_movement_deletion_log: append-only audit of annul actions.
        $ltable = new xmldb_table('gmk_movement_deletion_log');
        if (!$dbman->table_exists($ltable)) {
            $ltable->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $ltable->add_field('movement_id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $ltable->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $ltable->add_field('learningplanid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $ltable->add_field('corecourseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $ltable->add_field('snapshot_json', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $ltable->add_field('reason', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
            $ltable->add_field('acted_by', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $ltable->add_field('acted_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

            $ltable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $ltable->add_key('movementlogfk', XMLDB_KEY_FOREIGN, ['movement_id'], 'gmk_academic_movements', ['id']);
            $ltable->add_key('userfk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);

            $dbman->create_table($ltable);
        }

        upgrade_plugin_savepoint(true, 20260815000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260816000) {
        // Status change wizard: extend gmk_student_suspension with origin + details
        // so the academic timeline can distinguish LXP-driven changes from Odoo
        // sync and capture the full snapshot of what was changed (active courses
        // dropped, target period, Odoo sync result, etc.).

        $stable = new xmldb_table('gmk_student_suspension');

        $origin = new xmldb_field('origin', XMLDB_TYPE_CHAR, '20', null, null, null, 'odoo');
        if (!$dbman->field_exists($stable, $origin)) {
            $dbman->add_field($stable, $origin);
        }

        $details = new xmldb_field('details', XMLDB_TYPE_TEXT, null, null, null, null, null);
        if (!$dbman->field_exists($stable, $details)) {
            $dbman->add_field($stable, $details);
        }

        $historyidx = new xmldb_index('history_idx', XMLDB_INDEX_NOTUNIQUE, ['userid', 'timecreated']);
        if (!$dbman->index_exists($stable, $historyidx)) {
            $dbman->add_index($stable, $historyidx);
        }

        upgrade_plugin_savepoint(true, 20260816000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260818000) {
        // Financial status real-time: dead-letter queue for the
        // pages/financial_webhook.php endpoint so we don't lose pushes
        // from Express /api/odoo/cache/invalidate when the proxy call
        // fails. Admins can inspect/retry from
        // pages/financial_webhook_dlq.php.
        $table = new xmldb_table('gmk_financial_webhook_dlq');

        $table->add_field('id',               XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('partner_vat',      XMLDB_TYPE_CHAR,    '50', null, XMLDB_NOTNULL, null, '');
        $table->add_field('reason',           XMLDB_TYPE_CHAR,    '50', null, XMLDB_NOTNULL, null, '');
        $table->add_field('invoice_id',       XMLDB_TYPE_CHAR,    '50', null, null,         null, null);
        $table->add_field('event_time',       XMLDB_TYPE_CHAR,    '50', null, null,         null, null);
        $table->add_field('payload',          XMLDB_TYPE_TEXT,    null, null, null,         null, null);
        $table->add_field('signature',        XMLDB_TYPE_CHAR,   '128', null, null,         null, null);
        $table->add_field('attempts',         XMLDB_TYPE_INTEGER,  '3', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('last_error',       XMLDB_TYPE_TEXT,    null, null, null,         null, null);
        $table->add_field('last_received_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('state',            XMLDB_TYPE_CHAR,    '20', null, XMLDB_NOTNULL, null, 'pending');
        $table->add_field('timecreated',      XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);

        $table->add_index('state_idx',       XMLDB_INDEX_NOTUNIQUE, ['state']);
        $table->add_index('vat_idx',         XMLDB_INDEX_NOTUNIQUE, ['partner_vat']);
        $table->add_index('received_at_idx', XMLDB_INDEX_NOTUNIQUE, ['last_received_at']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20260818000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260826000) {
        // Support teacher: optional second teacher per class with the same
        // Moodle-level capabilities as the main instructor for this class only.
        // Admin/director managed; UI in pages/editclass.php adds a second
        // <select> for it. See locallib.php::update_class() and
        // gmk_sync_bbb_moderator_rules_for_class() for the runtime effects.
        $table = new xmldb_table('gmk_class');
        $field = new xmldb_field(
            'supportinstructorid',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            null,
            null,
            null,
            'instructorlpid'
        );
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $index = new xmldb_index('supportinstructorid_idx', XMLDB_INDEX_NOTUNIQUE, ['supportinstructorid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        upgrade_plugin_savepoint(true, 20260826000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260827000) {
        // Student-facing revalidation notice: alert_sent_at stops the message
        // being re-sent on every idempotent re-schedule, alert_dismissed_at
        // holds the "no volver a mostrar" choice made in the LXP popup.
        $table = new xmldb_table('gmk_revalidations');

        $field = new xmldb_field('alert_sent_at', XMLDB_TYPE_INTEGER, '10', null,
            XMLDB_NOTNULL, null, '0', 'createdby');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('alert_dismissed_at', XMLDB_TYPE_INTEGER, '10', null,
            XMLDB_NOTNULL, null, '0', 'alert_sent_at');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // The teacher dashboard now reports gradebook weights, so the archetype
        // change below must also be reflected on the roles that already exist:
        // the revalidations director dashboard lists every class in the
        // institute and is not meant for teachers.
        $caps = ['local/grupomakro_core:view_revalidations_dashboard'];
        foreach ($caps as $cap) {
            foreach (['editingteacher', 'scteachrole'] as $shortname) {
                $role = $DB->get_record('role', ['shortname' => $shortname], 'id');
                if ($role) {
                    $DB->delete_records('role_capabilities', [
                        'roleid' => (int)$role->id,
                        'capability' => $cap,
                    ]);
                }
            }
        }

        upgrade_plugin_savepoint(true, 20260827000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260901000) {

        // Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼
        // WELLNESS MODULE Ã¢â€Å“ÃƒÂ³Ãƒâ€ÃƒÂ©Ã‚Â¼Ãƒâ€Ãƒâ€¡ÃƒËœ Phase 1: RF-01, RF-02, RF-04, RF-05, RF-06, RF-09.1, RF-09.2
        // 7 tables: partner category, partner, event, event attachment, registration, dynamic form, dynamic form response.
        // Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼

        // gmk_wellness_partner_cats --------------------------------------
        $table = new xmldb_table('gmk_wellness_partner_cats');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $table->add_field('slug', XMLDB_TYPE_CHAR, '64', null, null, null, null);
        $table->add_field('sort', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('active', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('active_sort_idx', XMLDB_INDEX_NOTUNIQUE, ['active', 'sort']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // gmk_wellness_partner ----------------------------------------------
        $table = new xmldb_table('gmk_wellness_partner');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('categoryid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('benefit_description', XMLDB_TYPE_TEXT, 'medium', null, XMLDB_NOTNULL, null, null);
        $table->add_field('conditions', XMLDB_TYPE_TEXT, 'medium', null, null, null, null);
        $table->add_field('requirements', XMLDB_TYPE_TEXT, 'medium', null, null, null, null);
        $table->add_field('startdate', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('enddate', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('contact_label', XMLDB_TYPE_CHAR, '64', null, null, null, '');
        $table->add_field('contact_value', XMLDB_TYPE_CHAR, '255', null, null, null, '');
        $table->add_field('logo_path', XMLDB_TYPE_CHAR, '255', null, null, null, '');
        $table->add_field('sort', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('active', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('categoryfk', XMLDB_KEY_FOREIGN, ['categoryid'], 'gmk_wellness_partner_cats', ['id']);
        $table->add_index('active_idx', XMLDB_INDEX_NOTUNIQUE, ['active']);
        $table->add_index('category_idx', XMLDB_INDEX_NOTUNIQUE, ['categoryid', 'active']);
        $table->add_index('dates_idx', XMLDB_INDEX_NOTUNIQUE, ['startdate', 'enddate']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // gmk_wellness_event ------------------------------------------------
        $table = new xmldb_table('gmk_wellness_event');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('title', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('summary', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('description', XMLDB_TYPE_TEXT, 'long', null, XMLDB_NOTNULL, null, null);
        $table->add_field('category', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, 'otro');
        $table->add_field('startdate', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('enddate', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('modality', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, 'presencial');
        $table->add_field('location', XMLDB_TYPE_CHAR, '255', null, null, null, '');
        $table->add_field('virtual_url', XMLDB_TYPE_CHAR, '255', null, null, null, '');
        $table->add_field('capacity', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('requires_registration', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('allow_waitlist', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('registration_opens_at', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('registration_closes_at', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('organizer_name', XMLDB_TYPE_CHAR, '128', null, null, null, '');
        $table->add_field('organizer_email', XMLDB_TYPE_CHAR, '255', null, null, null, '');
        $table->add_field('cover_path', XMLDB_TYPE_CHAR, '255', null, null, null, '');
        $table->add_field('active', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('active_idx', XMLDB_INDEX_NOTUNIQUE, ['active']);
        $table->add_index('startdate_idx', XMLDB_INDEX_NOTUNIQUE, ['startdate']);
        $table->add_index('category_idx', XMLDB_INDEX_NOTUNIQUE, ['category', 'active']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // gmk_wellness_event_files -------------------------------------
        $table = new xmldb_table('gmk_wellness_event_files');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('eventid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('kind', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, 'handout');
        $table->add_field('label', XMLDB_TYPE_CHAR, '128', null, null, null, '');
        $table->add_field('url', XMLDB_TYPE_CHAR, '255', null, null, null, '');
        $table->add_field('file_path', XMLDB_TYPE_CHAR, '255', null, null, null, '');
        $table->add_field('mimetype', XMLDB_TYPE_CHAR, '64', null, null, null, '');
        $table->add_field('filesize', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sort', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('eventfk', XMLDB_KEY_FOREIGN, ['eventid'], 'gmk_wellness_event', ['id']);
        
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // gmk_wellness_registration -----------------------------------------
        $table = new xmldb_table('gmk_wellness_registration');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('eventid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('status', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, 'confirmada');
        $table->add_field('modality', XMLDB_TYPE_CHAR, '16', null, null, null, '');
        $table->add_field('registered_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('attended_at', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('cancelled_at', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('source', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, 'lxp');
        $table->add_field('registered_by', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('notes', XMLDB_TYPE_TEXT, 'medium', null, null, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('eventfk', XMLDB_KEY_FOREIGN, ['eventid'], 'gmk_wellness_event', ['id']);
        $table->add_key('userfk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_index('event_user_uix', XMLDB_INDEX_UNIQUE, ['eventid', 'userid']);
        
        
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // gmk_wellness_dynamic_form -----------------------------------------
        $table = new xmldb_table('gmk_wellness_dynamic_form');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('eventid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('title', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('description', XMLDB_TYPE_TEXT, 'medium', null, null, null, null);
        $table->add_field('schema_json', XMLDB_TYPE_TEXT, 'long', null, XMLDB_NOTNULL, null, null);
        $table->add_field('active', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('eventfk', XMLDB_KEY_FOREIGN, ['eventid'], 'gmk_wellness_event', ['id']);
        
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // gmk_wellness_form_resp --------------------------------
        $table = new xmldb_table('gmk_wellness_form_resp');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('formid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('eventid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('answers_json', XMLDB_TYPE_TEXT, 'long', null, XMLDB_NOTNULL, null, null);
        $table->add_field('submitted_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('formfk', XMLDB_KEY_FOREIGN, ['formid'], 'gmk_wellness_dynamic_form', ['id']);
        $table->add_key('userfk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_index('form_user_uix', XMLDB_INDEX_UNIQUE, ['formid', 'userid']);
        $table->add_index('form_event_idx', XMLDB_INDEX_NOTUNIQUE, ['eventid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20260901000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260902000) {

        // Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼
        // WELLNESS MODULE Ã¢â€Å“ÃƒÂ³Ãƒâ€ÃƒÂ©Ã‚Â¼Ãƒâ€Ãƒâ€¡ÃƒËœ Phase 2: RF-03 (psychology appointments) + RF-09.3
        // 4 tables: psychology schedule slots, appointments, staff role
        // mapping (replaces the legacy wellness_psychology_email_dulce /
        // _jorge settings), staff audit log.
        // Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼

        // gmk_wellness_psy_slot -----------------------------
        $table = new xmldb_table('gmk_wellness_psy_slot');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('psychologist_userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('weekday', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('starttime', XMLDB_TYPE_CHAR, '5', null, XMLDB_NOTNULL, null, null);
        $table->add_field('endtime', XMLDB_TYPE_CHAR, '5', null, XMLDB_NOTNULL, null, null);
        $table->add_field('modality', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, 'presencial');
        $table->add_field('duration_minutes', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '45');
        $table->add_field('location', XMLDB_TYPE_CHAR, '255', null, null, null, '');
        $table->add_field('active', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('valid_from', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('valid_until', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('psychofk', XMLDB_KEY_FOREIGN, ['psychologist_userid'], 'user', ['id']);
        $table->add_index('psycho_active_idx', XMLDB_INDEX_NOTUNIQUE, ['psychologist_userid', 'active']);
        $table->add_index('psycho_weekday_idx', XMLDB_INDEX_NOTUNIQUE, ['weekday', 'starttime']);
        $table->add_index('psycho_validity_idx', XMLDB_INDEX_NOTUNIQUE, ['valid_from', 'valid_until']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // gmk_wellness_psy_appts -------------------------------
        $table = new xmldb_table('gmk_wellness_psy_appts');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('slotid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('psychologist_userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('appointment_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('duration_minutes', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '45');
        $table->add_field('modality', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, 'presencial');
        $table->add_field('reason', XMLDB_TYPE_TEXT, 'medium', null, XMLDB_NOTNULL, null, null);
        $table->add_field('status', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, 'pendiente');
        $table->add_field('status_changed_at', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('status_changed_by', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('attendees_notes', XMLDB_TYPE_TEXT, 'medium', null, null, null, null);
        $table->add_field('student_notified_at', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('staff_notified_at', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('cancelled_by', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('cancel_reason', XMLDB_TYPE_TEXT, 'medium', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userfk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_key('slotfk', XMLDB_KEY_FOREIGN, ['slotid'], 'gmk_wellness_psy_slot', ['id']);
        $table->add_key('psychofk', XMLDB_KEY_FOREIGN, ['psychologist_userid'], 'user', ['id']);
        
        // psycho_when_idx removed: the FK psychofk on psychologist_userid
        // already creates a covering index; the redundant non-unique
        // index collided at xmldb time.
        $table->add_index('status_idx', XMLDB_INDEX_NOTUNIQUE, ['status']);
        $table->add_index('when_idx', XMLDB_INDEX_NOTUNIQUE, ['appointment_at']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // gmk_wellness_staff_role -------------------------------------------
        $table = new xmldb_table('gmk_wellness_staff_role');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('rolekey', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $table->add_field('role_label', XMLDB_TYPE_CHAR, '128', null, null, null, '');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('email_override', XMLDB_TYPE_CHAR, '255', null, null, null, '');
        $table->add_field('notify_on_request', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('notify_on_change', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('active', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userfk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_index('rolekey_uix', XMLDB_INDEX_UNIQUE, ['rolekey']);
        
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Migration: copy legacy wellness_psychology_email_dulce / _jorge
        // settings into gmk_wellness_staff_role. Idempotent: only acts if the
        // legacy setting exists AND no rolekey row is yet present.
        $legacyDulce = get_config('local_grupomakro_core', 'wellness_psychology_email_dulce');
        $legacyJorge = get_config('local_grupomakro_core', 'wellness_psychology_email_jorge');
        $now = time();
        if (!empty($legacyDulce) && !$DB->record_exists('gmk_wellness_staff_role', ['rolekey' => 'talento_humano'])) {
            $DB->insert_record('gmk_wellness_staff_role', (object)[
                'rolekey'           => 'talento_humano',
                'role_label'        => 'Dulce Jurado Ã¢â€Å“ÃƒÂ³Ãƒâ€ÃƒÂ©Ã‚Â¼Ãƒâ€Ãƒâ€¡ÃƒËœ Talento Humano',
                'userid'            => 0,
                'email_override'    => (string)$legacyDulce,
                'notify_on_request' => 1,
                'notify_on_change'  => 1,
                'active'            => 1,
                'usermodified'      => 2,
                'timecreated'       => $now,
                'timemodified'      => $now,
            ]);
        }
        if (!empty($legacyJorge) && !$DB->record_exists('gmk_wellness_staff_role', ['rolekey' => 'bienestar_jefe'])) {
            $DB->insert_record('gmk_wellness_staff_role', (object)[
                'rolekey'           => 'bienestar_jefe',
                'role_label'        => 'Jorge Oviedo Ã¢â€Å“ÃƒÂ³Ãƒâ€ÃƒÂ©Ã‚Â¼Ãƒâ€Ãƒâ€¡ÃƒËœ Bienestar Estudiantil',
                'userid'            => 0,
                'email_override'    => (string)$legacyJorge,
                'notify_on_request' => 1,
                'notify_on_change'  => 1,
                'active'            => 1,
                'usermodified'      => 2,
                'timecreated'       => $now,
                'timemodified'      => $now,
            ]);
        }

        // gmk_wellness_staff_audit ------------------------------------------
        $table = new xmldb_table('gmk_wellness_staff_audit');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('rolekey', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $table->add_field('old_userid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('new_userid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('old_email', XMLDB_TYPE_CHAR, '255', null, null, null, '');
        $table->add_field('new_email', XMLDB_TYPE_CHAR, '255', null, null, null, '');
        $table->add_field('changed_by', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('changed_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('note', XMLDB_TYPE_TEXT, 'medium', null, null, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('rolekey_at_idx', XMLDB_INDEX_NOTUNIQUE, ['rolekey', 'changed_at']);
        $table->add_index('changed_by_idx', XMLDB_INDEX_NOTUNIQUE, ['changed_by']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20260902000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260903000) {

        // Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼
        // WELLNESS MODULE Ã¢â€Å“ÃƒÂ³Ãƒâ€ÃƒÂ©Ã‚Â¼Ãƒâ€Ãƒâ€¡ÃƒËœ Phase 3: Carnet digital (RF-07, RF-09.4)
        // 1 table: gmk_wellness_carnet (digital ID card with QR token + photo).
        // Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼

        $table = new xmldb_table('gmk_wellness_carnet');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('fullname', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('documentnumber', XMLDB_TYPE_CHAR, '64', null, null, null, '');
        $table->add_field('learning_plan_name', XMLDB_TYPE_CHAR, '255', null, null, null, '');
        $table->add_field('admission_date', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('valid_from', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('valid_until', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('status', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, 'activo');
        $table->add_field('qr_token', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $table->add_field('photo_path', XMLDB_TYPE_CHAR, '255', null, null, null, '');
        $table->add_field('issued_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('revoked_at', XMLDB_TYPE_INTEGER, '10', null, null, null, '0');
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        // userfk FK removed: the user_uix UNIQUE already creates a
        // covering index on userid and enforces 1:1. The carnet is
        // optional and lazy-issued, so we do not need referential
        // integrity with {user} Ãƒâ€Ãƒâ€¡ÃƒÂ¶ orphaning the carnet when a user
        // is deleted is the desired behaviour.
        $table->add_index('user_uix', XMLDB_INDEX_UNIQUE, ['userid']);
        $table->add_index('qr_token_uix', XMLDB_INDEX_UNIQUE, ['qr_token']);
        $table->add_index('status_idx', XMLDB_INDEX_NOTUNIQUE, ['status', 'valid_until']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20260903000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260904000) {

        // Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼
        // WELLNESS MODULE Ã¢â€Å“ÃƒÂ³Ãƒâ€ÃƒÂ©Ã‚Â¼Ãƒâ€Ãƒâ€¡ÃƒËœ Hotfixes from internal audit (36 findings F-01..F-36).
        // No schema changes: the install.xml of Phase 2 already used the
        // correct UNIQUE(rolekey) index after F-23. The changes live in the
        // managers, services.php, settings.php, lib.php, lang and the
        // user_login_handler.
        // Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼

        // The schema index correction (F-23) is reflected both in install.xml
        // (for fresh installs) and here in the index definition above
        // (in case an existing site was on the old UNIQUE(rolekey,active)).
        // Since the index is UNIQUE not NOTUNIQUE, fresh installs get the
        // new one; sites that previously had the old one would need a
        // one-off backfill Ã¢â€Å“ÃƒÂ³Ãƒâ€ÃƒÂ©Ã‚Â¼Ãƒâ€Ãƒâ€¡ÃƒËœ that's out of scope for the hotfix.

        upgrade_plugin_savepoint(true, 20260904000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260905000) {

        // Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼
        // WELLNESS MODULE Ã¢â€Å“ÃƒÂ³Ãƒâ€ÃƒÂ©Ã‚Â¼Ãƒâ€Ãƒâ€¡ÃƒËœ Hotfixes round 2 (8 findings, F-06 + N-01..N-05 + F-18 + F-32).
        // No schema changes; behavioural-only fixes that do not need an
        // upgrade step beyond the savepoint marker.
        // Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼

        upgrade_plugin_savepoint(true, 20260905000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260906000) {

        // Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼
        // WELLNESS MODULE Ã¢â€Å“ÃƒÂ³Ãƒâ€ÃƒÂ©Ã‚Â¼Ãƒâ€Ãƒâ€¡ÃƒËœ Hotfix from internal audit round 3.
        // Behavioural-only fix in wellness_staff_manager::upsert(): now
        // reads via get_role() so that re-activating a seeded-but-disabled
        // rolekey does not collide with UNIQUE(rolekey). No schema change.
        // Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼Ã¢â€Å“ÃƒÂ³Ãƒâ€Ãƒâ€¡ÃƒËœÃƒâ€ÃƒÂ©Ã‚Â¼

        upgrade_plugin_savepoint(true, 20260906000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260907000) {

        // -------------------------------------------------------------------
        // WELLNESS - Imagen de portada para formularios dinamicos (RF-06).
        // Convenios y eventos ya tenian logo_path / cover_path; el formulario
        // no. Se guarda la URL absoluta de pluginfile para que la LXP (otro
        // dominio) la resuelva tal cual.
        // -------------------------------------------------------------------
        $table = new xmldb_table('gmk_wellness_dynamic_form');
        $field = new xmldb_field('cover_path', XMLDB_TYPE_CHAR, '255', null, null, null, '', 'schema_json');
        if ($dbman->table_exists($table) && !$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 20260907000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260908000) {

        // -------------------------------------------------------------------
        // WELLNESS FASE 4 - Evaluacion docente post-sesion (RF-08).
        // Decisiones de producto confirmadas con el cliente:
        //   * SIN ANONIMATO: se guarda y se muestra el userid del estudiante.
        //   * Disparador POR SESION: una evaluacion por (sesion, estudiante).
        // Filtros acordados: se excluyen las clases de modulo
        // (gmk_class.is_module = 1) y las sesiones de revalida.
        // -------------------------------------------------------------------
        $table = new xmldb_table('gmk_wellness_teacher_eval');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('classid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sessionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sessiondate', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('corecourseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('instructorid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('status', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL, null, 'enviada');
        $table->add_field('rating_overall', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('rating_clarity', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('rating_punctuality', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('comment', XMLDB_TYPE_TEXT, 'medium', null, null, null, null);
        $table->add_field('submitted_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userfk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        // Una sola fila por (sesion, estudiante): enviar o descartar ocupa el
        // hueco, de modo que el popup no vuelve a aparecer.
        $table->add_index('session_user_uix', XMLDB_INDEX_UNIQUE, ['sessionid', 'userid']);
        $table->add_index('class_status_idx', XMLDB_INDEX_NOTUNIQUE, ['classid', 'status']);
        $table->add_index('instructor_date_idx', XMLDB_INDEX_NOTUNIQUE, ['instructorid', 'sessiondate']);
        $table->add_index('user_status_idx', XMLDB_INDEX_NOTUNIQUE, ['userid', 'status']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20260908000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20260909000) {
        // Scheduler parameters become GLOBAL.
        //
        // Shift windows, lunch, interval, session duration, subject loads and
        // holidays used to be scoped per academic period, so every new period was
        // born empty and the planner silently fell back to its hardcoded defaults.
        // Seed the global scope from the most recent period that actually has
        // data, and leave the per-period rows in place as history.
        $scope = \local_grupomakro_core\local\scheduler_settings::GLOBAL_SCOPE;

        // --- 1. Config blob -> plugin config ---
        if (!\local_grupomakro_core\local\scheduler_settings::config_is_usable(
                \local_grupomakro_core\local\scheduler_settings::decode_config(
                    get_config('local_grupomakro_core', 'scheduler_config')))) {
            $periods = $DB->get_records_select(
                'gmk_academic_periods',
                'configsettings IS NOT NULL',
                [],
                'startdate DESC',
                'id, name, configsettings'
            );
            foreach ($periods as $prev) {
                $candidate = \local_grupomakro_core\local\scheduler_settings::decode_config($prev->configsettings);
                if (\local_grupomakro_core\local\scheduler_settings::config_is_usable($candidate)) {
                    \local_grupomakro_core\local\scheduler_settings::save_config($candidate);
                    break;
                }
            }
        }

        // --- 2. Subject loads and holidays -> academicperiodid = 0 ---
        // Copy from the newest period that has rows. Idempotent: skipped entirely
        // once the global scope is populated.
        $seed = function($table) use ($DB, $scope) {
            if ($DB->record_exists($table, ['academicperiodid' => $scope])) {
                return 0;
            }
            $source = $DB->get_records_sql(
                "SELECT t.academicperiodid, MAX(p.startdate) AS startdate
                   FROM {" . $table . "} t
                   JOIN {gmk_academic_periods} p ON p.id = t.academicperiodid
                  WHERE t.academicperiodid <> :scope
               GROUP BY t.academicperiodid
               ORDER BY startdate DESC",
                ['scope' => $scope],
                0,
                1
            );
            if (empty($source)) {
                return 0;
            }
            $sourceid = (int)reset($source)->academicperiodid;
            $copied = 0;
            foreach ($DB->get_records($table, ['academicperiodid' => $sourceid]) as $row) {
                unset($row->id);
                $row->academicperiodid = $scope;
                $row->timecreated = time();
                $row->timemodified = time();
                $DB->insert_record($table, $row);
                $copied++;
            }
            return $copied;
        };

        $seed('gmk_subject_loads');
        $seed('gmk_holidays');

        upgrade_plugin_savepoint(true, 20260909000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001000) {

        // Credit report: register the new view_credit_report capability
        // declared in db/access.php so pages/credit_report.php's
        // require_capability() call does not fail on existing installs.
        // update_capabilities() is idempotent: it is a no-op for caps
        // already registered and creates only the missing ones.
        update_capabilities('local_grupomakro_core');

        upgrade_plugin_savepoint(true, 20261001000, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001018) {
        // Guest meeting host: records which browser claimed the moderator role for
        // each RUN of a guest BBB meeting (BBB createTime identifies the run), so
        // the first person to open the guest link joins as moderator and everybody
        // after them joins as viewer. The unique index on runkey is what makes the
        // claim atomic when two people open the link at the same instant.
        $table = new xmldb_table('gmk_guest_meeting_host');
        $table->add_field('id',           XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('cmid',         XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, null, '0');
        $table->add_field('meetingid',    XMLDB_TYPE_CHAR,    '100', null, XMLDB_NOTNULL, null, null);
        $table->add_field('createtime',   XMLDB_TYPE_CHAR,    '32',  null, XMLDB_NOTNULL, null, null);
        $table->add_field('runkey',       XMLDB_TYPE_CHAR,    '40',  null, XMLDB_NOTNULL, null, null);
        $table->add_field('hosttoken',    XMLDB_TYPE_CHAR,    '64',  null, XMLDB_NOTNULL, null, null);
        $table->add_field('hostname',     XMLDB_TYPE_CHAR,    '255', null, null, null, null);
        $table->add_field('userid',       XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated',  XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('runkey_uix',      XMLDB_INDEX_UNIQUE,    ['runkey']);
        $table->add_index('cmid_idx',        XMLDB_INDEX_NOTUNIQUE, ['cmid']);
        $table->add_index('timecreated_idx', XMLDB_INDEX_NOTUNIQUE, ['timecreated']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20261001018, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001019) {
        // LXP schedule selection ships DISABLED: while the Academic Directorate
        // owns enrolment, students must not pick schedules for classes that are
        // still being planned. Written explicitly (instead of leaning on the
        // setting default) so the box renders unticked and the state is auditable
        // in mdl_config_plugins. An existing value is never overwritten, so a
        // later re-run of this upgrade cannot undo an admin's decision.
        if (get_config('local_grupomakro_core', 'enable_student_schedule_selection') === false) {
            set_config('enable_student_schedule_selection', 0, 'local_grupomakro_core');
        }

        upgrade_plugin_savepoint(true, 20261001019, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001020) {
        // WITHDRAWAL OPTIONS: amplÃ¢â€Å“Ã‚Â¡a el menÃ¢â€Å“Ã¢â€¢â€˜ del customfield studentstatus
        // para que admita los valores institucionales que sincroniza Odoo
        // (aplazado/retirado/suspendido/desertor/graduado/egresado). Es
        // idempotente: solo reemplaza param1 si la opciÃ¢â€Å“Ã¢â€â€šn ya existÃ¢â€Å“Ã‚Â¡a.
        $options = "activo\n\r"
                 . "inactivo\n\r"
                 . "aplazado\n\r"
                 . "retirado\n\r"
                 . "suspendido\n\r"
                 . "desertor\n\r"
                 . "graduado\n\r"
                 . "egresado";
        $field = $DB->get_record('user_info_field', ['shortname' => 'studentstatus']);
        if ($field) {
            $field->param1 = $options;
            $DB->update_record('user_info_field', $field);
        }
        upgrade_plugin_savepoint(true, 20261001020, 'local', 'grupomakro_core');
    }

    // 20261001021 y 20261001022: solo bump de version. Los cambios los recoge
    // purge_caches al recargar clases WS / JS de Vue. Aqui no hay schema que
    // migrar.
    if ($oldversion < 20261001022) {
        upgrade_plugin_savepoint(true, 20261001022, 'local', 'grupomakro_core');
    }

    // 20261001024: no schema changes; the new admin_delete_wellness_event WS is
    // picked up by purge_caches via services.php.
    if ($oldversion < 20261001024) {
        upgrade_plugin_savepoint(true, 20261001024, 'local', 'grupomakro_core');
    }

    // 20261001025: no schema changes; new admin_list_event_registrations +
    // admin_cancel_event_registration WS are picked up by purge_caches.
    if ($oldversion < 20261001025) {
        upgrade_plugin_savepoint(true, 20261001025, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001023) {
        // WELLNESS EVENTS: link de invitado BBB (RF-04). Antes el admin solo
        // podia pegar una URL externa (Zoom, Teams) en el campo virtual_url.
        // Ahora cada evento puede tener su propia sala BBB con link de
        // invitado (patron /local/grupomakro_core/pages/guest_join.php?id=cmid)
        // reutilizando la infraestructura BBB de manage_meetings.php. La
        // columna guarda el cmid del bigbluebuttonbn creado en la portada;
        // 0 = el evento aun no tiene sala asignada.
        $table = new xmldb_table('gmk_wellness_event');
        $field = new xmldb_field('bbb_cmid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $index = new xmldb_index('bbb_cmid_idx', XMLDB_INDEX_NOTUNIQUE, ['bbb_cmid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        upgrade_plugin_savepoint(true, 20261001023, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001028) {
        // Grant view_academic_panel to every staff role: the academic panel is
        // now the default landing for all of them, so each one needs to be able
        // to open it. assign_capabilities_to_internal_roles() is idempotent and
        // re-applies the whole matrix.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001028, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001031) {
        // Bienestar gains the read-only Attendance and Grades reports.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001031, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001032) {
        // New manage_homologations capability + wider bundles for Secretaria
        // Academica and Registros Academicos. update_capabilities() inside
        // assign_capabilities_to_internal_roles() registers the new definition
        // from db/access.php before the matrix is re-applied.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001032, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001033) {
        // Secretaria Academica gains the academic planner; Registros Academicos
        // gains the class schedules page and its edit actions.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001033, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001037) {
        // Bienestar can consult the class schedules page.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001037, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001042) {
        // Bienestar can read the student's Moodle profile.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001042, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001047) {
        // Registros Academicos gains the academic planner with all its functions.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001047, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001052) {
        // MALLA POR GRUPO. Hasta ahora "que asignatura ve cada grupo en cada periodo"
        // no se declaraba en ningun sitio: se DEDUCIA con una formula implementada tres
        // veces (planning_manager::get_natural_period_index, su copia en JS, y la
        // simulacion de oleada de la matriz), y las tres se desincronizaron en
        // produccion. Esta tabla permite declararlo explicitamente.
        //
        // El grupo es una cohorte DERIVADA -no hay entidad de grupo-, asi que se
        // identifica por columnas de valor: (learningplanid, intake_period, jornada)
        // mas el nivel (periodid) en que ese grupo cursa la asignatura.
        //
        // gmk_course_projections no servia: su unica clave es
        // (learning_courses_id, subperiodid, jornada), no tiene cohorte ni periodo
        // lectivo, y al colgar de local_learning_courses impide anadir a un grupo una
        // asignatura que no este en el plan. Se deja intacta hasta retirar
        // academic_planning.php.
        $table = new xmldb_table('gmk_group_curriculum');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('learningplanid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        // Cohorte = el campo de perfil periodo_ingreso ('2026-V'). Es texto, no FK.
        $table->add_field('intake_period', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        // Cadena vacia = la fila aplica a todas las jornadas del grupo.
        $table->add_field('jornada', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, '');
        // Nivel del PLAN en que el grupo cursa la asignatura (cuatrimestre).
        $table->add_field('periodid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('subperiodid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        // Periodo lectivo real en que se dictara. NULL = aun sin ubicar en el calendario.
        $table->add_field('academicperiodid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        // 0 = heredada del plan, 1 = anadida a mano, 2 = excluida para este grupo.
        // El 2 es lo que evita que el plan sea camisa de fuerza sin tocar
        // local_learning_courses (escribir ahi rematricula a todo el plan y manda correo).
        $table->add_field('source', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        // 0 = planificada, 1 = confirmada, 2 = cancelada.
        $table->add_field('status', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('notes', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);

        // Una asignatura no puede estar dos veces en el mismo grupo y nivel.
        $table->add_index('idx_group_course', XMLDB_INDEX_UNIQUE,
            ['learningplanid', 'intake_period', 'jornada', 'periodid', 'courseid']);
        // La consulta dominante: la malla completa de una cohorte.
        $table->add_index('idx_plan_intake', XMLDB_INDEX_NOTUNIQUE, ['learningplanid', 'intake_period']);
        // Para la demanda del scheduler: todo lo que cae en un periodo lectivo.
        $table->add_index('idx_academicperiod', XMLDB_INDEX_NOTUNIQUE, ['academicperiodid']);
        // Para detectar asignaturas comunes entre grupos.
        $table->add_index('idx_course', XMLDB_INDEX_NOTUNIQUE, ['courseid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20261001052, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001053) {
        // Secretaria Academica can view and edit user profiles.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001053, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001054) {
        // Bienestar can export the student list from the academic panel.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001054, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001056) {
        // Roles that publish the board need moodle/calendar:manageentries, or
        // add_moduleinfo() dies half way and leaves BBB rooms unlinked.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001056, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001058) {
        // Director Academico: consulta del libro de calificaciones nativo.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001058, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001060) {
        // Secretaria Academica: libro de calificaciones y actividades con edicion.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001060, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001061) {
        // Director Academico: modo de edicion del curso (actividades).
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001061, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001062) {
        // Director y Secretaria: mod/*:addinstance, o el selector de actividades
        // sale vacio pese a tener el modo de edicion.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001062, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001063) {
        // Director y Secretaria: ver el contenido de las secciones de clase, que
        // estan restringidas al grupo de cada clase.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001063, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001064) {
        // Director y Secretaria: mod/<modname>:view, sin la cual Moodle apaga
        // uservisible y la actividad que acaban de crear les sale "oculta".
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001064, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001065) {
        // Director Academico: edicion del libro de calificaciones nativo
        // (moodle/grade:edit + gradereport/singleview:view) y reestructura del
        // gradebook (moodle/grade:manage + moodle/grade:manageletters). Hasta
        // 20261001058 el Director solo tenia acceso de consulta. Se concede
        // ademas la nueva cap local/grupomakro_core:import_grades para abrirle
        // import_grades.php y los dos endpoints AJAX, antes siteadmin-only por
        // Q6. update_capabilities() registra la cap nueva por si el plugin se
        // actualiza sin pasar por install/.
        update_capabilities('local_grupomakro_core');
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001065, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001066) {
        // Director Academico: revisar y actualizar entregas del modulo Assign.
        // mod/assign:grade es la cap que save_grade.php y reopen_assignment.php
        // piden a nivel de context_module, y la que abre la UI nativa de
        // /mod/assign/view.php y /mod/assign/submissions.php. mod/assign:viewgrades
        // es su pareja de lectura: ver las notas que otros docentes ya pusieron.
        // mod/assign:view y mod/assign:addinstance ya estaban desde 20261001062
        // y 20261001064 via el loop modcaps. Quedan fuera a proposito:
        // mod/assign:editothersubmission (edita el archivo del alumno, no fue
        // pedido) y mod/quiz:grade ("entregas" es de Assign; los quizzes son
        // "intentos" y un flujo distinto con cap propia).
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001066, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001067) {
        // Secretaria Academica iguala al Director en gradebook y entregas.
        // Hasta 20261001060 el bundle era grade:edit + singleview:view +
        // manageactivities; este PR anade moodle/grade:manage y
        // moodle/grade:manageletters (reestructurar categorias y letras del
        // gradebook - AVISO: grade:manage recalcula la nota final de TODOS
        // los alumnos del curso al cambiar un peso), mod/assign:grade +
        // mod/assign:viewgrades (calificar entregas individuales de tareas,
        // los WS save_grade.php y reopen_assignment.php) y
        // local/grupomakro_core:import_grades (importacion masiva desde
        // Excel, antes solo Director). Esto revierte la decision original
        // del PR 20261001060 que dejaba grade:manage y grade:manageletters
        // fuera del bundle de Secretaria: homologar notas (manage_homologations)
        // tenia que pedirselo al Director cada vez. Se mantienen fuera:
        // course:update, sectionvisibility/movesections, backup:backuptargetimport,
        // mod/assign:editothersubmission, mod/quiz:grade.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001067, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001068) {
        // Coordinador de Bienestar: modificar registros de asistencia desde la
        // UI nativa de Moodle (/mod/attendance/view.php y take.php). Hasta
        // aqui solo veia el dashboard del plugin (absence_dashboard, view_grade_
        // report, view_failed_subjects_report) y los PDFs (view_attendance_pdf).
        // A partir de este PR entra a cualquier curso sin estar matriculado
        // (moodle/course:view + viewparticipants) y opera sobre la actividad de
        // asistencia con las caps core mod/attendance:view, takeattendances
        // (registrar/modificar asistencia), changeattendances (modificar
        // registros ya tomados por otros), manageattendances (gestionar la
        // actividad) y
        // viewreports (ver reportes nativos). Decisiones: NO se da addinstance
        // (Bienestar no crea actividades de asistencia nuevas, eso sigue siendo
        // del docente al crear la clase) ni export (la cap del plugin ya cubre
        // la salida PDF). La regla institucional de "no marcar presente" del
        // PR 20261001009 es del flujo del teacher dashboard, NO de la UI nativa
        // de Moodle: Bienestar puede marcar cualquier estado, incluido presente.
        // Esto es un cambio material respecto a la politica anterior: Bienestar
        // ahora modifica datos academicos directamente. Si se quiere revertir,
        // unassign_capability() en la UI de roles es suficiente.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001068, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001069) {
        // Director Academico: ver envios, modo edicion y calificar/modificar
        // cualquier actividad. Tenia mod/assign:grade pero la tabla de envios
        // salia vacia: 1109 de 1175 tareas estan en "grupos separados" y sin
        // moodle/site:accessallgroups el Director (miembro de ningun grupo)
        // veia 0 grupos. Se suman accessallgroups, site:manageblocks (switch de
        // edicion fuera de course/view.php), caps de gradebook para corregir
        // notas (viewhidden, hide, lock/unlock, managegradingforms, history),
        // Assign (extensiones, overrides, managegrades/releasegrades), Quiz
        // (viewreports, grade, regrade, manage + banco de preguntas), forum:grade,
        // Lesson y H5P. Fuera: quiz:deleteattempts, assign:editothersubmission,
        // assign:revealidentities y las notificaciones por correo.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001069, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001070) {
        // Coordinador de Bienestar: las caps de asistencia de 20261001068 no
        // alcanzaban. Las 270 actividades de asistencia estan en secciones
        // restringidas por grupo y en modo grupos separados, y Bienestar no es
        // miembro de ningun grupo: la actividad salia oculta y con 0 sesiones.
        // Se suman moodle/course:ignoreavailabilityrestrictions,
        // moodle/site:accessallgroups y moodle/site:viewfullnames.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001070, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001071) {
        // Secretaria Academica recibe el mismo bundle que el Director en
        // 20261001069: accessallgroups (sin ella la tabla de envios salia
        // vacia en las tareas de grupos separados), site:manageblocks,
        // correccion de notas en gradebook, Assign, Quiz + banco de
        // preguntas, forum:grade, Lesson y H5P. Asistencia NO se incluye.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001071, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001072) {
        // Coordinador de Bienestar: modo de edicion y edicion de actividades
        // en cualquier curso. Entraba a course/view.php pero sin
        // manageactivities no tenia el switch de edicion. Se suman
        // manageactivities, activityvisibility, viewhiddenactivities,
        // viewhiddensections, calendar:manageentries y site:manageblocks, y
        // entra en $editactivityroles (mod/<modname>:addinstance y :view).
        // Esto incluye mod/attendance:addinstance, que 20261001068 habia
        // dejado fuera. Calificacion NO se incluye.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001072, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001073) {
        // Coordinador de Bienestar: acceso a /course/management.php. La pagina
        // exige moodle/category:manage o moodle/course:create; se eligio
        // category:manage (gestion completa de categorias). El menu superior
        // gana la entrada "Gestionar cursos y categorias" para quien la tenga.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001073, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001074) {
        // Secretaria Academica: mismos accesos que el Director. Recibe las 11
        // caps del plugin que solo tenia el Director (menu de ordenes,
        // contratos, instituciones, diplomas, finanzas, movimientos,
        // revalidaciones extemporaneas y linea de tiempo) y
        // moodle/category:manage para /course/management.php y su acceso
        // directo en el menu. El gradebook ya era igual desde 20261001071.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001074, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001075) {
        // Registros Academicos: ver y editar el perfil del estudiante en
        // /user/profile.php y /user/editadvanced.php. No tenia ninguna cap de
        // usuario; recibe las mismas cinco que Secretaria (viewparticipants,
        // viewdetails, viewalldetails, editprofile, update).
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001075, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001076) {
        // Director Academico: asistencia nativa y BigBlueButton desde la UI de
        // Moodle. Solo tenia mod/attendance:view (vista de estudiante, mode=2
        // con codingerror) y mod/bigbluebuttonbn:view sin :join ("no tiene rol
        // con permiso para unirse", sin grabaciones). Se suman takeattendances,
        // changeattendances, manageattendances, viewreports y bigbluebuttonbn:join.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001076, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001080) {
        // Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡ RET-01: Solicitud de Retiro del Programa Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡
        // (a) Schema: dos tablas nuevas. gmk_wdr guarda cada solicitud del
        // estudiante (con snapshot de sus datos al crear) y gmk_wdr_seq
        // mantiene el correlativo RET-{YYYY}-{NNNN} con un row por ano, lock
        // pesimista al asignar.
        //
        // PatrÃ¢â€Å“Ã¢â€â€šn idÃ¢â€Å“Ã‚Â®ntico al usado por los PRs anteriores del plugin (ver
        // 20230306003, 20260701007, etc.): xmldb_table + add_field + add_key
        // + $dbman->create_table(). NO existe create_table_from_xmldb()
        // en la API de Moodle core, ese mÃ¢â€Å“Ã‚Â®todo fue el que reventÃ¢â€Å“Ã¢â€â€š en el
        // primer intento y abortÃ¢â€Å“Ã¢â€â€š el step a mitad.
        //
        // Idempotente: cada create_table estÃ¢â€Å“ÃƒÂ­ envuelto en
        // if (!$dbman->table_exists($table)) para que re-ejecuciones del
        // step (por ejemplo si Moodle reintenta porque el upgrade
        // fallÃ¢â€Å“Ã¢â€â€š) no revienten por tabla duplicada.

        $table = new xmldb_table('gmk_wdr');
        $table->add_field('id',                       XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid',                   XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, null, '0');
        $table->add_field('request_number',           XMLDB_TYPE_CHAR,    '32',  null, XMLDB_NOTNULL, null, null);
        $table->add_field('fullname',                 XMLDB_TYPE_CHAR,    '255', null, null, null, null);
        $table->add_field('program',                  XMLDB_TYPE_CHAR,    '255', null, null, null, null);
        $table->add_field('current_period',           XMLDB_TYPE_CHAR,    '128', null, null, null, null);
        $table->add_field('last_period',              XMLDB_TYPE_CHAR,    '128', null, null, null, null);
        $table->add_field('phone',                    XMLDB_TYPE_CHAR,    '64',  null, null, null, null);
        $table->add_field('id_number',                XMLDB_TYPE_CHAR,    '64',  null, null, null, null);
        $table->add_field('email',                    XMLDB_TYPE_CHAR,    '255', null, null, null, null);
        $table->add_field('payment_mode',             XMLDB_TYPE_CHAR,    '32',  null, null, null, null);
        $table->add_field('reason',                   XMLDB_TYPE_CHAR,    '32',  null, null, null, null);
        $table->add_field('payment_option',           XMLDB_TYPE_CHAR,    '32',  null, null, null, null);
        $table->add_field('payment_option_detail',    XMLDB_TYPE_CHAR,    '255', null, null, null, null);
        $table->add_field('observations',             XMLDB_TYPE_TEXT,    null,  null, null, null);
        $table->add_field('status',                   XMLDB_TYPE_CHAR,    '32',  null, XMLDB_NOTNULL, null, 'solicitada');
        $table->add_field('received_da_at',           XMLDB_TYPE_INTEGER, '10',  null, null, null, '0');
        $table->add_field('received_da_by',           XMLDB_TYPE_INTEGER, '10',  null, null, null, '0');
        $table->add_field('received_admin_at',        XMLDB_TYPE_INTEGER, '10',  null, null, null, '0');
        $table->add_field('received_admin_by',        XMLDB_TYPE_INTEGER, '10',  null, null, null, '0');
        $table->add_field('scanned_pdf_path',         XMLDB_TYPE_CHAR,    '255', null, null, null, null);
        $table->add_field('rejection_reason',         XMLDB_TYPE_TEXT,    null,  null, null, null);
        $table->add_field('timecreated',              XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified',             XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, null, '0');
        $table->add_field('usermodified',             XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, array('id'));
        $table->add_key('userfk',  XMLDB_KEY_FOREIGN, array('userid'), 'user', array('id'));
        // user_idx on userid removed: the FK userfk already creates a
        // covering index on userid and adding another collides at xmldb time.
        $table->add_index('reqnum_uix', XMLDB_INDEX_UNIQUE, array('request_number'));
        $table->add_index('status_idx', XMLDB_INDEX_NOTUNIQUE, array('status'));
        $table->add_index('time_idx',   XMLDB_INDEX_NOTUNIQUE, array('timecreated'));
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table2 = new xmldb_table('gmk_wdr_seq');
        $table2->add_field('id',           XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table2->add_field('year',         XMLDB_TYPE_INTEGER, '4',  null, XMLDB_NOTNULL, null, '0');
        $table2->add_field('prefix',       XMLDB_TYPE_CHAR,    '32', null, XMLDB_NOTNULL, null, 'RET');
        $table2->add_field('pad_length',   XMLDB_TYPE_INTEGER, '2',  null, XMLDB_NOTNULL, null, '4');
        $table2->add_field('next_number',  XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1');
        $table2->add_field('timecreated',  XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table2->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table2->add_key('primary', XMLDB_KEY_PRIMARY, array('id'));
        $table2->add_index('year_uix', XMLDB_INDEX_UNIQUE, array('year'));
        if (!$dbman->table_exists($table2)) {
            $dbman->create_table($table2);
        }

        // (b) Re-llamamos create_roles() + assign_capabilities_to_internal_roles()
        //     tambien aqui para que el step sea idempotente y para cubrir el caso
        //     del primer intento del upgrade donde create_roles() corriÃ¢â€Å“Ã¢â€â€š y
        //     gmk_director_general se creÃ¢â€Å“Ã¢â€â€š, pero assign_capabilities_to_internal_roles()
        //     NO terminÃ¢â€Å“Ã¢â€â€š de asignar caps a los 3 roles administrativos
        //     (gmk_registros_academicos solo recibiÃ¢â€Å“Ã¢â€â€š 1 de 2 caps). La segunda
        //     pasada re-asigna todo correctamente. assign_capability() es
        //     idempotente (UPDATE si existe, INSERT si no), por lo que es
        //     seguro re-llamarlo.
        create_roles();
        assign_capabilities_to_internal_roles();

        // (c) Las settings retirement_request_prefix y retirement_request_pad_length
        // son site-wide y necesitan un valor por defecto explicito sin pisar
        // un valor ya existente. Como enable_student_schedule_selection en
        // 20261001019: set_config sin overwrite.
        if (get_config('local_grupomakro_core', 'retirement_request_prefix') === false) {
            set_config('retirement_request_prefix', 'RET', 'local_grupomakro_core');
        }
        if (get_config('local_grupomakro_core', 'retirement_request_pad_length') === false) {
            set_config('retirement_request_pad_length', 4, 'local_grupomakro_core');
        }
        if (get_config('local_grupomakro_core', 'retirement_template_version') === false) {
            set_config('retirement_template_version', '2026.3', 'local_grupomakro_core');
        }

        upgrade_plugin_savepoint(true, 20261001080, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001081) {
        // Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡ RET-01 hotfix 3: completar caps en Registros Academicos Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡Ãƒâ€ÃƒÂ¶Ãƒâ€¡
        // El bump 20261001080 (primer deploy del modulo) corrio
        // assign_capabilities_to_internal_roles() y dejo a Registros Academicos
        // sin las caps view_wdr_requests / manage_wdr_requests: el array
        // $role_caps de gmk_registros_academicos no las incluia. Detectado por
        // una consulta directa a isi_role_capabilities despues del primer
        // upgrade. Este nuevo step es idempotente: assign_capability() hace
        // UPSERT sobre (roleid, contextid, capability), asi que llamarlo de
        // nuevo no rompe ni duplica nada. Al final, los 4 roles administrativos
        // (gmk_director_academico, gmk_secretaria_academica, gmk_registros_academicos,
        // gmk_director_general) tendran las 2 caps de RET-01, y los demas
        // roles solo mantendran la cap create_wdr_request que Moodle les
        // otorga por archetype 'user'.
        if (get_config('local_grupomakro_core', 'version') !== false) {
            assign_capabilities_to_internal_roles();
        }
        upgrade_plugin_savepoint(true, 20261001081, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001082) {
        // Director Academico: acceso completo a /local/grupomakro_core/pages/
        // announcements.php (Mensajes a estudiantes). Solo tenia
        // viewannouncements y la pagina exige manageannouncements, que era
        // exclusiva de Bienestar. Se le concede manageannouncements.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001082, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001085) {
        // RET-01 hotfix 4: el ciclo Procesar con chequeo de balance requiere
        // seis columnas nuevas en gmk_wdr para guardar la auditoria completa
        // del cierre (forzado, partner Odoo, balance, contadores Odoo) y la
        // setting retirement_block_when_has_balance que controla si el chequeo
        // bloquea al admin antes de invocar el wizard de Odoo. Las columnas
        // son NOT NULL false con default 0/'' para que las filas existentes
        // (si las hubiera) no rompan el ALTER. La setting queda en ON por
        // default para alinear con la regla institucional de no permitir
        // retiros con deuda pendiente sin justificacion firmada.
        $dbman = $DB->get_manager();
        $tcratable = new xmldb_table('gmk_wdr');
        $fieldsToAdd = [
            ['forced_at',                XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, false, null, '0'],
            ['forced_by',                XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, false, null, '0'],
            ['forced_reason',            XMLDB_TYPE_TEXT,    null, null, XMLDB_NOTNULL, false, null, null],
            ['processed_at',             XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, false, null, '0'],
            ['processed_by',             XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, false, null, '0'],
            ['process_odoo_partner_id',  XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, false, null, '0'],
            ['process_balance_total',    XMLDB_TYPE_NUMBER,  '20,2',null, XMLDB_NOTNULL, false, null, '0'],
            ['process_balance_currency', XMLDB_TYPE_CHAR,    '16',  null, XMLDB_NOTNULL, false, null, ''],
            ['process_invoices_updated', XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, false, null, '0'],
            ['process_subs_updated',     XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, false, null, '0'],
        ];
        foreach ($fieldsToAdd as $f) {
            // xmldb_field::__construct signature is (name, type, precision,
            // unsigned, notnull, sequence, default, previous). The precision
            // for NUMBER accepts "length,decimals" combined.
            $fld = new xmldb_field($f[0], $f[1], $f[2], $f[3], $f[4], $f[6], $f[7], $f[8]);
            if (!$dbman->field_exists($tcratable, $fld)) {
                $dbman->add_field($tcratable, $fld);
            }
        }

        // Setting por defecto: ON (bloquear retiros con balance pendiente).
        // Un admin que quiera desactivar el bloqueo (p.ej. para limpieza
        // masiva de cohortes cerradas) lo hace en Configuracion general.
        set_config('retirement_block_when_has_balance', 1, 'local_grupomakro_core');

        upgrade_plugin_savepoint(true, 20261001085, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001086) {
        // Psicologo/a: acceso de solo lectura a schedules.php y al calendario
        // global que pinta. Hasta ahora el rol solo veia el panel academico
        // y la agenda psicologica; quedaba fuera del horario de clases aunque
        // lo necesitaba para coordinarse con los estudiantes. Se crea la
        // capability view_schedules (read, archetype user) en db/access.php
        // y se anade al bundle; manage_schedules (escritura) NO se concede,
        // asi que las acciones de copy/delete/reschedule siguen bloqueadas en
        // db/services.php y en el require_capability() de cada WS.
        // assign_capabilities_to_internal_roles() es idempotente y corre
        // con $overwrite=false: solo anade, no revoca.
        assign_capabilities_to_internal_roles();

        upgrade_plugin_savepoint(true, 20261001086, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001091) {
        // GEOFENCING QR DE ASISTENCIA. (a) Nueva tabla gmk_institute_ip_registry
        // poblada por el boton del docente, el script on-site y el recordatorio
        // diario. (b) Kill switch (attendance_qr_restrict_to_institute) por
        // defecto OFF para no romper nada hasta que TI configure las IPs. (c)
        // Token compartido (attendance_qr_institute_token) auto-generado la
        // primera vez; el endpoint publico register_institute_ip.php lo
        // exigira via header X-Institute-Token. (d) Defaults conservadores
        // para los demas settings del feature.
        $dbman = $DB->get_manager();
        $table = new xmldb_table('gmk_institute_ip_registry');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, true, null);
            $table->add_field('ip', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, false, null);
            $table->add_field('source', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, false, 'auto_webhook');
            $table->add_field('registered_by_userid', XMLDB_TYPE_INTEGER, '10', null, null, false, null);
            $table->add_field('registered_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, false, '0');
            $table->add_field('expires_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, false, '0');
            $table->add_field('label', XMLDB_TYPE_CHAR, '255', null, null, false, null);
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('registered_by_userid_fk', XMLDB_KEY_FOREIGN, ['registered_by_userid'], 'user', ['id']);
            $table->add_index('idx_ip_expires', XMLDB_INDEX_NOTUNIQUE, ['ip', 'expires_at']);
            $table->add_index('idx_expires', XMLDB_INDEX_NOTUNIQUE, ['expires_at']);
            $dbman->create_table($table);
        }
        if (get_config('local_grupomakro_core', 'attendance_qr_restrict_to_institute') === false) {
            set_config('attendance_qr_restrict_to_institute', 0, 'local_grupomakro_core');
        }
        if (get_config('local_grupomakro_core', 'attendance_qr_dynamic_ip_ttl_hours') === false) {
            set_config('attendance_qr_dynamic_ip_ttl_hours', 48, 'local_grupomakro_core');
        }
        if (get_config('local_grupomakro_core', 'attendance_qr_reminder_time') === false) {
            set_config('attendance_qr_reminder_time', '06:00', 'local_grupomakro_core');
        }
        if ((string)get_config('local_grupomakro_core', 'attendance_qr_institute_token') === '') {
            set_config('attendance_qr_institute_token', bin2hex(random_bytes(32)), 'local_grupomakro_core');
        }

        upgrade_plugin_savepoint(true, 20261001091, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001092) {
        // PRORROGAS DE ENTREGA POR ACTIVIDAD/ESTUDIANTE DESDE TEACHER_DASHBOARD.
        // (a) Nueva tabla gmk_assignment_extension_log que audita cada prorroga:
        // quien, a quien, en que actividad, antes/despues, motivo. La prorroga
        // en si vive en mdl_assign_overrides (user=NULL, userid=X, groupid=NULL)
        // que es el mecanismo nativo de Moodle para excepciones por usuario.
        // La tabla de auditoria propia resuelve el caso 'quien le dio cuando a
        // quien y por que' sin depender de mantener los rows de Moodle para
        // siempre (porque el docente los puede borrar).
        $dbman = $DB->get_manager();
        $table = new xmldb_table('gmk_assignment_extension_log');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, true, null);
            $table->add_field('assignid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, false, '0');
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, false, '0');
            $table->add_field('old_duedate', XMLDB_TYPE_INTEGER, '10', null, null, false, null);
            $table->add_field('new_duedate', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, false, '0');
            $table->add_field('actor_userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, false, '0');
            $table->add_field('reason', XMLDB_TYPE_TEXT, 'small', null, null, false, null);
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, false, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('assignid_fk', XMLDB_KEY_FOREIGN, ['assignid'], 'assign', ['id']);
            $table->add_key('userid_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $table->add_key('actor_userid_fk', XMLDB_KEY_FOREIGN, ['actor_userid'], 'user', ['id']);
            $table->add_index('idx_assign_user', XMLDB_INDEX_NOTUNIQUE, ['assignid', 'userid']);
            $table->add_index('idx_timecreated', XMLDB_INDEX_NOTUNIQUE, ['timecreated']);
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20261001092, 'local', 'grupomakro_core');
    }


if ($oldversion < 20261001093) {
        // CALIFICACION GRUPAL: nuevo sistema de grupos por actividad, totalmente
        // independiente de mod_assign.groups / groups_members. Tres tablas:
        //   - gmk_activity_group:        cabecera del grupo (cmid, name, maxmembers, mode)
        //   - gmk_activity_group_member: pertenencia estudiante-grupo (snapshot)
        //   - gmk_activity_grading_flag: flag de habilitacion por cmid
        //
        // Los estudiantes se unen a un grupo desde el LXP, el docente arma/override
        // desde Teacher Dashboard, y al calificar puede elegir Individual vs Grupal
        // desde QuickGrader. Cuando ya hay notas grupales previas, se muestra
        // advertencia con opciones "Atras" / "Continuar y sobrescribir" (no bloqueante).

        // 1) gmk_activity_group
        $agtable = new xmldb_table('gmk_activity_group');
        $agtable->add_field('id',            XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $agtable->add_field('cmid',          XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, null, null);
        $agtable->add_field('modname',       XMLDB_TYPE_CHAR,    '20',  null, XMLDB_NOTNULL, null, null);
        $agtable->add_field('classid',       XMLDB_TYPE_INTEGER, '10',  null, null, null, '0');
        $agtable->add_field('name',          XMLDB_TYPE_CHAR,    '120', null, XMLDB_NOTNULL, null, null);
        $agtable->add_field('maxmembers',    XMLDB_TYPE_INTEGER, '4',   null, XMLDB_NOTNULL, null, '5');
        $agtable->add_field('mode',          XMLDB_TYPE_CHAR,    '10',  null, XMLDB_NOTNULL, null, 'open');
        $agtable->add_field('colorindex',    XMLDB_TYPE_INTEGER, '2',   null, XMLDB_NOTNULL, null, '1');
        $agtable->add_field('usermodified',  XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, null, '0');
        $agtable->add_field('timecreated',   XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, null, '0');
        $agtable->add_field('timemodified',  XMLDB_TYPE_INTEGER, '10',  null, XMLDB_NOTNULL, null, '0');

        $agtable->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $agtable->add_key('fk_ag_usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
        $agtable->add_index('idx_ag_cmid', XMLDB_INDEX_NOTUNIQUE, ['cmid']);
        $agtable->add_index('idx_ag_classid', XMLDB_INDEX_NOTUNIQUE, ['classid']);

        if (!$dbman->table_exists($agtable)) {
            $dbman->create_table($agtable);
        }

        // 2) gmk_activity_group_member
        $agm = new xmldb_table('gmk_activity_group_member');
        $agm->add_field('id',        XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $agm->add_field('groupid',   XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $agm->add_field('userid',    XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $agm->add_field('joined_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $agm->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $agm->add_key('fk_agm_group', XMLDB_KEY_FOREIGN, ['groupid'], 'gmk_activity_group', ['id']);
        $agm->add_key('fk_agm_user',  XMLDB_KEY_FOREIGN, ['userid'],  'user', ['id']);
        $agm->add_index('idx_agm_group_user', XMLDB_INDEX_UNIQUE, ['groupid', 'userid']);
        // Note: NOT adding idx_agm_user on (userid) alone because MySQL
        // implicitly creates an index for the FK fk_agm_user on that column;
        // an additional one triggers 'Key fk_agm_user collides with index idx_agm_user'.

        if (!$dbman->table_exists($agm)) {
            $dbman->create_table($agm);
        }

        // 3) gmk_activity_grading_flag
        $agf = new xmldb_table('gmk_activity_grading_flag');
        $agf->add_field('id',         XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $agf->add_field('cmid',       XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $agf->add_field('modname',    XMLDB_TYPE_CHAR,    '20', null, XMLDB_NOTNULL, null, null);
        $agf->add_field('enabled',    XMLDB_TYPE_INTEGER, '1',  null, XMLDB_NOTNULL, null, '1');
        $agf->add_field('mode',       XMLDB_TYPE_CHAR,    '10', null, XMLDB_NOTNULL, null, 'open');
        $agf->add_field('maxmembers', XMLDB_TYPE_INTEGER, '4',  null, XMLDB_NOTNULL, null, '5');
        $agf->add_field('timecreated',XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        $agf->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $agf->add_index('idx_agf_cmid', XMLDB_INDEX_UNIQUE, ['cmid']);

        if (!$dbman->table_exists($agf)) {
            $dbman->create_table($agf);
        }

        upgrade_plugin_savepoint(true, 20261001093, 'local', 'grupomakro_core');
    }


    if ($oldversion < 20261001105) {
        // Latest-grade model: gmk_course_progre.grade now holds the LAST grade
        // placed for the subject (revalidation, module, latest class, Nota Final
        // Integrada; historical sources only as fallback), resolved by
        // course_grade_resolver::sync_progress(). These columns record where it
        // came from and when, so every view reads one stored value.
        $table = new xmldb_table('gmk_course_progre');
        $fields = [
            new xmldb_field('grade_source', XMLDB_TYPE_CHAR, '40', null, null, null, null, 'homologation_by'),
            new xmldb_field('grade_at', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'grade_source'),
            new xmldb_field('grade_classid', XMLDB_TYPE_INTEGER, '10', null, null, null, '0', 'grade_at'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_plugin_savepoint(true, 20261001105, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001106) {
        // Coordinador de Bienestar: descargar la lista de asistencia en PDF.
        // attendance_pdf.php exige local/grupomakro_core:view_attendance_pdf y
        // Bienestar no la tenia (el 20261001068 la dio por concedida sin estar
        // en su array de upgradelib.php).
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001106, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001107) {
        // Mensajeria estudiante-docente (fase 1): hilos por (clase, estudiante),
        // mensajes y punteros de lectura. Ver docs/planning/PLAN_MENSAJERIA_ESTUDIANTE_DOCENTE.md.
        $thread = new xmldb_table('gmk_msg_thread');
        $thread->add_field('id',            XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $thread->add_field('classid',       XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $thread->add_field('courseid',      XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $thread->add_field('studentid',     XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $thread->add_field('createdby',     XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $thread->add_field('status',        XMLDB_TYPE_INTEGER, '1',  null, XMLDB_NOTNULL, null, '0');
        $thread->add_field('lastmessageid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $thread->add_field('lastmessageat', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $thread->add_field('timecreated',   XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $thread->add_field('timemodified',  XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $thread->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $thread->add_index('idx_msgt_class_student', XMLDB_INDEX_UNIQUE, ['classid', 'studentid']);
        $thread->add_index('idx_msgt_student_last', XMLDB_INDEX_NOTUNIQUE, ['studentid', 'lastmessageat']);
        $thread->add_index('idx_msgt_class_last', XMLDB_INDEX_NOTUNIQUE, ['classid', 'lastmessageat']);
        if (!$dbman->table_exists($thread)) {
            $dbman->create_table($thread);
        }

        $message = new xmldb_table('gmk_msg_message');
        $message->add_field('id',             XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $message->add_field('threadid',       XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $message->add_field('senderid',       XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $message->add_field('senderrole',     XMLDB_TYPE_CHAR,    '10', null, XMLDB_NOTNULL, null, 'student');
        $message->add_field('body',           XMLDB_TYPE_TEXT,    null, null, null, null, null);
        $message->add_field('hasattachments', XMLDB_TYPE_INTEGER, '1',  null, XMLDB_NOTNULL, null, '0');
        $message->add_field('deleted',        XMLDB_TYPE_INTEGER, '1',  null, XMLDB_NOTNULL, null, '0');
        $message->add_field('timecreated',    XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $message->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $message->add_index('idx_msgm_thread', XMLDB_INDEX_NOTUNIQUE, ['threadid', 'id']);
        $message->add_index('idx_msgm_sender_time', XMLDB_INDEX_NOTUNIQUE, ['senderid', 'timecreated']);
        if (!$dbman->table_exists($message)) {
            $dbman->create_table($message);
        }

        $read = new xmldb_table('gmk_msg_read');
        $read->add_field('id',                XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $read->add_field('threadid',          XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $read->add_field('userid',            XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $read->add_field('lastreadmessageid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $read->add_field('timeread',          XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $read->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $read->add_index('idx_msgr_thread_user', XMLDB_INDEX_UNIQUE, ['threadid', 'userid']);
        if (!$dbman->table_exists($read)) {
            $dbman->create_table($read);
        }

        upgrade_plugin_savepoint(true, 20261001107, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001111) {
        // QR scans refused because the student was in arrears: the absence views
        // flag those absences as "tried to mark while in mora".
        $table = new xmldb_table('gmk_qr_mora_attempt');
        $table->add_field('id',              XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('sessionid',       XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('userid',          XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('classid',         XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('financialstatus', XMLDB_TYPE_CHAR,    '30', null, XMLDB_NOTNULL, null, '');
        $table->add_field('ipaddress',       XMLDB_TYPE_CHAR,    '45', null, XMLDB_NOTNULL, null, '');
        $table->add_field('traceid',         XMLDB_TYPE_CHAR,    '64', null, XMLDB_NOTNULL, null, '');
        $table->add_field('timecreated',     XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('idx_qrmora_session_user', XMLDB_INDEX_NOTUNIQUE, ['sessionid', 'userid']);
        $table->add_index('idx_qrmora_user_time', XMLDB_INDEX_NOTUNIQUE, ['userid', 'timecreated']);
        $table->add_index('idx_qrmora_trace', XMLDB_INDEX_UNIQUE, ['traceid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        upgrade_plugin_savepoint(true, 20261001111, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001120) {
        // Mesa de ayuda con tickets, fase 1 (docs/planning/PLAN_TICKETS_SOPORTE.md):
        // tablas gmk_tkt_*, rol gmk_gerencia, capacidades support_* y carga
        // inicial de la configuracion (una sola vez, ver local\support\setup).
        $t = new xmldb_table('gmk_tkt_area');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('code', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, '');
        $t->add_field('name', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, '');
        $t->add_field('description', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('icon', XMLDB_TYPE_CHAR, '60', null, XMLDB_NOTNULL, null, '');
        $t->add_field('hours', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('external_url', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, '');
        $t->add_field('external_label', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, '');
        $t->add_field('external_message', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('teacher_visible', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('active', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $t->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('idx_tktarea_code', XMLDB_INDEX_UNIQUE, ['code']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }

        $t = new xmldb_table('gmk_tkt_category');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('areaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('name', XMLDB_TYPE_CHAR, '150', null, XMLDB_NOTNULL, null, '');
        $t->add_field('description', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('confidential', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('requires_attachment', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('autoassign', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $t->add_field('priority_default', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $t->add_field('sla_first_response_min', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('sla_resolution_min', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('active', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $t->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('idx_tktcat_area', XMLDB_INDEX_NOTUNIQUE, ['areaid', 'sortorder']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }

        $t = new xmldb_table('gmk_tkt_agent');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('categoryid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('can_auto_assign', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $t->add_field('max_open', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('idx_tktagent_cat_user', XMLDB_INDEX_UNIQUE, ['categoryid', 'userid']);
        $t->add_index('idx_tktagent_user', XMLDB_INDEX_NOTUNIQUE, ['userid']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }

        $t = new xmldb_table('gmk_tkt_backup');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('backupuserid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('categoryid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('idx_tktbackup_user', XMLDB_INDEX_NOTUNIQUE, ['userid']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }

        $t = new xmldb_table('gmk_tkt_person');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('kind', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, '');
        $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('idx_tktperson_kind_user', XMLDB_INDEX_UNIQUE, ['kind', 'userid']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }

        $t = new xmldb_table('gmk_tkt_presence');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('available', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $t->add_field('modifiedby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('idx_tktpresence_user', XMLDB_INDEX_UNIQUE, ['userid']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }

        $t = new xmldb_table('gmk_tkt_template');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('code', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL, null, '');
        $t->add_field('name', XMLDB_TYPE_CHAR, '150', null, XMLDB_NOTNULL, null, '');
        $t->add_field('body', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('enabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('idx_tkttpl_code', XMLDB_INDEX_UNIQUE, ['code']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }

        $t = new xmldb_table('gmk_tkt_ticket');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('number', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, '');
        $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('requesterrole', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'student');
        $t->add_field('areaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('categoryid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('subject', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, '');
        $t->add_field('status', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, 'nuevo');
        $t->add_field('priority', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $t->add_field('confidential', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('assignedto', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('classid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('learningplanid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('first_response_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('first_response_due', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('resolution_due', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('waiting_since', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('resolved_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('closed_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('reopened_count', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('escalation_level', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('last_student_msg_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('last_staff_msg_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('lastmessageid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('lastmessageat', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('rating', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('rating_comment', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('idx_tkt_number', XMLDB_INDEX_UNIQUE, ['number']);
        $t->add_index('idx_tkt_status_area', XMLDB_INDEX_NOTUNIQUE, ['status', 'areaid']);
        $t->add_index('idx_tkt_assigned_status', XMLDB_INDEX_NOTUNIQUE, ['assignedto', 'status']);
        $t->add_index('idx_tkt_user_status', XMLDB_INDEX_NOTUNIQUE, ['userid', 'status']);
        $t->add_index('idx_tkt_frdue', XMLDB_INDEX_NOTUNIQUE, ['first_response_due']);
        $t->add_index('idx_tkt_resdue', XMLDB_INDEX_NOTUNIQUE, ['resolution_due']);
        $t->add_index('idx_tkt_category', XMLDB_INDEX_NOTUNIQUE, ['categoryid']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }

        $t = new xmldb_table('gmk_tkt_message');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('ticketid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('senderid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('senderrole', XMLDB_TYPE_CHAR, '12', null, XMLDB_NOTNULL, null, 'student');
        $t->add_field('body', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('internal', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('hasattachments', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('deleted', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('idx_tktmsg_ticket', XMLDB_INDEX_NOTUNIQUE, ['ticketid', 'id']);
        $t->add_index('idx_tktmsg_sender_time', XMLDB_INDEX_NOTUNIQUE, ['senderid', 'timecreated']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }

        $t = new xmldb_table('gmk_tkt_read');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('ticketid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('lastreadmessageid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timeread', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('idx_tktread_ticket_user', XMLDB_INDEX_UNIQUE, ['ticketid', 'userid']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }

        $t = new xmldb_table('gmk_tkt_event');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('ticketid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('eventtype', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL, null, '');
        $t->add_field('oldvalue', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('newvalue', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('actorid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('metadata', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('idx_tktevt_ticket', XMLDB_INDEX_NOTUNIQUE, ['ticketid', 'id']);
        $t->add_index('idx_tktevt_type_time', XMLDB_INDEX_NOTUNIQUE, ['eventtype', 'timecreated']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }

        $t = new xmldb_table('gmk_tkt_seq');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('year', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('lastnumber', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('idx_tktseq_year', XMLDB_INDEX_UNIQUE, ['year']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }

        $t = new xmldb_table('gmk_tkt_canned');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('areaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('title', XMLDB_TYPE_CHAR, '150', null, XMLDB_NOTNULL, null, '');
        $t->add_field('body', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('idx_tktcanned_area', XMLDB_INDEX_NOTUNIQUE, ['areaid']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }

        create_roles();
        assign_capabilities_to_internal_roles();
        \local_grupomakro_core\local\support\setup::seed_defaults();

        upgrade_plugin_savepoint(true, 20261001120, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001121) {
        // Mesa de ayuda, fase 2: columnas de escalamiento, acuse y calificacion,
        // tablas gmk_tkt_ack y gmk_tkt_mailgate. Sin cambios de datos: los
        // parametros nuevos (tkt_*) toman su valor por defecto de config::SETTINGS
        // hasta que alguien los guarde en la pagina de configuracion.
        $table = new xmldb_table('gmk_tkt_ticket');
        $fields = [
            ['escalated_at', '10', 'escalation_level'],
            ['assigned_at', '10', 'escalated_at'],
            ['rating_solved', '1', 'rating_comment'],
            ['rated_at', '10', 'rating_solved'],
            ['rating_dismissed', '2', 'rated_at'],
            ['rating_dismissed_at', '10', 'rating_dismissed'],
        ];
        foreach ($fields as [$name, $length, $after]) {
            $field = new xmldb_field($name, XMLDB_TYPE_INTEGER, $length, null, XMLDB_NOTNULL, null, '0', $after);
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        $t = new xmldb_table('gmk_tkt_ack');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('ticketid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timeack', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('how', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, '');
        $t->add_field('snoozekey', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('snoozes', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('snoozeduntil', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('idx_tktack_ticket_user', XMLDB_INDEX_UNIQUE, ['ticketid', 'userid']);
        $t->add_index('idx_tktack_user', XMLDB_INDEX_NOTUNIQUE, ['userid']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }

        $t = new xmldb_table('gmk_tkt_mailgate');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('ticketid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timesent', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('idx_tktmail_ticket_user', XMLDB_INDEX_UNIQUE, ['ticketid', 'userid']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }

        upgrade_plugin_savepoint(true, 20261001121, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001122) {
        // Mesa de ayuda, fase 2 (ampliacion): horario habil propio por agente
        // (gmk_tkt_presence.hours, vacio = hereda el del area: es la carga
        // inicial, sin copiar datos) y capacidad support_reassign para
        // supervisores, gerencia y TI. Mensaje automatico "transferred".
        $table = new xmldb_table('gmk_tkt_presence');
        $field = new xmldb_field('hours', XMLDB_TYPE_TEXT, null, null, null, null, null, 'available');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        require_once(__DIR__ . '/upgradelib.php');
        // Register support_reassign now (Moodle would do it after this step)
        // so it can be given to the roles in the same upgrade.
        update_capabilities('local_grupomakro_core');
        assign_capabilities_to_internal_roles();
        if ($dbman->table_exists('gmk_tkt_template')
                && !$DB->record_exists('gmk_tkt_template', ['code' => 'transferred'])
                && get_config('local_grupomakro_core', 'tkt_seeded')) {
            $DB->insert_record('gmk_tkt_template', (object)['code' => 'transferred',
                'name' => 'Al pasar a otra área o tema',
                'body' => 'Pasamos tu solicitud {numero} a {area} ({categoria}). Te atenderá {agente}.',
                'enabled' => 1, 'timemodified' => time()]);
        }
        upgrade_plugin_savepoint(true, 20261001122, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001123) {
        // Recordatorio (12) y cierre automatico (24) del estudiante en horas
        // HABILES (decision de Ramiro, 18-nov-2026). Solo cambia el texto de la
        // plantilla si nadie la edito; la logica no necesita datos nuevos.
        if ($dbman->table_exists('gmk_tkt_template')) {
            $tpl = $DB->get_record('gmk_tkt_template', ['code' => 'reminder']);
            if ($tpl && trim((string)$tpl->body) === '¿Sigues necesitando ayuda? Si no recibimos respuesta, cerraremos tu solicitud en 12 h.') {
                $DB->update_record('gmk_tkt_template', (object)['id' => $tpl->id,
                    'name' => 'Recordatorio al estudiante sin respuesta (horas hábiles)',
                    'body' => '¿Sigues necesitando ayuda? Si no recibimos respuesta, cerraremos tu solicitud en {horas_cierre} horas hábiles.',
                    'timemodified' => time()]);
            }
        }
        upgrade_plugin_savepoint(true, 20261001123, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001124) {
        // Adjuntos del chat (imagenes, videos y PDF). Los archivos van en la
        // File API (contexto sistema, filearea tkt_attachment, itemid = mensaje);
        // no hay tablas nuevas. La carga inicial guardo los tipos de la fase 3
        // (pdf,jpg,png,docx): si nadie los cambio, pasan a los nuevos.
        if (get_config('local_grupomakro_core', 'tkt_attach_types') === 'pdf,jpg,png,docx') {
            set_config('tkt_attach_types', 'jpg,jpeg,png,webp,gif,heic,mp4,mov,webm,pdf', 'local_grupomakro_core');
        }
        upgrade_plugin_savepoint(true, 20261001124, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001125) {
        // Problemas comunes (respuestas guiadas antes de abrir una solicitud) y
        // su carga inicial para Soporte Tecnologico (solo si la tabla esta vacia).
        $t = new xmldb_table('gmk_tkt_faq');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('areaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('categoryid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('problem', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, '');
        $t->add_field('answer', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('links', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('audience', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'all');
        $t->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('active', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $t->add_field('views', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('solved', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('notsolved', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('idx_tktfaq_area', XMLDB_INDEX_NOTUNIQUE, ['areaid', 'active', 'sortorder']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }
        \local_grupomakro_core\local\support\faq::seed();
        upgrade_plugin_savepoint(true, 20261001125, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001126) {
        // Asistente semanal de la mesa de ayuda: ejecuciones, tipificaciones y
        // sugerencias (problemas comunes nuevos, mejoras y respuestas rapidas)
        // que envia el agente semanal en la nube (rutina de Claude Code) por el
        // servicio gmk_support_ai (WS support_ai_export_closed / submit). Capacidades
        // support_ai_agent (solo el usuario tecnico del agente) y
        // support_assistant (mismos roles que support_manage).
        $t = new xmldb_table('gmk_tkt_ai_run');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('runkey', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, '');
        $t->add_field('model', XMLDB_TYPE_CHAR, '80', null, XMLDB_NOTNULL, null, '');
        $t->add_field('periodfrom', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('periodto', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('tickets', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('classified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('suggestions', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('skipped', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('tokensin', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('tokensout', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('costusd', XMLDB_TYPE_NUMBER, '12, 4', null, null, null, null);
        $t->add_field('summary', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('report', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('status', XMLDB_TYPE_CHAR, '15', null, XMLDB_NOTNULL, null, 'ok');
        $t->add_field('importedby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('idx_tktairun_key', XMLDB_INDEX_UNIQUE, ['runkey']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }
        $t = new xmldb_table('gmk_tkt_ai_class');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('runid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('ticketid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('areaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('categoryid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('problemtype', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, '');
        $t->add_field('problemlabel', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, '');
        $t->add_field('resolutiontype', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, '');
        $t->add_field('resolutionlabel', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, '');
        $t->add_field('resolved', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '2');
        $t->add_field('rating', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('ratingsolved', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('faqid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timeclosed', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('idx_tktaicls_ticket', XMLDB_INDEX_UNIQUE, ['ticketid']);
        $t->add_index('idx_tktaicls_area', XMLDB_INDEX_NOTUNIQUE, ['areaid', 'problemtype']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }
        $t = new xmldb_table('gmk_tkt_ai_sugg');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('runid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('kind', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, '');
        $t->add_field('areaid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('categoryid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('faqid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('problemtype', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, '');
        $t->add_field('title', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, '');
        $t->add_field('body', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('links', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('audience', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'all');
        $t->add_field('rationale', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('ticketids', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('evidence', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('examples', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('stats', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('status', XMLDB_TYPE_CHAR, '15', null, XMLDB_NOTNULL, null, 'pending');
        $t->add_field('resultid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('resolvedby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timeresolved', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('idx_tktaisug_status', XMLDB_INDEX_NOTUNIQUE, ['status', 'areaid']);
        $t->add_index('idx_tktaisug_key', XMLDB_INDEX_NOTUNIQUE, ['kind', 'areaid', 'problemtype']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }
        require_once(__DIR__ . '/upgradelib.php');
        update_capabilities('local_grupomakro_core');
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001126, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001127) {
        // El asistente semanal ya no es una rutina en la nube con token: es una
        // tarea programada local (SSH + CLI). Se quitan el servicio gmk_support_ai,
        // sus tokens y funciones y el usuario tecnico gmk_ia_asistente (borrado si no
        // dejo datos, suspendido si dejo). Solo eso: ningun otro servicio ni token.
        // Idempotente; queda el evento ai_service_removed en gmk_tkt_event.
        require_once(__DIR__ . '/upgradelib.php');
        $done = local_grupomakro_core_remove_support_ai_service(0);
        mtrace('  gmk_support_ai: ' . json_encode($done));
        update_capabilities('local_grupomakro_core');
        upgrade_plugin_savepoint(true, 20261001127, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001129) {
        // Dashboard administrativo "Mis pendientes" (PLAN_DASHBOARD_ADMINISTRATIVO.md):
        // tabla de niveles de ANS ya avisados, indices para las consultas del
        // dashboard y capacidades nuevas. Todo llega APAGADO: dash_home_enabled,
        // dash_alerts_enabled y dash_digest_enabled = 0. Idempotente.
        $t = new xmldb_table('gmk_dash_alert');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('srckey', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL, null, null);
        $t->add_field('itemref', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
        $t->add_field('slatype', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL, null, null);
        $t->add_field('alertlevel', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('anchor', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('silent', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timesent', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('source_ref_level_uix', XMLDB_INDEX_UNIQUE, ['srckey', 'itemref', 'alertlevel']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }
        // Indices (gmk_class es grande: unos segundos de bloqueo; desplegar fuera de horario).
        $indexes = [
            ['gmk_class', 'closed_enddate_idx', ['closed', 'enddate']],
            ['gmk_class', 'approved_closed_idx', ['approved', 'closed']],
            ['gmk_class', 'periodid_idx', ['periodid']],
            ['gmk_revalidations', 'status_sessionend_idx', ['status', 'sessionend']],
            ['gmk_wellness_psy_appts', 'psy_status_idx', ['psychologist_userid', 'status']],
            ['gmk_class_absence_state', 'level_blocked_idx', ['alert_level', 'blocked_at']],
        ];
        foreach ($indexes as [$tablename, $indexname, $fields]) {
            $table = new xmldb_table($tablename);
            $index = new xmldb_index($indexname, XMLDB_INDEX_NOTUNIQUE, $fields);
            if ($dbman->table_exists($table) && !$dbman->index_exists($table, $index)) {
                $dbman->add_index($table, $index);
            }
        }
        require_once(__DIR__ . '/upgradelib.php');
        update_capabilities('local_grupomakro_core');
        local_grupomakro_core_assign_dashboard_caps();
        upgrade_plugin_savepoint(true, 20261001129, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001130) {
        // Cartas: bandeja con responsable, plazos (ANS) y alertas, carta cargada por
        // el personal (PDF/Word) y vinculo con la mesa de ayuda. Todo aditivo.
        $table = new xmldb_table('gmk_letter_request');
        $fields = [
            new xmldb_field('assignedto', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'extra_data'),
            new xmldb_field('assigned_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'assignedto'),
            new xmldb_field('status_since', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'assigned_at'),
            new xmldb_field('due_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'status_since'),
            new xmldb_field('sla_level', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0', 'due_at'),
            new xmldb_field('sla_notified_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'sla_level'),
            new xmldb_field('reminders', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0', 'sla_notified_at'),
            new xmldb_field('legacy', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'reminders'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        foreach ([new xmldb_index('assignedstatusidx', XMLDB_INDEX_NOTUNIQUE, ['assignedto', 'status']),
                new xmldb_index('userstatusidx', XMLDB_INDEX_NOTUNIQUE, ['userid', 'status'])] as $index) {
            if (!$dbman->index_exists($table, $index)) {
                $dbman->add_index($table, $index);
            }
        }
        $table = new xmldb_table('gmk_letter_type');
        foreach ([new xmldb_field('sla_json', XMLDB_TYPE_TEXT, null, null, null, null, null, 'template_html'),
                new xmldb_field('pickup_note', XMLDB_TYPE_TEXT, null, null, null, null, null, 'sla_json')] as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        $table = new xmldb_table('gmk_letter_document');
        $field = new xmldb_field('source', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'generated', 'verificationurl');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $table = new xmldb_table('gmk_tkt_ticket');
        $field = new xmldb_field('letterrequestid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'rating_dismissed_at');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $index = new xmldb_index('idx_tkt_letter', XMLDB_INDEX_NOTUNIQUE, ['letterrequestid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Capacidad de metricas: a quien ya ve todas las cartas y a gerencia.
        update_capabilities('local_grupomakro_core');
        $syscontext = context_system::instance();
        $roleids = $DB->get_fieldset_select('role_capabilities', 'DISTINCT roleid',
            'capability = :c AND permission = :p AND contextid = :ctx',
            ['c' => 'local/grupomakro_core:viewallletterrequests', 'p' => CAP_ALLOW, 'ctx' => $syscontext->id]);
        foreach (['gmk_gerencia', 'gmk_director_general'] as $shortname) {
            if ($rid = $DB->get_field('role', 'id', ['shortname' => $shortname])) {
                $roleids[] = $rid;
            }
        }
        foreach (array_unique(array_map('intval', $roleids)) as $rid) {
            assign_capability('local/grupomakro_core:letters_viewmetrics', CAP_ALLOW, $rid, $syscontext->id);
        }

        // Atraso: duplicadas anuladas en silencio (reversible, ver letters\setup), y
        // despues la carga inicial (tema, equipo, problema comun, plantillas, plazos).
        $cancelled = \local_grupomakro_core\local\letters\setup::dedupe(true);
        mtrace('  cartas duplicadas anuladas: ' . $cancelled);
        mtrace('  cartas: ' . implode('; ', \local_grupomakro_core\local\letters\setup::seed()));

        upgrade_plugin_savepoint(true, 20261001130, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001131) {
        // Seguimiento de inasistencias (pages/absence_cases.php): casos por bloqueo
        // activo y su historial de gestiones (solo agregar). Capacidades nuevas
        // manage_absence_cases (Bienestar) y supervise_absence_cases (gerencia).
        $t = new xmldb_table('gmk_abs_case');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $t->add_field('classid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $t->add_field('blocked_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'nuevo');
        $t->add_field('next_followup', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('first_contact_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('last_action_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('last_result', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, '');
        $t->add_field('actions', XMLDB_TYPE_INTEGER, '5', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('closed_reason', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, '');
        $t->add_field('closedat', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('closedby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('episode_uix', XMLDB_INDEX_UNIQUE, ['userid', 'classid', 'blocked_at']);
        $t->add_index('status_followup_idx', XMLDB_INDEX_NOTUNIQUE, ['status', 'next_followup']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }
        $t = new xmldb_table('gmk_abs_case_log');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('caseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $t->add_field('channel', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, '');
        $t->add_field('result', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, '');
        $t->add_field('note', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('next_followup', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('newstatus', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, '');
        $t->add_field('closed_reason', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, '');
        $t->add_field('correctsid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('case_time_idx', XMLDB_INDEX_NOTUNIQUE, ['caseid', 'timecreated']);
        $t->add_index('time_idx', XMLDB_INDEX_NOTUNIQUE, ['timecreated']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }
        require_once(__DIR__ . '/upgradelib.php');
        update_capabilities('local_grupomakro_core');
        local_grupomakro_core_assign_absence_case_caps();
        upgrade_plugin_savepoint(true, 20261001131, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001132) {
        // Mesa de ayuda: acceso restringido por mora -> Cobros por WhatsApp
        // (caso TKT-2026-0007). Plantilla editable; los ajustes nuevos
        // (tkt_mora_*) toman su valor por defecto sin escribir nada.
        if ($dbman->table_exists('gmk_tkt_template')
                && !$DB->record_exists('gmk_tkt_template', ['code' => 'financial_block'])
                && get_config('local_grupomakro_core', 'tkt_seeded')) {
            $DB->insert_record('gmk_tkt_template', (object)['code' => 'financial_block',
                'name' => 'Mora: acceso restringido por facturas vencidas',
                'body' => \local_grupomakro_core\local\support\setup::FINANCIAL_BLOCK_BODY,
                'enabled' => 1, 'timemodified' => time()]);
        }
        upgrade_plugin_savepoint(true, 20261001132, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001134) {
        // Perfil del estudiante editado en Moodle -> Odoo: foto inicial de los
        // campos que viajan, para enviar solo lo que cambie desde ahora.
        $t = new xmldb_table('gmk_odoo_profile_sync');
        $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $t->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('snapshot', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $t->add_field('laststatus', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, '');
        $t->add_field('lastsync', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $t->add_index('userid_uix', XMLDB_INDEX_UNIQUE, ['userid']);
        if (!$dbman->table_exists($t)) {
            $dbman->create_table($t);
        }
        $students = $DB->get_fieldset_sql("SELECT d.userid FROM {user_info_data} d
                JOIN {user_info_field} f ON f.id = d.fieldid JOIN {user} u ON u.id = d.userid AND u.deleted = 0
               WHERE f.shortname = 'usertype' AND d.data = 'Estudiante'");
        foreach ($students as $uid) {
            if (!$DB->record_exists('gmk_odoo_profile_sync', ['userid' => $uid])) {
                \local_grupomakro_core\local\odoo_profile_sync::save_snapshot((int)$uid,
                    \local_grupomakro_core\local\odoo_profile_sync::current_values((int)$uid));
            }
        }
        upgrade_plugin_savepoint(true, 20261001134, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001135) {
        // Retiros: flujo de gestion (Bienestar: retencion, seguimiento y
        // escalamientos) y retiro formal (Secretaria Academica y Registros).
        $t = new xmldb_table('gmk_wdr');
        $status = new xmldb_field('status', XMLDB_TYPE_CHAR, '40', null, XMLDB_NOTNULL, null, 'solicitada');
        $idx = new xmldb_index('status_idx', XMLDB_INDEX_NOTUNIQUE, ['status']);
        if ($dbman->index_exists($t, $idx)) {
            $dbman->drop_index($t, $idx);
        }
        $dbman->change_field_precision($t, $status);
        $dbman->add_index($t, $idx);
        $fields = [
            new xmldb_field('channel', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'portal'),
            new xmldb_field('created_by', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0'),
            new xmldb_field('assigned_to', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0'),
            new xmldb_field('next_followup', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0'),
            new xmldb_field('last_activity_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0'),
            new xmldb_field('payment_instructed_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0'),
            new xmldb_field('formal_requested_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0'),
            new xmldb_field('formal_requested_by', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0'),
            new xmldb_field('student_signed_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0'),
            new xmldb_field('student_signed_by', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0'),
            new xmldb_field('closed_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0'),
            new xmldb_field('closed_by', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0'),
            new xmldb_field('moodle_actions', XMLDB_TYPE_TEXT, null, null, null, null, null),
        ];
        foreach ($fields as $f) {
            if (!$dbman->field_exists($t, $f)) {
                $dbman->add_field($t, $f);
            }
        }
        $l = new xmldb_table('gmk_wdr_log');
        $l->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $l->add_field('wdrid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $l->add_field('type', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, 'nota');
        $l->add_field('body', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $l->add_field('area', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, '');
        $l->add_field('assignee', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $l->add_field('due', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $l->add_field('resolved_at', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $l->add_field('resolved_by', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $l->add_field('response', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $l->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $l->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $l->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $l->add_index('wdr_time_idx', XMLDB_INDEX_NOTUNIQUE, ['wdrid', 'timecreated']);
        $l->add_index('assignee_open_idx', XMLDB_INDEX_NOTUNIQUE, ['assignee', 'resolved_at']);
        if (!$dbman->table_exists($l)) {
            $dbman->create_table($l);
        }
        // Las solicitudes en estados intermedios del RET-01 anterior pasan a la
        // etapa de retiro formal (sus recibidos se conservan en el checklist).
        $DB->execute("UPDATE {gmk_wdr} SET status = 'retiro_formal'
                       WHERE status IN ('pendiente_firma_presencial','firmada_digital',
                                        'recibida_direccion_academica','recibida_direccion_administrativa')");
        $DB->execute("UPDATE {gmk_wdr} SET last_activity_at = timemodified WHERE last_activity_at = 0");
        update_capabilities('local_grupomakro_core');
        $syscontext = context_system::instance();
        foreach (['gmk_secretaria_academica', 'gmk_registros_academicos'] as $sn) {
            $roleid = $DB->get_field('role', 'id', ['shortname' => $sn]);
            if ($roleid) {
                assign_capability('local/grupomakro_core:process_wdr_formal', CAP_ALLOW, $roleid, $syscontext->id, true);
            }
        }
        $syscontext->mark_dirty();
        upgrade_plugin_savepoint(true, 20261001135, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001139) {
        // Coordinador de Bienestar: acceso a Gestion de Modulos Independientes.
        // module_management.php y todas sus acciones exigen manage_modules, que
        // solo tenian Director, Secretaria y Registros.
        assign_capabilities_to_internal_roles();
        upgrade_plugin_savepoint(true, 20261001139, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001142) {
        // Prorrogas individuales tambien para cuestionarios: el historial
        // distingue tarea (assignid = mdl_assign.id) de cuestionario (= mdl_quiz.id).
        $table = new xmldb_table('gmk_assignment_extension_log');
        $field = new xmldb_field('modname', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'assign', 'id');
        if ($dbman->table_exists($table) && !$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 20261001142, 'local', 'grupomakro_core');
    }

    if ($oldversion < 20261001143) {
        // Sofia (asesora virtual del CRM) pide al area academica los documentos sellados
        // del credito IFARHU a nombre del estudiante (crm_letters.php). Tipo manual y fisico
        // (sello fresco), sin costo; entra a la bandeja de cartas y al tablero.
        if (!$DB->record_exists('gmk_letter_type', ['code' => 'credito_ifarhu'])) {
            $now = time();
            $DB->insert_record('gmk_letter_type', (object)[
                'code' => 'credito_ifarhu',
                'name' => 'Documentos para crédito IFARHU',
                'warningtext' => 'Paquete con sello fresco y firma de la Dirección Académica para el crédito educativo del IFARHU: '
                    . 'plan de estudio, calendario por cuatrimestre, costo de la carrera, certificación de inicio y '
                    . 'terminación, recibo de matrícula con el detalle de materias y convalidación si aplica. '
                    . 'Se entrega cuando la matrícula y la primera cuota están pagadas.',
                'cost' => 0,
                'active' => 1,
                'deliverymode' => 'fisica',
                'generationmode' => 'manual',
                'autostamp' => 0,
                'autosignature' => 0,
                'odoo_product_id' => 0,
                'template_html' => '',
                'sla_json' => json_encode(['pendiente_gestion' => 2340]),
                'pickup_note' => 'Retirar en Secretaría Académica con la cédula.',
                'usermodified' => 0,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
        }
        // Clave para el CRM; se copia a las credenciales del CRM (moodle.cartas_token).
        if ((string)get_config('local_grupomakro_core', 'crm_letters_token') === '') {
            set_config('crm_letters_token', bin2hex(random_bytes(24)), 'local_grupomakro_core');
        }
        // Direccion Academica: bandeja de cartas y su cola en el tablero.
        $role = $DB->get_record('role', ['shortname' => 'gmk_director_academico']);
        if ($role) {
            assign_capability('local/grupomakro_core:managerequests', CAP_ALLOW, (int)$role->id,
                context_system::instance()->id, true);
        }
        upgrade_plugin_savepoint(true, 20261001143, 'local', 'grupomakro_core');
    }

    // H6 · Académico y Registros v332 (bloque 20261210020–20261210049).
    require_once(__DIR__ . '/upgrade_academico.php');
    local_grupomakro_core_upgrade_academico($oldversion, $dbman);

    if ($oldversion < 20261210050) {
        $dbman = $DB->get_manager();

        $table = new xmldb_table('gmk_portales_chat');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('sala', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $table->add_field('senderid', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $table->add_field('sendertype', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('sendername', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('body', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('deleted', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('sala_id', XMLDB_INDEX_NOTUNIQUE, ['sala', 'id']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('gmk_portales_biblio');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('titulo', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('tipo', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'libro');
        $table->add_field('ref', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('prog', XMLDB_TYPE_CHAR, '100', null, null, null, null);
        $table->add_field('autorid', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, null);
        $table->add_field('autortype', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('autorname', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('deleted', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('deletedby', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('prog_deleted', XMLDB_INDEX_NOTUNIQUE, ['prog', 'deleted']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 20261210050, 'local', 'grupomakro_core');
    }

    // 20261210070 · Aula v332 (hilo H7): tareas, evaluaciones por etapa y módulos de
    // contenido de la v332 sobre mod_assign/mod_quiz. Tablas nuevas gmk_aula_*; no
    // toca tablas existentes. Siembra los 46 módulos de la v332 como borradores.
    if ($oldversion < 20261210070) {
        $xml = $CFG->dirroot . '/local/grupomakro_core/db/install.xml';
        foreach (['gmk_aula_tarea', 'gmk_aula_eval', 'gmk_aula_modulo', 'gmk_aula_modulo_log', 'gmk_aula_pregunta'] as $t) {
            if (!$dbman->table_exists($t)) {
                $dbman->install_one_table_from_xmldb_file($xml, $t);
            }
        }
        \local_grupomakro_core\aula\modulos::sembrar();
        upgrade_plugin_savepoint(true, 20261210070, 'local', 'grupomakro_core');
    }

    // 20261210071 · Aula v332 (H7): WS local_grupomakro_aula_bbb_entrar (sin cambios de tablas).
    if ($oldversion < 20261210071) {
        upgrade_plugin_savepoint(true, 20261210071, 'local', 'grupomakro_core');
    }

    // 20261210140 · Mesa de ayuda v332 (H14): capacidad mesa_actuar_como y 4 WS
    // local_grupomakro_mesa_* (pasarela de la API ISI). Sin tablas nuevas.
    if ($oldversion < 20261210140) {
        upgrade_plugin_savepoint(true, 20261210140, 'local', 'grupomakro_core');
    }

    // 20261210160 (provisional, H0 la reasigna) · Mesa v332 (H14): Finanzas deja
    // WhatsApp y atiende en la mesa (área interna con temas). Idempotente.
    if ($oldversion < 20261210160) {
        \local_grupomakro_core\local\support\setup::finanzas_interna();
        upgrade_plugin_savepoint(true, 20261210160, 'local', 'grupomakro_core');
    }

    // 20261210180 · Aula (H7): nombre de quien aprueba/devuelve un módulo (personal sin usuario de Moodle).
    if ($oldversion < 20261210180) {
        foreach (['gmk_aula_modulo', 'gmk_aula_modulo_log'] as $t) {
            $table = new xmldb_table($t);
            $field = new xmldb_field('pornombre', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, '', 'porid');
            if ($dbman->table_exists($table) && !$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_plugin_savepoint(true, 20261210180, 'local', 'grupomakro_core');
    }

    // A209 · servicio nuevo local_grupomakro_portales_set_password (sin cambios de tablas; el salto de versión
    // hace que Moodle registre la función). Agregarla también al servicio externo de la API ISI.
    // Bloque 20261210051 de db/upgrade-portales.php; la versión del plugin sube a 20261210190. Su savepoint usa 20261210190 (no 051):
    // con 051 detrás del de 20261210180 un upgrade desde producción (20261001143) aborta con cannotdowngrade.
    if ($oldversion < 20261210190) {
        upgrade_plugin_savepoint(true, 20261210190, 'local', 'grupomakro_core');
    }

    // 20261210200 · Aula (H7, A.5 / doc 88 G.3 n.º 15): anular una tarea publicada, con motivo,
    // sin borrar entregas. Campos nuevos en gmk_aula_tarea + WS local_grupomakro_aula_tarea_anular.
    if ($oldversion < 20261210200) {
        $table = new xmldb_table('gmk_aula_tarea');
        $campos = [
            new xmldb_field('anulada', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'timecreated'),
            new xmldb_field('anuladamotivo', XMLDB_TYPE_TEXT, null, null, null, null, null, 'anulada'),
            new xmldb_field('anuladapor', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'anuladamotivo'),
            new xmldb_field('anuladapornombre', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, '', 'anuladapor'),
            new xmldb_field('timeanulada', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'anuladapornombre'),
        ];
        if ($dbman->table_exists($table)) {
            foreach ($campos as $f) {
                if (!$dbman->field_exists($table, $f)) {
                    $dbman->add_field($table, $f);
                }
            }
        }
        upgrade_plugin_savepoint(true, 20261210200, 'local', 'grupomakro_core');
    }

    // 20261210210 · Aula (H7): foros del grupo desde la v332 (4 WS local_grupomakro_aula_foro*). Sin tablas.
    if ($oldversion < 20261210210) {
        upgrade_plugin_savepoint(true, 20261210210, 'local', 'grupomakro_core');
    }

    // 20261210220 � A295: WS local_grupomakro_academico_plan_agregar y plan_quitar. Sin tablas.
    if ($oldversion < 20261210220) {
        upgrade_plugin_savepoint(true, 20261210220, 'local', 'grupomakro_core');
    }

    // 20261210221 � A295 (S318): plan_agregar en lote. Sin tablas.
    if ($oldversion < 20261210221) {
        upgrade_plugin_savepoint(true, 20261210221, 'local', 'grupomakro_core');
    }

    // 20261210222 � A295 (S327a): tarea ad hoc academico_plan_completar. Sin tablas.
    if ($oldversion < 20261210222) {
        upgrade_plugin_savepoint(true, 20261210222, 'local', 'grupomakro_core');
    }

    // 20261210223 � A295 (S335): relaciones en lote. Sin tablas.
    if ($oldversion < 20261210223) {
        upgrade_plugin_savepoint(true, 20261210223, 'local', 'grupomakro_core');
    }

    // 20261210230 - Aula: WS local_grupomakro_aula_modulo_crear (modulos con IA desde Academico) y curso de la materia
    // para los modulos sembrados sin curso (los 46 borradores de la v332). Sin tablas; idempotente.
    if ($oldversion < 20261210230) {
        $r = \local_grupomakro_core\aula\modulos::vincular_sin_curso();
        mtrace('  modulos vinculados a su curso: ' . count($r['vinculados'])
            . ($r['sinCurso'] ? '; sin curso: ' . implode(', ', $r['sinCurso']) : ''));
        upgrade_plugin_savepoint(true, 20261210230, 'local', 'grupomakro_core');
    }

    // 20261210240 - Ficha del alumno en la v332: 6 WS local_grupomakro_academico_modulo_* y permisos del rol de la API ISI
    // para homologar, revertir, cargar y quitar modulos. Sin tablas; idempotente (los WS entran al servicio con
    // despliegue/pruebas/moodle_servicio.php o el paso de produccion equivalente).
    if ($oldversion < 20261210240) {
        $rolapi = $DB->get_field('role', 'id', ['shortname' => 'isi_api']);
        if ($rolapi) {
            $sysctx = context_system::instance();
            foreach (['manage_modules', 'manage_classes', 'manage_homologations', 'manageacademicstatus'] as $cap) {
                assign_capability('local/grupomakro_core:' . $cap, CAP_ALLOW, $rolapi, $sysctx->id, true);
            }
            $sysctx->mark_dirty();
        }
        upgrade_plugin_savepoint(true, 20261210240, 'local', 'grupomakro_core');
    }

    // 20261210250 - Aula: tareas y evaluaciones automaticas por grupo (tabla gmk_aula_plan, tarea programada
    // aula_plan_grupos y 3 WS local_grupomakro_aula_plan_*). No crea nada aqui: lo hace la tarea programada.
    if ($oldversion < 20261210250) {
        if (!$dbman->table_exists('gmk_aula_plan')) {
            $dbman->install_one_table_from_xmldb_file($CFG->dirroot . '/local/grupomakro_core/db/install.xml', 'gmk_aula_plan');
        }
        upgrade_plugin_savepoint(true, 20261210250, 'local', 'grupomakro_core');
    }

    // 20261210310 - Aula: WS local_grupomakro_aula_grabacion_vista (asistencia por ver la clase grabada). Sin tablas.
    if ($oldversion < 20261210310) {
        upgrade_plugin_savepoint(true, 20261210310, 'local', 'grupomakro_core');
    }

    // 20261210330 - Diplomas (Ramiro, 29-dic-2026): WS academico_diploma_emitir y academico_diploma_pdf, numeracion con candado e
    // indice unico en diploma_number. Si ya hubiera numeros repetidos no se crea el indice y se listan: ningun diploma se toca.
    if ($oldversion < 20261210330) {
        $reps = $DB->get_fieldset_sql("SELECT diploma_number FROM {gmk_diploma_generation} GROUP BY diploma_number HAVING COUNT(*) > 1");
        $table = new xmldb_table('gmk_diploma_generation');
        $index = new xmldb_index('diploma_number_uix', XMLDB_INDEX_UNIQUE, ['diploma_number']);
        if ($reps) {
            mtrace('  diplomas con numero repetido, sin indice unico: ' . implode(', ', $reps));
        } else if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        upgrade_plugin_savepoint(true, 20261210330, 'local', 'grupomakro_core');
    }

    return true;
}
