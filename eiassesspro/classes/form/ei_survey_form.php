<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_eiassesspro\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

/**
 * 10-item Goleman Emotional Intelligence survey form.
 *
 * @package    local_eiassesspro
 * @copyright  2026 Urmila R. Pol
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ei_survey_form extends \moodleform {

    /**
     * Form definition.
     */
    public function definition() {
        $mform = $this->_form;

        $options = [
            1 => get_string('likert_1', 'local_eiassesspro'),
            2 => get_string('likert_2', 'local_eiassesspro'),
            3 => get_string('likert_3', 'local_eiassesspro'),
            4 => get_string('likert_4', 'local_eiassesspro'),
            5 => get_string('likert_5', 'local_eiassesspro'),
        ];

        $mform->addElement('hidden', 'courseid');
        $mform->setType('courseid', PARAM_INT);

        $mform->addElement('header', 'hdr_sa', get_string('domain_sa', 'local_eiassesspro'));
        $mform->addElement('select', 'sa1', get_string('q_sa1', 'local_eiassesspro'), $options);
        $mform->addElement('select', 'sa2', get_string('q_sa2', 'local_eiassesspro'), $options);

        $mform->addElement('header', 'hdr_sr', get_string('domain_sr', 'local_eiassesspro'));
        $mform->addElement('select', 'sr1', get_string('q_sr1', 'local_eiassesspro'), $options);
        $mform->addElement('select', 'sr2', get_string('q_sr2', 'local_eiassesspro'), $options);

        $mform->addElement('header', 'hdr_mo', get_string('domain_mo', 'local_eiassesspro'));
        $mform->addElement('select', 'mo1', get_string('q_mo1', 'local_eiassesspro'), $options);
        $mform->addElement('select', 'mo2', get_string('q_mo2', 'local_eiassesspro'), $options);

        $mform->addElement('header', 'hdr_em', get_string('domain_em', 'local_eiassesspro'));
        $mform->addElement('select', 'em1', get_string('q_em1', 'local_eiassesspro'), $options);
        $mform->addElement('select', 'em2', get_string('q_em2', 'local_eiassesspro'), $options);

        $mform->addElement('header', 'hdr_ss', get_string('domain_ss', 'local_eiassesspro'));
        $mform->addElement('select', 'ss1', get_string('q_ss1', 'local_eiassesspro'), $options);
        $mform->addElement('select', 'ss2', get_string('q_ss2', 'local_eiassesspro'), $options);

        foreach (['sa1', 'sa2', 'sr1', 'sr2', 'mo1', 'mo2', 'em1', 'em2', 'ss1', 'ss2'] as $field) {
            $mform->setDefault($field, 3);
            $mform->setType($field, PARAM_INT);
        }

        $this->add_action_buttons(false, get_string('submitassessment', 'local_eiassesspro'));
    }
}
