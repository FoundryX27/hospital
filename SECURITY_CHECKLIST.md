# Security & Privacy Checklist — foundryX

- [x] Passwords hashed with PHP `password_hash()` / `password_verify()` (automatic migration from legacy plaintext).
- [x] Prepared SQL statements across auth, CRUD, imports, and PDF lookups.
- [x] CSRF token validation on all state-changing POST forms and AJAX endpoints.
- [x] Output escaping (`e()`) across HTML templates.
- [x] Server-derived `hospital_id` tenant context (never trusted from browser input).
- [x] Platform Owner dashboard strictly excluded from patient medical records.
- [x] Passwords & hashes excluded from all UI tables and CSV/XLSX exports.
- [x] Upload restrictions: `.csv`/`.xlsx` only, 15 MB cap, zip-bomb & macro rejection, temp files outside web root.
- [x] QR verification uses HMAC-SHA256 tokens with zero PII inside QR payloads.
- [ ] External items before live production: HTTPS, MFA for privileged users, live Razorpay webhook secret verification, rate limiting, and independent legal/privacy compliance review.
