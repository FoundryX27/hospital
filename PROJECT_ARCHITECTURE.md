# foundryX — Project Architecture

## High-Level Components
1. **Public Commercial Website (`foundryx.php`)** — Marketing site, pricing plans from MySQL (`subscription_plans`), FAQ, and demo enquiry intake (`demo_enquiries`).
2. **Hospital Onboarding & Registration (`hospital-register.php`, `onboarding.php`)** — Tenant self-registration creating isolated `hospitals`, `admintb`, and pending `hospital_subscriptions` rows ready for Razorpay verification.
3. **FoundryX Platform Owner Portal (`owner-login.php`, `owner-dashboard.php`)** — Separate control plane for SaaS KPIs (MRR, ARR, active hospitals, demo enquiries, audit logs). Never exposes patient medical records.
4. **Hospital Operations Platform** — Role-based portals for **Admin** (`admin-panel1.php`), **Doctor** (`doctor-panel.php`, `prescribe.php`), and **Patient** (`admin-panel.php`), plus **Bulk Import & Export Centre** (`import-export.php`), **Automation Centre** (`automation.php`), and **TCPDF Billing** (`receipt.php`, `verify_receipt.php`).

## Multi-Tenant Isolation
- Every core table carries `hospital_id INT NOT NULL DEFAULT 1`.
- Existing Global Hospitals records safely belong to `hospital_id = 1`.
- Tenant context is resolved strictly from authenticated server session (`current_hospital_id()`), never from browser GET/POST parameters.
