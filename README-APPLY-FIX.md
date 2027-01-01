# Railway PHP deployment fix

This patch forces Railway to build the app as PHP + Apache instead of detecting it as a static website.

## Apply it

1. Extract this ZIP.
2. Copy `Dockerfile` and `apache-railway-entrypoint.sh` into the **root** of the project (the same level as the `public` folder).
3. Keep the existing application files and folders.
4. Redeploy the project on Railway.

The website's document root is configured as `public/`, so `public/index.php` is executed by PHP.

Do not put database passwords, API keys, or other secrets in these files or commit them to GitHub. Add them as Railway service variables instead.

This fixes the PHP runtime selection only. It does not configure a database or prove that the app is production-ready.
