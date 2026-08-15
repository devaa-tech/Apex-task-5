# JobConnect - Project Requirement Document (Task 5 Capstone)

## 1. Project Overview
**JobConnect** is a comprehensive, production-grade recruitment and job application portal designed to connect job seekers with recruiters and hiring managers. Built with clean **Core PHP 8+**, **MySQL (PDO)**, **Bootstrap 5**, **JavaScript (Fetch API/AJAX)**, and **Chart.js**, the platform delivers real-time job searching, email OTP verification, dynamic application tracking, and an analytical dashboard driven directly by database metrics.

---

## 2. Problem Statement
Traditional job posting websites often suffer from fragmented communication, slow full-page reloads when searching for vacancies, complex framework overhead, and inadequate administrative oversight. JobConnect solves these issues by providing a streamlined, high-performance web portal with zero external framework dependencies, instant AJAX search filtering, secure multi-role authorization, and automated analytics.

---

## 3. Objectives
- **Secure Authentication**: Implement 6-digit OTP verification with expiration, attempt limits, hashed storage, and password reset flows.
- **Real-Time Job Discovery**: Deliver instantaneous job filtering by keyword, location, category, job type, experience, and salary range without page reloads using the JavaScript Fetch API.
- **Seamless Application Management**: Enable job seekers to apply with PDF/DOC resumes and cover letters while enforcing duplicate application prevention.
- **Recruiter Empowerment**: Provide employers with tools to post, edit, toggle, and delete job openings while reviewing candidate applications and changing hiring decisions.
- **Admin Control & Analytics**: Enable platform administrators to manage users, moderate job postings, control categories, and visualize platform growth using dynamic Chart.js charts.

---

## 4. User Roles & Permissions
1. **Job Seeker**:
   - Register, verify email via OTP, and edit profile credentials.
   - Upload and update profile resume (.pdf, .doc, .docx).
   - Search & filter jobs in real-time.
   - Save/bookmark favorite positions.
   - Submit job applications with cover letters.
   - Track application status (Pending, Shortlisted, Accepted, Rejected).
2. **Recruiter / Employer**:
   - Create, edit, toggle status (Active/Closed), and delete job postings.
   - View candidate submissions for posted vacancies.
   - Access applicant profiles and download uploaded resumes.
   - Update application decision status (Shortlist, Accept, Reject).
   - View recruitment metrics.
3. **Admin**:
   - Platform-wide dashboard with 4 dynamic Chart.js graphs.
   - User account administration (Activate/Deactivate, Role promotion, Deletion).
   - Moderate job postings across all employers.
   - Category CRUD management (Add, Edit, Delete categories with FontAwesome icons).
   - System-wide applications audit.

---

## 5. Functional Requirements
- **FR-01 (Auth & OTP)**: System must generate a 6-digit OTP upon registration, store it hashed, enforce a 10-minute expiration, limit failed verification attempts to 3, and support developer preview mode.
- **FR-02 (AJAX Search)**: Job listings must filter dynamically upon keyup/change via Fetch API calls to `ajax/search_jobs.php`.
- **FR-03 (Duplicate Prevention)**: System must prevent a job seeker from applying to the same job post more than once using a database `UNIQUE(job_id, seeker_id)` constraint.
- **FR-04 (File Upload Security)**: Uploaded profile photos and resumes must be validated by MIME type, extension, and file size limits (5MB for resumes, 2MB for images) and saved with randomized unique filenames.
- **FR-05 (Real Data Analytics)**: Chart.js visualizations must consume real aggregated PDO MySQL query data via `ajax/analytics_data.php`.

---

## 6. Non-Functional Requirements
- **Performance**: AJAX search responses under 200ms for seamless UI updates.
- **Security**: Strict prepared statements (PDO), XSS escaping (`htmlspecialchars`), CSRF token validation, and password hashing (`BCRYPT`).
- **Usability**: Fully responsive Bootstrap 5 layout across mobile, tablet, and desktop devices.
- **Maintainability**: Clean, modular Core PHP folder structure without third-party framework overhead.

---

## 7. System Use Cases
- **UC-01**: User Register & OTP Verification
- **UC-02**: Job Search & Real-Time Filter via AJAX
- **UC-03**: Resume Upload & Job Application Submission
- **UC-04**: Recruiter Job Post Creation & Modification
- **UC-05**: Recruiter Applicant Review & Status Decision
- **UC-06**: Admin User Activation & Analytics Review

---

## 8. System Modules
- `config/` - Environment settings, PDO database singleton connection.
- `includes/` - Session auth, CSRF guards, helper utilities, header/footer/navbar/sidebar layouts.
- `auth/` - Registration, login, OTP verification, resend OTP, password recovery.
- `seeker/` - Seeker dashboard, profile & resume editor, application tracker, saved bookmarks.
- `recruiter/` - Recruiter dashboard, post job, edit job, manage jobs, candidate applications portal.
- `admin/` - Analytics dashboard, user accounts management, job moderation, category CRUD.
- `ajax/` - Real-time search endpoint, toggle save job, dynamic Chart.js JSON API.

---

## 9. Technology Stack
- **Frontend**: HTML5, CSS3, JavaScript (ES6 Fetch API), Bootstrap 5.3.2, Font Awesome 6.4.2, Chart.js 4.4.0.
- **Backend**: Core PHP 8+ (PDO API).
- **Database**: MySQL / MariaDB (XAMPP).
- **Web Server**: Apache / XAMPP.

---

## 10. Database Schema Design
The MySQL database `job_portal` includes the following tables:
- `users`: `id`, `full_name`, `email`, `password_hash`, `phone`, `role`, `is_verified`, `is_active`, `created_at`
- `otp_verification`: `id`, `user_id`, `otp_code`, `otp_hash`, `attempts`, `expires_at`, `created_at`
- `password_resets`: `id`, `email`, `token`, `expires_at`, `created_at`
- `profiles`: `id`, `user_id`, `company_name`, `headline`, `bio`, `profile_pic`, `resume_file`, `skills`, `education`, `experience`, `location`
- `categories`: `id`, `name`, `slug`, `icon_class`, `created_at`
- `jobs`: `id`, `recruiter_id`, `category_id`, `title`, `company_name`, `location`, `job_type`, `experience_level`, `salary_min`, `salary_max`, `description`, `responsibilities`, `requirements`, `benefits`, `skills_required`, `deadline`, `status`
- `applications`: `id`, `job_id`, `seeker_id`, `resume_file`, `cover_letter`, `status`, `applied_at`
- `saved_jobs`: `id`, `user_id`, `job_id`, `created_at`

---

## 11. Security Features
- **Prepared Statements**: 100% PDO parameterized queries to eliminate SQL Injection risks.
- **Password Protection**: Industry-standard `password_hash($pass, PASSWORD_BCRYPT)` and `password_verify()`.
- **CSRF Tokens**: Unique cryptographic session tokens verified on all state-altering POST forms.
- **Input Sanitization & Escaping**: All dynamic outputs wrapped in `htmlspecialchars($str, ENT_QUOTES, 'UTF-8')`.
- **Upload Validation**: `finfo_file` MIME inspection prevents malicious file uploads.

---

## 12. Future Enhancements
- Integration with external SMTP providers (SendGrid / PHPMailer) for live production email delivery.
- Real-time chat messaging between recruiters and candidates.
- AI-assisted candidate resume matching score.
