<?php
namespace local_eiperformancepro\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

class ei_survey_form extends \moodleform {

    public function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'courseid');
        $mform->setType('courseid', PARAM_INT);

        $scale = [
            1 => '1 - Strongly Disagree',
            2 => '2 - Disagree',
            3 => '3 - Neutral',
            4 => '4 - Agree',
            5 => '5 - Strongly Agree',
        ];

        $questions = [
            // Self-Awareness.
            'sa1' => '1. [Self-Awareness] I clearly recognize when stress or frustration is affecting my study focus.',
            'sa2' => '2. [Self-Awareness] I accurately know which course topics I have mastered and where I need help.',
            // Self-Regulation.
            'sr1' => '3. [Self-Regulation] I stay calm and manage anxiety effectively during timed quizzes and exams.',
            'sr2' => '4. [Self-Regulation] I resist distractions and stick to my study schedule even when a topic is difficult.',
            // Motivation.
            'mo1' => '5. [Motivation] I push myself to understand concepts deeply rather than just aiming for minimum passing marks.',
            'mo2' => '6. [Motivation] When I receive a low score on an assignment, I treat it as feedback to improve rather than giving up.',
            // Empathy.
            'em1' => '7. [Empathy] I try to understand classmates’ viewpoints during group discussions and peer reviews.',
            'em2' => '8. [Empathy] I notice when peers in my study group are struggling and offer constructive support.',
            // Social Skills.
            'ss1' => '9. [Social Skills] I feel comfortable asking instructors or peers for clarification when stuck.',
            'ss2' => '10. [Social Skills] I collaborate effectively and communicate clearly in team projects and forums.',
        ];

        foreach ($questions as $key => $label) {
            $mform->addElement('select', $key, $label, $scale);
            $mform->setDefault($key, 3);
            $mform->setType($key, PARAM_INT);
        }

        $this->add_action_buttons(false, get_string('submitassessment', 'local_eiperformancepro'));
    }
}