Using advanced project template at shared hosting
=================================================

Deploying an advanced project template to shared hosting is a bit trickier than a basic one because it has two webroots,
which shared hosting webservers don't support. We will need to adjust the directory structure so frontend URL will be
`http://site.test` and backend URL will be `http://site.test/admin`.

### Move entry scripts into single webroot

First of all we need a webroot directory. Create a new directory and name it to match your hosting webroot name,
e.g., `www` or `public_html` or the like. Then create the
following structure where `www` is the hosting webroot directory you just created:

```
www
    admin
backend
common
console
environments
frontend
...
```

`www` will be our frontend directory so move the contents of `frontend/web` into it. Move the contents of `backend/web`
into `www/admin`. In each case you will need to adjust the paths in `index.php` and `index-test.php`.

> Note: Run `init` (see [Installation](start-installation.md)) before moving the files, so that `index.php`
> already exists in `frontend/web` and `backend/web`. Do not upload `index-test.php` to a production server.

The frontend entry script `www/index.php` becomes:

```php
<?php

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'prod');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';
require __DIR__ . '/../common/config/bootstrap.php';
require __DIR__ . '/../frontend/config/bootstrap.php';

$config = yii\helpers\ArrayHelper::merge(
    require __DIR__ . '/../common/config/main.php',
    require __DIR__ . '/../common/config/main-local.php',
    require __DIR__ . '/../frontend/config/main.php',
    require __DIR__ . '/../frontend/config/main-local.php'
);

(new yii\web\Application($config))->run();
```

The backend entry script `www/admin/index.php` is one level deeper:

```php
<?php

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'prod');

require __DIR__ . '/../../vendor/autoload.php';
require __DIR__ . '/../../vendor/yiisoft/yii2/Yii.php';
require __DIR__ . '/../../common/config/bootstrap.php';
require __DIR__ . '/../../backend/config/bootstrap.php';

$config = yii\helpers\ArrayHelper::merge(
    require __DIR__ . '/../../common/config/main.php',
    require __DIR__ . '/../../common/config/main-local.php',
    require __DIR__ . '/../../backend/config/main.php',
    require __DIR__ . '/../../backend/config/main-local.php'
);

(new yii\web\Application($config))->run();
```

Leave `common/config/bootstrap.php` unchanged. Yii uses `@frontend` and `@backend` to locate application
classes such as `backend\controllers\SiteController`. Only the webroots moved, so these aliases must
still point to `frontend` and `backend`.

The `@webroot` and `@web` aliases, as well as the request base URL,
are detected from the location of the entry script, so the backend will get `/admin` as its base URL automatically.

### Configure the webserver

To use pretty URLs on Apache, put the following rules in `www/.htaccess`. They handle both applications,
so you don't need a second `.htaccess` file in `www/admin`.

```apache
RewriteEngine On

# Let Apache serve existing files and directories.
RewriteCond %{REQUEST_FILENAME} -f [OR]
RewriteCond %{REQUEST_FILENAME} -d
RewriteRule ^ - [L]

# Send /admin/site/login to the backend and /site/login to the frontend.
RewriteRule ^admin/ admin/index.php [L]
RewriteRule ^ index.php [L]
```

Apache must use `index.php` as a directory index for `/` and `/admin/`. Ask your host to enable
`mod_rewrite`, allow rewrite directives in `.htaccess` (e.g. `AllowOverride FileInfo`) and enable
`FollowSymLinks` or `SymLinksIfOwnerMatch` if needed. Adding `Options` or `IndexIgnore` to `.htaccess`
can cause an HTTP 500 error on hosts that restrict these directives.

If your host doesn't support rewriting, omit these rules and keep the default URLs, e.g. `/admin/index.php?r=site/login`.
Otherwise, to hide `index.php`, enable the following component under `components` in both
`frontend/config/main.php` and `backend/config/main.php`:

```php
'urlManager' => [
    'enablePrettyUrl' => true,
    'showScriptName' => false,
],
```

### Keep `init` working

`init` copies environment files into `frontend/web` and `backend/web` and makes `frontend/web/assets` and
`backend/web/assets` writable. If you are going to run it on the server after changing the structure, update it as well:

- Move `environments/*/frontend/web/*` to `environments/*/www/` and `environments/*/backend/web/*`
  to `environments/*/www/admin/`. Adjust the paths as shown above in each entry script, including
  `index-test.php` in development. Keep each script’s original `YII_DEBUG` and `YII_ENV` values and config files.
- In `environments/index.php` replace `frontend/web/assets` with `www/assets` and `backend/web/assets`
  with `www/admin/assets` in the `setWritable` lists.

### Adjust sessions and cookies

Originally the backend and frontend are intended to run at different domains. When we’re moving it all to the same domain
the frontend and backend will be sharing the same cookies, creating a clash. In order to fix it, adjust backend application config
`backend/config/main.php` as follows:

```php
'components' => [
    'request' => [
        'csrfParam' => '_csrf-backend',
        'csrfCookie' => [
            'httpOnly' => true,
            'path' => '/admin',
        ],
    ],
    'user' => [
        'identityClass' => \common\models\User::class,
        'enableAutoLogin' => true,
        'identityCookie' => [
            'name' => '_identity-backend',
            'path' => '/admin',
            'httpOnly' => true,
        ],
    ],
    'session' => [
        // this is the name of the session cookie used for login on the backend
        'name' => 'advanced-backend',
        'cookieParams' => [
            'path' => '/admin',
        ],
    ],
],
```

### Alternative setup

If the way to set up template provided above doesn't work for you, try
[configs and docs by Oleg Belostotskiy](https://github.com/mickgeek/yii2-advanced-one-domain-config).
