# AWC Software — GITEX 2026 landing page

Single-page responsive HTML/CSS/JavaScript site with PHP enquiry endpoint. No npm or CDN needed. All images are local; AI portrait and four capability images are cropped from the supplied AWC event posters; the logo is extracted from the supplied corporate deck. Additional technology SVG artwork is included locally. Technology names are styled text rather than official partner logo files.

## Run locally
Install PHP 7.4+ (PHP 8.x recommended). From the repository root, run `composer install` to install PHPMailer. Keep SMTP settings in `.env` at the repository root, outside the `awc-gitex/` webroot. Configure `SMTP_HOST`, `SMTP_PORT`, `SMTP_USERNAME`, and `SMTP_PASSWORD`. By default, notifications go to `SMTP_USERNAME`; set `LEAD_NOTIFICATION_TO` to override the recipient. `SMTP_FROM` is optional and defaults to `SMTP_USERNAME`.

Then open a terminal in this folder and run:

```sh
php -S localhost:8000 -t .
```
Visit http://localhost:8000. Opening index.html directly previews the site but cannot submit leads.

## Deploy
Set the hosting document root to `awc-gitex/`. Keep the repository-root `.env` and Composer `vendor/` directory outside that webroot, and install dependencies with `composer install`. Upload index.html, submit.php, lead.php and assets/ into the document root. The form posts to `submit.php`; the handler saves each lead to `awc-private-leads/leads.jsonl` outside public access and sends a formatted HTML email when SMTP and `LEAD_NOTIFICATION_TO` are configured. If mail is not configured or sending fails, the lead is still saved and the form reports that email notification could not be sent. Set `AWC_LEAD_DIR` to another writable private directory if needed. Before public launch, configure server-side rate limiting, HTTPS, monitoring, backup/retention policy and approved privacy notice.

### GitHub Pages
The repository's `Deploy to GitHub Pages` workflow publishes the static HTML and assets on pushes to `main` or when run manually. Enable **Settings → Pages → Build and deployment → Source: GitHub Actions** in the repository. The published site is available at https://growthkriya.github.io/AWC-GITEX-2026/. After a successful run, the Pages URL also appears in the workflow run summary and deployment environment. GitHub Pages does not run PHP, so the enquiry form requires a PHP-enabled host and will not submit on the Pages version.

## Content notes
Event dates (7–11 December 2026), UAE, NASSCOM Pavilion and corner POD 9 were supplied in the brief; confirm before publication. Content and contact details follow the supplied AWC corporate deck. Case results are presented as individual engagements, not general guarantees. Confirm current brand approvals and event details before deployment.
