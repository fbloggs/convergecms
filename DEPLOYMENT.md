# Development and deployment

| | Development | Production |
|---|---|---|
| Directory | `/var/www/html/cms-dev` | `/var/www/html/cms` |
| URL | https://dev.convergecms.com (HTTP password: `/root/cms-dev-access.txt`) | https://convergecms.com |
| Database | `convergecms_dev` (own user) | `convergecms` |
| `APP_ENV` / debug | `local` / on | `production` / off |
| Queue | `sync` (inline) | Redis + supervisor `cms-worker` |
| Mail | `log` | as configured |

Both sites share one Redis server; dev uses its own `REDIS_PREFIX`,
`CACHE_PREFIX` and `SESSION_COOKIE` so the two never see each other's keys.

## Day-to-day

Work and run tests in **dev only**. Production has no dev packages, so
`php artisan test` does not run there.

```bash
cd /var/www/html/cms-dev
git checkout -b my-change
# ...edit, then:
php artisan test
git commit -am "…"
git checkout main && git merge --ff-only my-change
git deploy          # = git push origin main && git push production main
```

## How a deploy works

`production` is a git remote pointing at the production checkout, which is
configured with `receive.denyCurrentBranch=updateInstead`. On push:

1. **pre-receive hook** (in `/var/www/html/cms/.git/hooks`) refuses anything
   except an update to `main`.
2. Git updates the production working tree. It **refuses the push if
   production has uncommitted changes**, so never edit files in
   `/var/www/html/cms` directly.
3. **post-receive hook** runs [`bin/deploy`](bin/deploy): composer
   (no dev), migrations, `npm ci && npm run build`, caches, queue restart,
   chown to `www-data`. Output streams back to your terminal and is appended
   to `storage/logs/deploy.log` on production.

If a deploy step fails, the code is already updated. Fix forward and push
again, or run `bin/deploy` by hand in `/var/www/html/cms`.

## Refreshing dev data from production

```bash
mysqldump --no-tablespaces --single-transaction -u <prod user> -p convergecms \
  | mysql -u convergecms_dev -p convergecms_dev
rsync -a /var/www/html/cms/storage/app/public/ /var/www/html/cms-dev/storage/app/public/
chown -R www-data:www-data /var/www/html/cms-dev/storage
```
