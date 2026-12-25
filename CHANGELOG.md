# Changelog — Medora HMS (FoundryX)

## v2.2 — Multi-Hospital SaaS Platform Foundation
- Added multi-tenant schema (`hospitals`, `subscription_plans`, `hospital_subscriptions`, `platform_owners`, `demo_enquiries`, `automation_rules`, `automation_logs`, `tenant_audit_logs`) and non-destructive `hospital_id` columns.
- Added `medora.php` commercial website, `hospital-register.php`, `onboarding.php`, `owner-login.php`, `owner-dashboard.php`, and `automation.php`.
- Added `.env.example`, `PROJECT_ARCHITECTURE.md`, `DEPLOYMENT_GUIDE.md`, and `SECURITY_CHECKLIST.md`.

## v2.1 — Bulk Import & Export Centre
- Added native PHP `.xlsx`/`.csv` reader & writer (`include/xlsx_helper.php`), import engine (`include/import_engine.php`), 6-step wizard (`import-export.php`), CSRF API (`import-api.php`), templates (`download-template.php`), and Excel exports (`export.php`).

## v2.0 — Healthcare SaaS UI Redesign & Branded TCPDF Billing
- Redesigned landing page, split-screen auth, 4-step registration, collapsible dashboard shell, Chart.js analytics, 4-step booking wizard, prescription editor, and native TCPDF receipts with `₹` DejaVu Sans rendering and HMAC QR verification.
