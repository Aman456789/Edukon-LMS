# Edukon — Learning Management System

Edukon is a lightweight, India-focused Learning Management System (LMS) built entirely with vanilla HTML, CSS, JavaScript, and procedural PHP backed by a MySQL database. It has zero external frameworks or front-end libraries — every pixel and every query is written by hand.

---

## Features

| Feature | Description |
|---|---|
| **User Registration** | Students sign up with a name, email, and password. Passwords are securely hashed using bcrypt via PHP's `password_hash()`. |
| **User Login / Logout** | Session-based authentication. Login creates a PHP session; logout destroys it. |
| **Auth-Aware Navigation** | A lightweight AJAX call to `auth-status.php` tells the frontend whether to show Login/Register buttons or My Courses/Logout links. |
| **Course Listing** | Courses are loaded dynamically via AJAX from `courses.php`. Includes live search and category filter — no page reload needed. |
| **Course Details** | Each course has a dedicated page driven by a `?slug=` URL parameter, showing description, syllabus topics, and a Buy Now button. |
| **Simulated Purchase** | Clicking "Buy Now" calls `purchase-course.php`, which records the purchase in the database (payment is simulated as successful). |
| **My Courses** | A session-protected page showing all courses a logged-in student has purchased. |
| **Contact Form** | A contact page whose form stores messages in the `contact_messages` table. |
| **INR Pricing** | All prices are displayed in Indian Rupees (₹). No dollar signs anywhere. |

---

## Tech Stack

- **Frontend:** HTML5, CSS3 (single `style.css`), Vanilla JavaScript
- **Backend:** Procedural PHP (no OOP, no frameworks)
- **Database:** MySQL via `mysqli` with prepared statements
- **Auth:** PHP Sessions + bcrypt password hashing
- **Security:** Prepared statements throughout — no raw interpolated SQL

---

## Project Structure

```
edukon/
├── .env                    ← Database credentials (never commit this)
├── index.html              ← Homepage
├── about.html              ← About page
├── contact.html            ← Contact form
├── courses.html            ← Course listing (AJAX-powered)
├── course-details.php      ← Single course view
├── login.html              ← Login form
├── register.html           ← Registration form
├── my-courses.php          ← Purchased courses (session-protected)
├── php/
│   ├── config.php          ← DB connection using .env values
│   ├── env.php             ← Simple .env file parser
│   ├── register.php        ← Handles registration form POST
│   ├── login.php           ← Handles login form POST
│   ← logout.php           ← Destroys session, redirects home
│   ├── auth-status.php     ← Returns JSON { "logged_in": true/false }
│   ├── courses.php         ← Returns JSON array of courses (with filters)
│   ├── purchase-course.php ← Simulates purchase, writes to DB
│   └── test-connection.php ← Quick DB connection sanity check
├── assets/
│   ├── css/style.css       ← All styles
│   └── js/
│       ├── lms-auth.js     ← Nav auth toggling + form AJAX
│       └── course-search.js← Course listing search & filter
├── database/
│   └── lms_schema.sql      ← Full DB schema + seed data
├── README.md
└── setup.md
```

---

## Roles

Currently the system supports two roles stored in the `users.role` column:

- `student` — default role; can browse and purchase courses
- `admin` — reserved for future admin dashboard expansion

---

## License

This project is for educational / portfolio use. Feel free to extend it.
