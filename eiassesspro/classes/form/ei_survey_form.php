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

    public function definition() {
        $mform = $this->_form;

        $options = [
            1 => '1 - Strongly Disagree',
            2 => '2 - Disagree',
            3 => '3 - Neutral',
            4 => '4 - Agree',
            5 => '5 - Strongly Agree',
        ];

        $mform->addElement('hidden', 'courseid');
        $mform->setType('courseid', PARAM_INT);

        $mform->addElement('header', 'hdr_sa', '1. Self-Awareness');
        $mform->addElement('select', 'sa1', 'I clearly recognize how my stress or mood affects my study focus.', $options);
        $mform->addElement('select', 'sa2', 'I accurately understand my academic strengths and weak topics before exams.', $options);

        $mform->addElement('header', 'hdr_sr', '2. Self-Regulation');
        $mform->addElement('select', 'sr1', 'I stay calm and manage anxiety effectively during difficult tests or deadlines.', $options);
        $mform->addElement('select', 'sr2', 'I resist distractions and stick to my planned study schedule.', $options);

        $mform->addElement('header', 'hdr_mo', '3. Intrinsic Motivation');
        $mform->addElement('select', 'mo1', 'I push myself to master challenging subjects even without external pressure.', $options);
        $mform->addElement('select', 'mo2', 'Setbacks or low quiz scores motivate me to improve rather than give up.', $options);

        $mform->addElement('header', 'hdr_em', '4. Empathy');
        $mform->addElement('select', 'em1', 'I listen carefully to classmates and instructors perspectives during discussions.', $options);
        $mform->addElement('select', 'em2', 'I notice when peers are struggling with coursework and offer support.', $options);

        $mform->addElement('header', 'hdr_ss', '5. Social Skills & Help-Seeking');
        $mform->addElement('select', 'ss1', 'I comfortably reach out to teachers or peers when I do not understand a concept.', $options);
        $mform->addElement('select', 'ss2', 'I collaborate smoothly and resolve conflicts constructively in group assignments.', $options);

        foreach (['sa1', 'sa2', 'sr1', 'sr2', 'mo1', 'mo2', 'em1', 'em2', 'ss1', 'ss2'] as $field) {
            $mform->setDefault($field, 3);
            $mform->setType($field, PARAM_INT);
        }

        $this->add_action_buttons(false, 'Submit EI Check-In & Predict Performance');
    }
}