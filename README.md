# QR Code Attendance System (PHP)

This project is a lightweight PHP web application that lets instructors create attendance sessions, generate QR codes, and capture student attendance as they scan the codes. It uses SQLite for storage and bundles an open-source PHP QR code library, so it runs without external services.

## Features

- Secure admin login (default `admin` / `admin123`)
- Student management (add/list/delete)
- Session scheduling with automatic QR code generation
- Printable QR code view and direct check-in links
- Student self check-in form (no login required)
- Attendance dashboard with recent activity

## Requirements

- PHP 8.1 or newer (CLI and web server)
- SQLite extension enabled (`pdo_sqlite`)
- Web server that can serve the `public/` directory  
  (Apache/Nginx/PHP built-in server all work)

## Project Structure

```
assets/          CSS/JS assets
data/            SQLite database file (auto-created)
lib/phpqrcode.php  QR code encoder library
public/          Web root (index.php, checkin.php)
src/             PHP helpers (database, auth, utils, flash)
templates/       Header/footer partials
```

## Getting Started

1. **Clone or copy the project sources** into your PHP environment.
2. **Install PHP dependencies** (none via Composer; bundled library is under `lib/`).
3. **Start a development server** from the project root:

   ```bash
   php -S localhost:8000 -t public
   ```

4. **Visit** `http://localhost:8000` and log in with:
   - Username: `admin`
   - Password: `admin123`

5. **Change the default password** by updating the `admins` table in `data/attendance.sqlite` once you log in.

## Usage Flow

1. Log in as an admin.
2. Add students to the system.
3. Create a new session (title, date/time, optional location).
4. Open the session details page to view the QR code.
5. Display or print the QR code; students scan it to open the check-in page.
6. Students enter their Student ID; the system records their attendance.

## Security Notes

- Replace the default admin password immediately (use SQLite CLI or a GUI client).
- Serve the app over HTTPS in production so QR links and logins stay encrypted.
- Consider adding HTTPS enforcement, CSRF protection, and audit trails for larger deployments.

## Troubleshooting

- **QR code not rendering**: ensure the `gd` extension is enabled (required by `phpqrcode`).
- **Database errors**: make sure PHP can write to the `data/` directory; delete `data/attendance.sqlite` to reset.
- **CLI `php` command missing**: install PHP for your OS (e.g., `sudo apt install php php-sqlite3` on Ubuntu).

## Next Steps / Enhancements

- Allow bulk student imports (CSV)
- Optional student photos or program metadata
- Attendance exports (CSV/PDF)
- Progressive Web App (PWA) check-in experience
- Role-based access for multiple instructors
