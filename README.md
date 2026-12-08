# Tech Inclusive Internship Hub

Virtual internship platform for [Tech Inclusive](https://techinclusive.com/), Vadodara.

**Learn. Build. Get Certified.**

Students apply for a four-week program, pay through Razorpay (verified on the server), work through modules and assignments, submit a GitHub project, and receive a certificate only after mentor evaluation. Payment alone never issues a certificate.

## Stack

- React, Vite, Bootstrap 5, React Router, Axios
- Laravel 12 REST API, Laravel Sanctum, MySQL
- DomPDF certificates with a QR code that opens `/verify-certificate/{id}`

## Run it locally

MariaDB from XAMPP must be running, with a database named `tech_inclusive`.

```bash
cd backend
composer install
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

```bash
cd frontend
npm install
npm run dev
```

Open http://localhost:5173. The API runs at http://127.0.0.1:8000.

Seeded logins (change these before any real use):

| Role | Email | Password |
| --- | --- | --- |
| Admin | admin@techinclusive.com | ChangeMe@2026 |
| Mentor | mentor@techinclusive.com | ChangeMe@2026 |

Set `SEED_PASSWORD` before seeding if you want a different password.

## Razorpay

Add these to `backend/.env` when you are ready to take payments:

```
RAZORPAY_KEY_ID=
RAZORPAY_KEY_SECRET=
RAZORPAY_WEBHOOK_SECRET=
```

Point the Razorpay webhook at `POST /api/payments/webhook`. Enrolment becomes active only after the server checks the payment signature or the webhook. If the keys are empty and `APP_ENV=local`, the pay screen confirms the order on the server so you can try the rest of the product. That path is refused outside local and testing.

Mail uses the `log` driver until you set SMTP in `.env`. Messages are written to `backend/storage/logs/laravel.log`, including email verification, password reset and the mobile OTP.

## What is intentionally empty

The homepage statistics come from the database. Testimonials stay empty until an admin publishes a quote from a student who finished and agreed to be named. Do not invent them.

## Deploy on Hostinger

The upload package is `hostinger-package`. Rebuild it with:

```powershell
powershell -ExecutionPolicy Bypass -File .\prepare-hostinger.ps1
```

It contains:

- `internship-hub` — the Laravel app, including `vendor` and the built website. Upload this folder inside the server’s `public_html`.
- `public_html` — `index.php`, `.htaccess`, `spa.html`, and `assets`. Copy these files into the server’s `public_html` itself, next to the `internship-hub` folder.

The server should look like this:

```
public_html/index.php
public_html/.htaccess
public_html/spa.html
public_html/assets
public_html/internship-hub
```

Then:

1. hPanel → **Websites → PHP configuration** → PHP **8.2** or **8.3**.
2. hPanel → **Databases → MySQL** → create a database and user. Put those values, and your real `https://` domain, into `public_html/internship-hub/.env`.
3. Open **Advanced → SSH** (or hPanel terminal) and run:

```bash
cd domains/your-domain.com/public_html/internship-hub
php artisan key:generate --force
php artisan migrate --force --seed
php artisan config:cache
cd ..
ln -s internship-hub/storage/app/public storage
```

4. hPanel → **Emails** → create the mailbox you put in `MAIL_USERNAME`, and use its password in `.env`. Hostinger’s SMTP host is `smtp.hostinger.com`, port `465`.
5. Add the live Razorpay key, secret, and webhook secret. The webhook URL is `https://your-domain.com/api/payments/webhook`.

The first admin login after seeding is `admin@techinclusive.com` / `ChangeMe@2026`. Change it after you sign in.

## Checks

```bash
cd backend
php artisan test
```
