# Edukon — Setup Guide

Follow these steps to get Edukon running locally on XAMPP (Windows/macOS) or MAMP (macOS).

---

## Prerequisites

- [XAMPP](https://www.apachefriends.org/) **or** [MAMP](https://www.mamp.info/) installed
- PHP 8.0 or higher
- MySQL 5.7+ or MariaDB 10.4+
- A modern browser (Chrome, Firefox, Edge)

---

## Step 1 — Place Project Files

### XAMPP (Windows)
Copy the entire `edukon/` folder into:
```
C:\xampp\htdocs\edukon\
```

### XAMPP (macOS / Linux)
```
/Applications/XAMPP/htdocs/edukon/
```

### MAMP (macOS)
```
/Applications/MAMP/htdocs/edukon/
```

Your project will then be accessible at:  
`http://localhost/edukon/`

---

## Step 2 — Start Apache & MySQL

**XAMPP:** Open the XAMPP Control Panel → Click **Start** next to **Apache** and **MySQL**.

**MAMP:** Open MAMP → Click **Start Servers**.

---

## Step 3 — Create the Database

1. Open your browser and navigate to **phpMyAdmin**:
   - XAMPP: `http://localhost/phpmyadmin`
   - MAMP: `http://localhost:8888/phpMyAdmin` (or via MAMP start page)

2. In the left sidebar, click **New** to create a new database.

3. Name it exactly: `edukon_db`

4. Set collation to `utf8mb4_unicode_ci`

5. Click **Create**.

---

## Step 4 — Import the Database Schema

1. Click on `edukon_db` in the left sidebar so it is selected.

2. Click the **Import** tab at the top.

3. Click **Choose File** and navigate to:
   ```
   edukon/database/lms_schema.sql
   ```

4. Leave all other options as default and click **Go** (or **Import**).

5. You should see a success message. The following tables will be created and seeded:
   - `users`
   - `categories`
   - `courses`
   - `course_topics`
   - `purchases`
   - `contact_messages`

---

## Step 5 — Configure the `.env` File

Open `edukon/.env` in a text editor and update the values to match your local setup:

```env
DB_HOST=localhost
DB_NAME=edukon_db
DB_USER=root
DB_PASS=
DB_PORT=3306
```

**XAMPP default:** Username is `root`, password is empty (leave `DB_PASS=` blank).

**MAMP default:** Username is `root`, password is `root`. So set `DB_PASS=root`.

> ⚠️ Never commit the `.env` file to a public Git repository. It contains your database credentials.

---

## Step 6 — Verify the Connection

Open your browser and go to:
```
http://localhost/edukon/php/test-connection.php
```

You should see:
```
✅ Database connection successful! Connected to: edukon_db
```

If you see an error, double-check:
- MySQL is running in XAMPP/MAMP
- The credentials in `.env` are correct
- The database `edukon_db` exists

---

## Step 7 — Open the Site

Navigate to:
```
http://localhost/edukon/
```

You should see the Edukon homepage with featured courses.

---

## Default Seed Data

The SQL schema includes seed data:
- **4 course categories** (Web Development, Data Science, Design, Marketing)
- **6 sample courses** with slugs, descriptions, and INR prices
- **Sample course topics/syllabus** for each course

You can log in by **registering a new account** via the Register page.

---

## Troubleshooting

| Problem | Solution |
|---|---|
| Blank page on `.php` files | Make sure Apache is running and you're accessing via `http://localhost/`, not by opening the file directly. |
| "Access denied for user 'root'" | Check `DB_PASS` in `.env`. MAMP uses `root` as the password. |
| "Table doesn't exist" error | Re-import `lms_schema.sql` into `edukon_db` via phpMyAdmin. |
| CSS/JS not loading | Ensure you're accessing the site through `http://localhost/edukon/`, not a file path. |
| Session not persisting | PHP sessions require a server. Do not open HTML files directly from the file system. |

---

## Folder Permissions (Linux/macOS)

If you encounter permission errors on Linux:
```bash
chmod -R 755 /var/www/html/edukon/
```

---

## You're all set! 🎉

Visit `http://localhost/edukon/register.html` to create your first account and start exploring.
