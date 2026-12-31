# CineBox landing page

A responsive CineBox website with a PHP/PDO endpoint that records APK download requests and user-provided details in MySQL. No Node modules or Composer packages are required.

## Included
- `index.html` — page content and sections
- `assets/style.css` — responsive futuristic styling
- `assets/download-form.css` — download form and confirmation dialog styling
- `assets/app.js` — mobile navigation and release metadata loader
- `admin.php` — password-protected download statistics page
- `api/download-click.php` — records download-button clicks
- `api/download-request.php` — validates and records download form submissions
- `includes/database.php` — PDO MySQL connection using environment variables
- `database/setup.sql` — MySQL table setup
- `assets/favicon.svg` — site icon
- `latest.json` — current version and APK download URL
- `apk/` — place the downloadable Android APK here

## Add or update an APK
1. Put the release APK in `apk/`.
2. Name it `Cinebox.apk`, or update the `apk` URL in `latest.json` to match the download location.
3. Edit `latest.json` and update `version` and optionally `releaseNote`.
4. Deploy the updated folder.

The website uses the `apk` value from `latest.json` as its post-submission destination. The current value is a MediaFire download page URL.

## App screenshots
The screenshots in `assets/screenshots/` are displayed in the app gallery. When adding or replacing images, update the screenshot list in `assets/app.js` with each filename, title, and description.

## Configure MySQL download tracking on Wasmer
1. Rotate the database password if it has been shared, then use Wasmer's injected `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USERNAME`, and `DB_PASSWORD` environment variables. No database credentials belong in the source files.
2. Run `database/setup.sql` using the database explorer. It creates the click-count and download-request tables; it can be run again safely.
3. Set an `ADMIN_PASSWORD` environment secret in Wasmer. Use a unique password of at least 12 characters.
4. Deploy the site using a PHP runtime with PDO MySQL enabled. The click is recorded when the button is clicked; users then submit their name, email, and country. After the details are successfully saved, users are redirected to the configured APK destination in `latest.json`.
5. Visit `/admin.php` and sign in to view click totals, request totals, and the latest 100 download requests.

The counter records accepted download requests, not completed APK downloads. The form tells users that their details are stored and visible to site administrators, and it requires their agreement before submission. Serve the site over HTTPS so the admin session cookie is protected.

## Hosting
Deploy this folder to your Wasmer application with a PHP runtime and the `pdo_mysql` extension enabled. Configure the document root to this folder so `index.html`, `admin.php`, and `api/download-request.php` are served by the same application. The Wasmer-provided `DB_*` environment variables are read by the PHP endpoint; add `ADMIN_PASSWORD` as a private application environment variable.

Static-only hosts such as a basic Cloudflare Pages upload cannot run the PHP click endpoint or admin page.

## Important before publishing
- Keep the configured APK destination in `latest.json` current.
- Test the download on an Android phone after deployment.
- Confirm that your content sources and distribution rights permit the content and channels offered through the app.
- Publish a privacy policy that explains how long download-request details are kept and how users can request their removal.
