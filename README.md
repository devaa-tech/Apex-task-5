# JobConnect – Job Board & Recruitment Portal (Task 5 Capstone)

[![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-PDO-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com)
[![JavaScript](https://img.shields.io/badge/JavaScript-Fetch_API-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)](https://developer.mozilla.org)
[![Chart.js](https://img.shields.io/badge/Chart.js-Analytics-FF6384?style=for-the-badge&logo=chartdotjs&logoColor=white)](https://chartjs.org)

**JobConnect** is a professional-grade, full-stack recruitment portal designed and developed as the final Capstone Project for **Internship Task 5**. Built using clean, modular **Core PHP 8+**, **MySQL (PDO)**, **Bootstrap 5**, **JavaScript AJAX (Fetch API)**, and **Chart.js**, the system seamlessly bridges job seekers and employers with real-time job discovery, email OTP security, candidate application tracking, and an analytics dashboard driven by live database statistics.

---

## 🌟 Key Features & User Roles

### 1. 🎓 Job Seeker Module
- **Account Registration & OTP Verification**: 6-digit OTP email verification with expiration and attempt limiting.
- **Profile & Resume Builder**: Edit profile headline, bio, skills tags, location, work experience, education, profile picture, and upload PDF/DOC resumes.
- **Real-Time Job Search**: Instant debounced search and filtering by keyword, location, category, job type, experience level, and salary without full page reloads.
- **Job Bookmarking**: Save jobs to personal bookmarks with 1-click toggle.
- **Job Application**: Apply with resume and custom cover letter. Includes automatic duplicate application prevention.
- **Application Tracking**: Monitor real-time decision statuses (Pending, Shortlisted, Accepted, Rejected).

### 2. 🏢 Recruiter / Employer Module
- **Recruiter Dashboard**: Overview metrics (Total Jobs, Active Openings, Applications Received, Pending Reviews).
- **Job Posting Management**: Create, edit, toggle active status (Active/Closed), and delete job postings.
- **Candidate Evaluation Portal**: Review candidate profiles, download resumes, read cover letters, and update decision statuses (Shortlist, Accept, Reject).

### 3. 🛡️ Admin Panel & Analytics Dashboard
- **Real Database Analytics**: 4 Chart.js charts (Applications per day, Jobs by category, Application status breakdown, User distribution by role).
- **User Account Administration**: View all users, activate/deactivate accounts, assign user roles (Seeker, Recruiter, Admin), or delete users.
- **Platform Job Moderation**: Moderate and control job listings across all employers.
- **Category CRUD**: Manage job sectors, category slugs, and FontAwesome icons.

---

## 🛠️ Technology Stack

| Layer | Technology Used |
|---|---|
| **Backend** | Core PHP 8+ (Pure Object-Oriented PDO Database Abstraction) |
| **Database** | MySQL / MariaDB |
| **Frontend** | HTML5, CSS3 (Glassmorphism & Responsive Design), Bootstrap 5.3 |
| **Icons & Charts** | Font Awesome 6.4, Chart.js 4.4 |
| **Communication** | Native JavaScript (Fetch API / Asynchronous AJAX) |
| **Environment** | XAMPP / Apache Web Server |

*No heavy frameworks (Laravel, React, Vue, Node, Tailwind) were used, adhering strictly to Task 5 guidelines.*

---

## 📂 Project Folder Structure

```
jobconnect/
├── config/
│   ├── config.php          # Base URL, database credentials & DEV_MODE flag
│   └── database.php        # PDO database connection wrapper
├── includes/
│   ├── auth.php            # Session management, RBAC checks, CSRF protection
│   ├── functions.php       # Sanitization, upload validator, OTP helpers, badges
│   ├── header.php          # HTML head, Bootstrap 5, FontAwesome CDNs
│   ├── footer.php          # Footer markup, Bootstrap & Chart.js JS CDNs
│   ├── navbar.php          # Dynamic role-based navigation bar
│   └── sidebar.php         # Dashboard sidebar navigation
├── auth/
│   ├── register.php        # User registration with role selection
│   ├── login.php           # User login authentication
│   ├── verify_otp.php      # 6-digit OTP verification with dev preview mode
│   ├── resend_otp.php      # Regenerate OTP & reset attempt limit
│   ├── forgot_password.php # Password recovery request
│   ├── reset_password.php  # Reset password execution
│   └── logout.php          # Destroy session
├── seeker/
│   ├── dashboard.php       # Seeker stats, completion bar & recommendations
│   ├── profile.php         # Edit profile, avatar & resume upload
│   ├── applications.php    # Track submitted job applications
│   └── saved_jobs.php      # Bookmarked jobs manager
├── recruiter/
│   ├── dashboard.php       # Recruiter stats & recent postings
│   ├── add_job.php         # Create new job opening
│   ├── edit_job.php        # Modify job post
│   ├── jobs.php            # Manage posted jobs & status toggles
│   └── applications.php    # Candidate applications & hiring decisions
├── admin/
│   ├── dashboard.php       # System metrics & 4 Chart.js charts
│   ├── users.php           # Activate/deactivate & assign user roles
│   ├── jobs.php            # Moderation of platform job posts
│   ├── categories.php      # Manage job categories & icons
│   └── applications.php    # System-wide application audit
├── ajax/
│   ├── search_jobs.php     # Real-time AJAX search & filter API endpoint
│   ├── toggle_save_job.php # Save/bookmark job AJAX endpoint
│   └── analytics_data.php  # Dynamic JSON data source for Chart.js
├── assets/
│   ├── css/
│   │   └── style.css       # Custom styles & responsive tweaks
│   ├── js/
│   │   ├── main.js         # Toasts, auto-dismiss alerts, bookmarks
│   │   ├── ajax_search.js  # Debounced Fetch API job search UI handler
│   │   └── analytics.js    # Chart.js initialization script
│   └── uploads/
│       ├── profile/        # Profile picture storage
│       └── resumes/        # Resume storage (.pdf, .doc, .docx)
├── index.php               # Hero landing page
├── jobs.php                # Browse jobs page with AJAX search bar & filters
├── job_details.php         # Comprehensive job view & application modal
├── apply.php               # Application submit handler with upload check
├── database.sql            # Complete database schema & seed sample data
├── REQUIREMENTS.md         # Full Task 5 Requirements Specification
└── README.md               # GitHub Documentation
```

---

## 🔑 Default Test Accounts (Pre-configured Seed Data)

| Role | Email | Password | Access Level |
|---|---|---|---|
| **Admin** | `admin@jobconnect.com` | `password123` | Full System & Analytics Control |
| **Recruiter** | `recruiter@techcorp.com` | `password123` | Post Jobs & Review Candidates |
| **Job Seeker** | `seeker@example.com` | `password123` | Search Jobs & Submit Resumes |

---

## 💻 Local XAMPP Setup Instructions

1. **Start XAMPP**: Open XAMPP Control Panel and start **Apache** and **MySQL**.
2. **Copy Workspace Files**: Copy the project folder into your XAMPP `htdocs` directory:
   `C:\xampp\htdocs\jobconnect\` (or adjust `BASE_URL` in `config/config.php`).
3. **Import Database**:
   - Open browser and navigate to `http://localhost/phpmyadmin/`.
   - Create a new database named **`job_portal`**.
   - Select `job_portal`, click **Import**, choose `database.sql` from the project root, and click **Go**.
4. **Launch Application**: Open your browser and visit:
   `http://localhost/jobconnect/` (or `http://localhost/ApexPlanetIntern/Task%205/`).

---

## ⚡ Local Development OTP Verification Mode

Because local XAMPP environments often do not have a configured SMTP mail server, JobConnect includes a built-in **Developer Preview Mode**:
- OTP codes (6-digits) are securely generated and hashed in the database with 10-minute expiry timestamps and a maximum 3-attempt limit.
- When `DEV_MODE` is enabled in `config/config.php`, a prominent yellow alert box appears on `verify_otp.php` showing the active testing code for smooth evaluation without requiring paid email subscriptions.

---

## 🔄 Real-Time AJAX Search & Filter Explanation

The real-time job search uses JavaScript ES6 **Fetch API** coupled with PHP:
1. User types in the keyword search box or changes filter dropdowns on `jobs.php`.
2. `assets/js/ajax_search.js` intercepts input events and debounces execution by 300ms.
3. An asynchronous request is dispatched to `ajax/search_jobs.php?keyword=...&location=...`.
4. `search_jobs.php` executes parameterized PDO MySQL queries and returns JSON containing matching job HTML cards, result counts, and pagination HTML.
5. The DOM updates dynamically without reloading the page!

---

## 📊 Analytics Dashboard & Chart.js Integration

The Admin Analytics Dashboard (`admin/dashboard.php`) visualizes live statistics using Chart.js:
- `ajax/analytics_data.php` executes PDO SQL aggregation queries (`GROUP BY DATE`, `GROUP BY category_id`, `GROUP BY status`, `GROUP BY role`).
- Data is formatted into JSON and consumed by `assets/js/analytics.js`.
- Renders 4 responsive charts:
  1. **Applications per day** (Line Chart)
  2. **Jobs posted by category** (Doughnut Chart)
  3. **Applications by status** (Pie Chart)
  4. **User distribution by role** (Bar Chart)

---

## ✅ Task 5 Requirement Mapping Checklist

- [x] **Core PHP & PDO MySQL Architecture**
- [x] **3 Distinct User Roles (Seeker, Recruiter, Admin)**
- [x] **Email OTP Verification with Dev Mode preview**
- [x] **Resend OTP & Attempt Limit Protection**
- [x] **Forgot Password & Reset Password Flow**
- [x] **Profile & Resume Upload (.pdf, .doc, .docx)**
- [x] **Real-Time AJAX Job Search & Filtering (Fetch API)**
- [x] **Duplicate Application Prevention**
- [x] **Recruiter Job Management & Application Decision Portal**
- [x] **Admin Moderation & User Role Management**
- [x] **Real DB Data Chart.js Analytics Dashboard**
- [x] **Strict Security (CSRF, XSS escaping, BCRYPT hashing, Upload MIME validation)**

---

## 🧪 Testing Checklist

1. **Registration & Auth**: Register new user -> Check OTP banner on verify screen -> Enter OTP -> Redirected to dashboard.
2. **Login & RBAC**: Test logging in as Seeker, Recruiter, Admin -> Verify restricted menu options for each role.
3. **AJAX Filtering**: Go to `jobs.php` -> Type "Senior" -> Confirm job list updates instantaneously without page reload.
4. **Duplicate Prevention**: Log in as seeker -> Apply for a job -> Try applying again -> Verify alert warning.
5. **Resume Upload**: Upload PDF resume -> View PDF link in candidate list -> Verify file saved in `assets/uploads/resumes/`.
6. **Recruiter Portal**: Log in as recruiter -> Create new job -> Change candidate status to "Shortlisted" -> Check seeker dashboard reflects status update.
7. **Admin Analytics**: Log in as admin -> Verify Chart.js renders 4 charts with database data.

---

## 📝 Git Commit Plan Sequence

1. `Initial project setup and directory structure`
2. `Database schema design and seed sample data`
3. `Core configuration, PDO helper, and session authentication`
4. `User registration and 6-digit OTP verification system`
5. `Login, logout, and password recovery modules`
6. `Job Seeker profile builder and resume upload handler`
7. `Real-time AJAX job search and filter API (Fetch API)`
8. `Job details view and application submission with duplicate check`
9. `Recruiter dashboard and job posting management`
10. `Candidate application review portal and status updates`
11. `Admin panel and user account administration`
12. `Chart.js analytics integration driven by real database queries`
13. `Security improvements (CSRF, XSS escaping, file MIME checks)`
14. `UI polish, responsive styling, and custom CSS components`
15. `Final testing, bug fixes, and Task 5 documentation`

---

## 🎥 10-Minute Demo Video Outline

- **0:00 - 1:30**: Introduction & Architecture overview (Tech Stack, Core PHP, PDO, AJAX).
- **1:30 - 3:30**: User Registration & Email OTP Verification (Demonstrating Dev Mode OTP banner & attempt limits).
- **3:30 - 5:30**: Job Seeker Experience & Real-Time AJAX Search (Live keyword search, multi-filtering, resume upload, applying to jobs).
- **5:30 - 7:30**: Recruiter Dashboard (Posting a new job vacancy, evaluating candidate resumes, updating decision status).
- **7:30 - 9:00**: Admin Panel & Chart.js Analytics (Demonstrating 4 dynamic charts, user role assignment, job moderation).
- **9:00 - 10:00**: Code Walkthrough & Security Showcase (Prepared statements, CSRF protection, file upload validation).
