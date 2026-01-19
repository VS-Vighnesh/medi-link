# Medi-Link (scaffold)

This workspace contains a minimal scaffold for a Medi-Link project with the following structure:

```
medi-link/
│
├── assets/
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   └── main.js
│   └── images/
│
├── backend/
│   ├── db.php
│   ├── auth.php
│   ├── login.php
│   ├── register.php
│   ├── logout.php
│
├── patient/
│   ├── dashboard.php
│   ├── book_appointment.php
│
├── doctor/
│   ├── dashboard.php
│   ├── view_patients.php
│
├── admin/
│   ├── dashboard.php
│
├── index.php
└── README.md
```

Notes:
- Files contain minimal boilerplate to get started. Replace placeholders with production-ready code (input validation, CSRF protection, secure configuration, logging).
- Configure `backend/db.php` with your DB credentials and create a `users` table with fields like `id`, `email`, `password_hash`, `role`.

Next steps you might want me to take:
- Add migration SQL for users and appointments ✅
- Implement booking flow and validation ✅
- Add CSRF tokens and hardened session handling ✅

If you want, I can implement any of these next steps — tell me which one to do first.