Master Your Academics — PHP school platform

Run from this project directory:
php -S 127.0.0.1:8282 -t outputs/master-your-academics outputs/master-your-academics/router.php
Local preview: http://127.0.0.1:8282

PHP 8.1+ with PDO SQLite, mbstring, fileinfo, sessions and cURL. Apache deployment uses the included .htaccess. Private database and uploaded payment proofs live outside the document root in .mya-private by default. Override with MYA_DATA_DIR. Never include private data in a deployment archive.

DFP foundations retained: persisted applications and references, proof uploads, staff authentication and roles, application status management, invoices, Paynow/EcoCash provider workflow, payment records and verification, moderated reviews, news/events publishing, gallery uploads, analytics, audit log, CSV export and SQLite backup. Content and storage are separate from DFP. No DFP users, testimonials, merchant credentials or live records were copied.

SEO: server-rendered pages, per-page titles/descriptions, canonical links, Open Graph/Twitter metadata, organization/website/page/course/breadcrumb schema, sitemap and robots. Local preview is intentionally noindex. Set MYA_ORIGIN to the final HTTPS domain and MYA_PUBLIC=true only for the public production launch. Confirm final organization details before launch.

Staff setup is disabled by default. Set MYA_SETUP_HASH to the SHA-256 hash of a private owner activation key, visit /staff/setup and create the owner account. Set MYA_RATE_SECRET to a long random secret. Configure privately through the host environment; do not put credentials in the public directory.

Paynow uses a private payments.php file in MYA_DATA_DIR returning an array with enabled, id and key. Inspect _app/paynow.php before configuring. Leave disabled until sandbox/provider tests pass. No automatic recurring debits are implemented. Monthly packages currently support cart enquiries; payment activation and recurring subscription lifecycle remain pending.

Consultation requests open a composed WhatsApp message. The visitor sends it, and the school confirms availability. These requests are not stored as calendar appointments. No email or SMS service is configured.

Validation: all PHP files passed syntax checks. HTTP checks passed for home, subject levels, applications, reviews, payments, gallery, updates, staff login, sitemap and robots. Verified server-side cart total, JSON-LD parsing, canonical metadata and unauthorised export rejection. Browser preview inspected at phone width; provider payment testing and a full staff workflow acceptance test remain pending.
