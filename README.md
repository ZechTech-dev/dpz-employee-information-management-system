# DPZ-EIMS: Employee Information Management System

*Powered by **ServiSIS***

<p align="center">
  <img src="https://skillicons.dev/icons?i=html,css,js,php,mysql,bootstrap,git" alt="Tech stack" />
</p>

---

## The Story

Every morning at DPZ used to start the same way: a paper logbook for time-ins, leave requests passed around as notes, and employee files buried in folders that nobody could find when they were needed.

**DPZ-EIMS** was built to end that. Now an employee logs in with their Employee ID, taps **Time In** when the day starts, files a leave request without leaving their desk, and uploads their documents once, safely stored and ready when needed. Managers, on the other side of the same system, see who is present, who is late, which leaves are waiting for approval, and every employee's records in one place.

One system, two roles, and no more lost paperwork.

---

## What It Does

**For Employees**
- Secure login with Employee ID and password
- Dashboard with today's attendance, late count, pending leaves, and recent documents
- Time in / time out attendance tracking
- Leave requests (Sick, Vacation, Emergency) with status tracking: Pending, Approved, Rejected
- Upload, view, and download personal documents

**For Managers**
- Employee management: add, edit, and remove employees (with profile pictures and status: Active, On Leave, Inactive)
- Attendance monitoring across the team
- Leave approval and rejection
- Document management for all employees

---

## Tech Stack

| Technology | Used For |
|---|---|
| **HTML** | Page structure |
| **CSS** | Custom styling for every page and component |
| **JavaScript (Vanilla)** | Dynamic features, `fetch` requests, pagination |
| **PHP** | Backend logic, sessions, authentication, file uploads |
| **MySQL** | Database (`mysqli` with prepared statements) |
| **Bootstrap + Bootstrap Icons** | Login page layout and interface icons |
| **Git** | Version control |

---

## Project Structure

```
dpz-eims/
├── auth/           # Login page
├── components/     # Reusable header, sidebar, footer, pagination
├── config/         # Database connection and session handling
├── pages/
│   ├── common/     # Dashboard, attendance (both roles)
│   ├── emp/        # Leave request, document upload
│   └── manager/    # Employees, attendance, leave, documents
├── process/        # Backend handlers for each feature
├── assets/         # CSS, JavaScript, and images
└── uploads/        # Uploaded documents and profile pictures
```

---

## Getting Started

1. Install a local PHP server such as **XAMPP** and start **Apache** and **MySQL**.
2. Place the project folder in `htdocs` as `dpz-eims`.
3. Create a MySQL database named `servisis_db` and import the project's tables (`users`, `departments`, `attendance`, `leave_requests`, `documents`, `document_types`).
4. Update your own database credentials in `config/db.php`.
5. Open `http://localhost/dpz-eims/auth/login.php` in your browser.

---

## Security Highlights

- Passwords stored with `password_hash()` and checked with `password_verify()`
- SQL queries use prepared statements
- Session ID regenerated on login
- Role-based pages for Employee and Manager
- File upload validation (type and size)

---

## Author

**Jer Zechariah Madriaga (Zech)**
BSIT, Central Luzon State University
GitHub: [@ZechTech-dev](https://github.com/ZechTech-dev)
