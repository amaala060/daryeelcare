# DaryeelCare Part B - Verification & Submission Notes

- Repository: https://github.com/amaala060/daryeelcare (branch: main, commit: e7ef432)
- Task 1 (Schedules): Validated start_time < end_time, single daily schedule per doctor, and DB constraints.
- Task 2 (Booking & Cancellation): Verified slot_active checks, 30-day window, and uq_doctor_slot conflict blocking (#1062 on duplicate/conflicting insert).
- Task 3 (Doctor Visits & Auth):
  - Fixed auth.php redirect path from /daryeelcare/login.php to /ISRACCARE2/login.php.
  - Verified doctors.user_id mapping (doctor_id=1 -> user_id=2, doctor_id=2 -> user_id=3).
  - Added UNIQUE KEY uq_visit_appointment (appointment_id) on visits.
  - Updated pages/doctor/visits.php with role check, CSRF, escaping, and atomic transaction (INSERT INTO visits + UPDATE appointments SET status='completed', slot_active=NULL).
  - Note on live POST test: Existing appointments table had only 2 rows for 2026-12-26; attempted test INSERT hit uq_doctor_slot (#1062), confirming slot conflict protection.
- Task 4 (Admin Dashboard): Verified status aggregation, role check, and output escaping.
- Task 5 (Lab Uploads): Verified size, MIME type, safe random naming, and uploads/index.php protection.