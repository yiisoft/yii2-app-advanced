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

There is no need to change `common/config/bootstrap.php`: the `@frontend` and `@backend` aliases point to the
application directories, not to their webroots. The `@webroot` and `@web` aliases, as well as the request base URL,
are detected from the location of the entry script, so the backend will get `/admin` as its base URL automatically.

### Configure the webserver

If your webserver is Apache, add an `.htaccess` file to `www`:

```apache
Options +FollowSymLinks
IndexIgnore */*

RewriteEngine on

# if a directory or a file exists, use it directly
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d

# otherwise forward it to index.php
RewriteRule . index.php
```

Put a copy of the same file into `www/admin`. The rules of `www/admin/.htaccess` replace the ones of `www/.htaccess`
for all requests under `/admin`, so these requests are forwarded to `www/admin/index.php`. Without this file
backend URLs such as `/admin/site/login` would be handled by the frontend.

If you want to hide the entry script from URLs, enable pretty URLs in both applications:

```php
'urlManager' => [
    'enablePrettyUrl' => true,
    'showScriptName' => false,
],
```

### Keep `init` working

`init` copies environment files into `frontend/web` and `backend/web` and makes `frontend/web/assets` and
`backend/web/assets` writable. If you are going to run it on the server after changing the structure, update it as well:

- move `environments/*/frontend/web/*` to `environments/*/www/` and `environments/*/backend/web/*`
  to `environments/*/www/admin/`, adjusting the paths in the entry scripts as shown above;
- in `environments/index.php` replace `frontend/web/assets` with `www/assets` and `backend/web/assets`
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
