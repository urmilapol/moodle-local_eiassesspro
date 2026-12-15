# Emotional Intelligence & Performance Predictor Pro (`local_eiassesspro`)

`local_eiassesspro` is a Moodle local plugin for **Moodle 4.0.4+** that combines a 10-item Emotional Intelligence (EI) self-assessment across five domains with live Moodle LMS engagement metrics to estimate academic readiness, highlight early support needs, and generate actionable study recommendations.

## Purpose

Traditional learning analytics rely primarily on past grades and activity counts, overlooking self-regulation, motivation, and help-seeking behaviors. `local_eiassesspro` pairs student EI check-ins with course engagement data so learners can reflect on study habits and educators or advisors can spot students who may benefit from timely guidance.

## Key Features

* **Five-Domain EI Assessment:** 5-point Likert scale check-in across Self-Awareness, Self-Regulation, Intrinsic Motivation, Empathy, and Social Skills & Help-Seeking.
* **Hybrid Performance Prediction:** Blends weighted EI scores (45%) with LMS engagement scores (55% — assignment submissions, course gradebook standing, and forum participation) into four performance tiers:
  * **High Distinction (A):** 80% and above
  * **Proficient / On-Track (B):** 65% to 79.99%
  * **Developing / Moderate (C):** 50% to 64.99%
  * **At-Risk / Needs Support (D/F):** Below 50%
* **Actionable Insights & Multi-Course Summaries:** Generates targeted behavioral feedback and displays cross-course student averages and remarks scoped to authorized courses and enrolled learners.
* **Navigation, Scheduled Task, Backup/Restore & Privacy API:** Adds a course navigation link, runs a daily `evaluate_performance` task, supports course backup and restore, and implements Moodle's Privacy API.

## Common Use Cases

* **Early Academic Support:** Instructors and course managers review cohort predictions and cross-course summaries to offer timely mentoring or study support.
* **Student Self-Reflection:** Students complete periodic check-ins to connect emotional self-regulation and study routines with course readiness.
* **Mentoring & Advising:** Advisors identify patterns such as low self-regulation or low help-seeking early in a term.

## Installation

1. Place the `eiassesspro` folder into `/local/eiassesspro` in your Moodle installation.
2. Visit **Site administration > Notifications** to install the plugin and database tables (`local_eiassesspro_ei` and `local_eiassesspro_pr`), or purge caches.
