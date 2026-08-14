VIRTUAL LEARNING COLLEGE — DYNAMIC BACKEND
==========================================

WHAT THIS PACKAGE DOES
----------------------
This package sits on top of your finalized frontend. It does NOT include unchanged CSS/images/HTML.
It adds PHP/MySQL rendering and an admin dashboard while keeping the existing .html URLs working.

DYNAMIC ADMIN FEATURES
----------------------
- Dashboard with submission/page/media counts
- Page editor for all 9 existing frontend pages (content HTML + SEO + publish/draft)
- Website settings: logo, colours, top bar, contact details, company/charity info, footer, maintenance mode, SEO
- Dynamic header navigation + About mega-menu links
- Dynamic searchable language list
- Partner/accreditation logo manager with upload, sort, hide/show and links
- Image/media uploads
- Referral/contact submissions stored in MySQL
- Submission status, detail view and CSV export
- SMTP settings with TLS/SSL/AUTH LOGIN and test-email function
- New-submission email notification + optional auto-reply
- Encrypted SMTP password (AES-256-GCM using app key)
- Admin users + password hashing
- CSRF protection, upload MIME validation, honeypot and form rate limiting
- Audit log table
- Maintenance mode

REQUIREMENTS
------------
- PHP 8.1 or newer
- MySQL/MariaDB
- PDO MySQL extension enabled
- OpenSSL extension
- Apache/LiteSpeed with .htaccess / mod_rewrite enabled
- HTTPS strongly recommended for production

COPY / REPLACE
--------------
1. Copy every file/folder from this package into the ROOT of your finalized website.
2. Allow it to MERGE with your current folders.
3. Replace only assets/js/main.js when asked.
4. Do NOT delete your existing assets/css/style.css or assets/images folder.
5. The new .htaccess internally routes your existing .html URLs to PHP, so your current links remain unchanged.

FIRST INSTALL
-------------
1. Create an empty MySQL database and database user in cPanel/hosting.
2. Make config/ and storage/ writable temporarily if your hosting requires it.
3. Visit: https://your-domain.com/install/
4. Enter database details and create the first admin account.
5. After installation open: https://your-domain.com/admin/
6. Restore config/ to normal secure permissions (usually 755 directory / 644 file is fine, depending on host).
7. Do NOT delete storage/installed.lock unless you intentionally want to reinstall.

SMTP
----
Admin > Website Settings > SMTP
- Enable SMTP
- Host, port, encryption (tls/ssl/none)
- Username and password
- From email/name
- Verify SSL certificate should remain enabled on production
Save first, then use the SMTP test box.

COMMON SMTP EXAMPLES
--------------------
Typical TLS: port 587, encryption tls
Typical SSL: port 465, encryption ssl
Your email provider must supply the correct host/username/password.

IMPORTANT
---------
- The backend does not invent SMTP credentials; add the real account details in admin.
- The page editor stores trusted admin HTML. Only give admin access to trusted staff.
- Back up your database before major content edits.
- If your hosting is Nginx, .htaccess will not work; add equivalent rewrite rules in the server configuration.
