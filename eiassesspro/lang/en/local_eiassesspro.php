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

/**
 * English language strings for local_eiassesspro.
 *
 * @package    local_eiassesspro
 * @copyright  2026 Urmila R. Pol
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Emotional Intelligence & Performance Predictor Pro';
$string['eiassesspro:takeassessment'] = 'Submit Emotional Intelligence self-assessment';
$string['eiassesspro:viewpredictions'] = 'View student Emotional Intelligence and performance predictions';

// Privacy strings.
$string['privacy:metadata'] = 'The Emotional Intelligence & Performance Predictor Pro plugin stores student self-assessment domain scores and calculated academic performance predictions per course.';
$string['privacy:metadata:ei'] = 'Stores student self-reported Emotional Intelligence domain scores and overall EI score per course.';
$string['privacy:metadata:pr'] = 'Stores predicted academic performance scores, tiers, and insights per course.';
$string['privacy:metadata:userid'] = 'The ID of the user associated with the assessment or prediction.';
$string['privacy:metadata:courseid'] = 'The ID of the course associated with the assessment or prediction.';
$string['privacy:metadata:selfawareness'] = 'Self-awareness domain score.';
$string['privacy:metadata:selfregulation'] = 'Self-regulation domain score.';
$string['privacy:metadata:motivation'] = 'Intrinsic motivation domain score.';
$string['privacy:metadata:empathy'] = 'Empathy domain score.';
$string['privacy:metadata:socialskills'] = 'Social skills domain score.';
$string['privacy:metadata:overall_ei'] = 'Weighted composite Emotional Intelligence score (0 to 100).';
$string['privacy:metadata:timecreated'] = 'Timestamp when the self-assessment was submitted.';
$string['privacy:metadata:ei_score'] = 'Emotional Intelligence score used in the prediction.';
$string['privacy:metadata:lms_engagement_score'] = 'LMS engagement score calculated from assignments, grades, and forums.';
$string['privacy:metadata:predicted_grade_pct'] = 'Predicted academic performance percentage.';
$string['privacy:metadata:performance_level'] = 'Predicted academic performance tier.';
$string['privacy:metadata:insights'] = 'Generated study readiness insights.';
$string['privacy:metadata:timemodified'] = 'Timestamp when the prediction was last updated.';

// UI & form strings.
$string['activecourse'] = 'Active Course: ';
$string['nocoursesavailable'] = 'No accessible courses found on this Moodle site.';
$string['multisummaryheading'] = 'Cross-Course Student Averages & Overall Remarks (Up to 10 Courses)';
$string['nomultirecords'] = 'No multi-course prediction records available yet for enrolled students in this course.';
$string['cohortheading'] = 'Cohort Emotional Intelligence & Academic Performance Predictions';
$string['nopredictions'] = 'No student assessments or predictions generated yet for this course.';
$string['checkinheading'] = 'Emotional Intelligence & Study Readiness Check-In';
$string['profileupdated'] = 'Your Emotional Intelligence profile has been updated!';
$string['readinesssummary'] = 'Your Academic Readiness Summary';
$string['compositeeiscore'] = 'Composite EI Score:';
$string['lmsengagementscore'] = 'LMS Engagement Score:';
$string['predictedtier'] = 'Predicted Academic Tier:';
$string['allcourseaverage'] = 'All-Course Average ({$a} Courses)';
$string['averagepredictedscore'] = 'Average Predicted Score:';
$string['overallremarklabel'] = 'Overall Remark:';
$string['submitassessment'] = 'Submit EI Check-In & Predict Performance';

// Table headers.
$string['col_student'] = 'Student';
$string['col_coursestracked'] = 'Courses Tracked';
$string['col_avgei'] = 'Avg EI (/100)';
$string['col_avglms'] = 'Avg LMS (/100)';
$string['col_avgpred'] = 'Avg Predicted Score';
$string['col_remark'] = 'Overall Remark';
$string['col_eiscore'] = 'EI Score (/100)';
$string['col_lmsscore'] = 'LMS Engagement (/100)';
$string['col_predgrade'] = 'Predicted Grade';
$string['col_predlevel'] = 'Predicted Performance Level';
$string['col_insights'] = 'Key EI Insights';

// Likert scale options.
$string['likert_1'] = '1 - Strongly Disagree';
$string['likert_2'] = '2 - Disagree';
$string['likert_3'] = '3 - Neutral';
$string['likert_4'] = '4 - Agree';
$string['likert_5'] = '5 - Strongly Agree';

// Survey domains and questions.
$string['domain_sa'] = '1. Self-Awareness';
$string['q_sa1'] = 'I clearly recognize how my stress or mood affects my study focus.';
$string['q_sa2'] = 'I accurately understand my academic strengths and weak topics before exams.';
$string['domain_sr'] = '2. Self-Regulation';
$string['q_sr1'] = 'I stay calm and manage anxiety effectively during difficult tests or deadlines.';
$string['q_sr2'] = 'I resist distractions and stick to my planned study schedule.';
$string['domain_mo'] = '3. Intrinsic Motivation';
$string['q_mo1'] = 'I push myself to master challenging subjects even without external pressure.';
$string['q_mo2'] = 'Setbacks or low quiz scores motivate me to improve rather than give up.';
$string['domain_em'] = '4. Empathy';
$string['q_em1'] = 'I listen carefully to classmates and instructors perspectives during discussions.';
$string['q_em2'] = 'I notice when peers are struggling with coursework and offer support.';
$string['domain_ss'] = '5. Social Skills & Help-Seeking';
$string['q_ss1'] = 'I comfortably reach out to teachers or peers when I do not understand a concept.';
$string['q_ss2'] = 'I collaborate smoothly and resolve conflicts constructively in group assignments.';

// Insights, tiers & remarks.
$string['insight_low_sr'] = 'Low Self-Regulation: High vulnerability to exam anxiety and procrastination; break tasks into smaller milestones.';
$string['insight_low_mo'] = 'Low Intrinsic Motivation: May lose momentum on difficult topics; schedule mentor check-ins and clear study goals.';
$string['insight_low_ss'] = 'Low Social/Help-Seeking Score: Less likely to ask for help early; encourage peer study groups.';
$string['insight_strong_sr_mo'] = 'Strong Self-Regulation & Motivation: High academic resilience and strong completion outlook.';
$string['insight_no_ei'] = 'EI self-assessment not yet submitted; score relies on current LMS activity.';

$string['tier_high'] = 'High Distinction (A)';
$string['tier_proficient'] = 'Proficient / On-Track (B)';
$string['tier_developing'] = 'Developing / Moderate (C)';
$string['tier_atrisk'] = 'At-Risk / Needs Support (D/F)';

$string['nopredictionsyet'] = 'No course predictions available yet.';
$string['remark_strong'] = 'Strong Overall Standing: High predicted performance supported by strong emotional self-regulation and engagement across courses.';
$string['remark_satisfactory'] = 'Satisfactory Overall Standing: On track across courses; targeted study habits can lift borderline subjects further.';
$string['remark_moderate'] = 'Moderate / Variable Standing: Needs closer time management, consistent submissions, and active help-seeking in lower-scoring courses.';
$string['remark_priority'] = 'Priority Support Recommended: Predicted performance is below threshold across tracked courses; schedule academic mentoring and workload review.';
