# Local Testing Report

## Environment

- PHP 8.4.28 CLI
- Local SQLite database
- Local PHP built-in server on port 8080

## Passed

- PHP syntax check for every PHP file
- Database installation and migrations
- English homepage response: HTTP 200
- Italian About Us route response: HTTP 200
- Admin login page response: HTTP 200
- Missing public route response: HTTP 404
- Admin login submitted with the generated local credential: HTTP 302 redirect to `/admin/`
- Public homepage rendered in a browser and the main sections were visible

## Security and hosting checks still required

- Test against MySQL using `app/schema.mysql.sql`
- Configure HTTPS and Hostinger PHP environment variables
- Replace the default local owner password
- Configure SMTP for notification email
- Test upload MIME validation with real browser uploads
- Test backup download and restore against the production database
- Run a full desktop, tablet and mobile browser pass
