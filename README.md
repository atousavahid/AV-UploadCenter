<div align="center">

<img src="assets/img/og-cover.png" alt="AV-UploadCenter" width="720" />

# AV-UploadCenter

**A self-hosted file upload and sharing center built with PHP, SQLite and Bootstrap 5 (RTL), with no user accounts.**

[**Live Demo**](https://up.2096.ir) · [GitHub](https://github.com/atousavahid)

![PHP](https://img.shields.io/badge/PHP_8-777BB4?style=flat-square&logo=php&logoColor=white)
![SQLite](https://img.shields.io/badge/SQLite-003B57?style=flat-square&logo=sqlite&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap_5-7952B3?style=flat-square&logo=bootstrap&logoColor=white)
![JavaScript](https://img.shields.io/badge/Vanilla_JS-F7DF1E?style=flat-square&logo=javascript&logoColor=black)

</div>

## Features

- Drag and drop, paste and batch uploads (up to 5 files, 100 MB each)
- Optional password protection with bcrypt hashing
- Expiry from 1 to 30 days, extendable by the uploader
- Download limits, including one-time self-destructing links
- Previews for images, video, audio, PDF and plain text
- Share links, group links and QR codes
- Private management link for each upload, with local upload history
- Math CAPTCHA, CSRF protection, per-IP rate limiting and abuse reporting
- Admin panel for files and reports, with storage usage warnings
- Self-hosted fonts, icons and libraries, with no third-party requests
- Persian (RTL) interface with a dark theme

## Requirements

- PHP 8.x (tested on 8.3) with `pdo_sqlite` and `mbstring`
- Apache (the included `.htaccess` files protect `data/`, `includes/` and uploaded files)

## Installation

```bash
git clone https://github.com/atousavahid/AV-UploadCenter.git
cd AV-UploadCenter
cp includes/config.local.example.php includes/config.local.php
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
php -r 'echo password_hash("your-strong-password", PASSWORD_BCRYPT), PHP_EOL;'
```

Put the first output in `APP_SECRET` and the second in `ADMIN_PASSWORD_HASH` inside `includes/config.local.php`. This file is ignored by Git.

For local testing:

```bash
php -S localhost:8000
```

The built-in PHP server ignores `.htaccess`, so never use it in production.

## Deployment

1. Upload the files to your site root and make `data/` and `storage/` writable by PHP.
2. Enable HTTPS.
3. Add a cron job to remove expired files:

```bash
*/15 * * * * php /path/to/AV-UploadCenter/cron/cleanup.php > /dev/null 2>&1
```

4. Replace `up.2096.ir` in `includes/config.php` and `sitemap.xml` with your own domain.

The admin panel is at `/admin/`.

## Project structure

```text
AV-UploadCenter/
├── admin/       # Admin panel
├── api/         # Upload, delete, extend, report and CAPTCHA endpoints
├── assets/      # CSS, JavaScript, fonts, images and vendor libraries
├── cron/        # Expired file cleanup
├── data/        # SQLite database and logs (not committed)
├── includes/    # Configuration and shared code
├── storage/     # Uploaded files (not committed)
└── index.php    # Upload page
```

## Author

**Atousa Vahid** · [@atousavahid](https://github.com/atousavahid)
