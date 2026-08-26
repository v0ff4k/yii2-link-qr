# Сервис коротких ссылок + QR

Веб-приложение для создания коротких ссылок с генерацией QR-кодов на базе Yii2 Framework.

## Описание

Сервис позволяет:
- Создавать короткие ссылки из длинных URL
- Генерировать QR-коды для быстрого доступа
- Валидировать URL на корректность и доступность
- Логировать переходы по ссылкам с IP-адресами
- Отслеживать статистику переходов

## Технологический стек

- **Backend**: Yii2 Framework (Basic) + PHP8.4
- **База данных**: MySQL 8.0 / MariaDB
- **Frontend**: jQuery, Bootstrap
- **QR-коды**: chillerlan/php-qrcode
- **Веб-сервер**: Apache (в Docker)
- Статический анализ через phpstan
- Птостейший тест на phpunit
- Никакой архитектуры, prod-ready элемент для 1 БД(н-р для k8s-pod)

## Структура проекта

```
project-root/
├── commands/             # Консольные команды
├── config/
│   ├── console.php       # Конфигурация консольного приложения
│   ├── db.php            # Настройки БД
│   └── web.php           # Настройки веб-приложения
├── controllers/
│   ├── SiteController.php      # Главная страница + AJAX обработка
│   └── RedirectController.php  # Обработка коротких ссылок
├── docker/
│   ├── mysql/
│   │   └── init.sql      # SQL инициализация (опционально)
│   └── php/
│       └── php.ini       # Настройки PHP
├── migrations/
│   ├── m231001_000001_create_short_links_table.php
│   └── m231001_000002_create_click_logs_table.php
├── models/
│   ├── ShortLink.php     # ActiveRecord для ссылок
│   ├── ClickLog.php      # ActiveRecord для логов
│   └── UrlForm.php       # Модель формы валидации
├── runtime/              # Директория для временных файлов
├── tests/                # Unit и Functional тесты
├── vendor/               # Зависимости (composer)
├── views/
│   └── site/
│       └── index.php     # Главное представление
├── web/
│   ├── assets/           # Скомпилированные ресурсы
│   ├── .htaccess        # Правила Apache
│   └── index.php        # Entry script
├── .dockerignore
├── composer.json
├── docker-compose.yml    # Docker Compose конфигурация
├── Dockerfile           # Docker образ для PHP
├── yii                  # Консольный скрипт Yii2
└── README.md
```

## Требования

### Для Docker развертывания:
- Docker 20.10+
- Docker Compose 2.0+

### Для локального развертывания:
- PHP 8.4+ (рекомендуется 8.4 или 8.4+)
- MySQL 5.7+ или MariaDB 10.2+
- Composer
- Веб-сервер (Apache/Nginx)
- Расширения PHP: `pdo`, `pdo_mysql`, `intl`, `mbstring`, `openssl`, `gd`

## Развертывание

### Способ 1: Docker (Рекомендуется)

Самый простой способ запуска проекта.

#### Шаг 1: Клонирование проекта

```bash
git clone <repository-url>
cd yii2-link-qr
```

#### Шаг 2: Запуск контейнеров

```bash
docker-compose up -d --build
```

Эта команда создаст и запустит три контейнера:
- **web** - PHP 8.4 + Apache2 (внешний порт 8080)
- **db** - MySQL 8.0 (внутренний порт 3306)
- **phpmyadmin** - phpMyAdmin(latest) (внешний порт 8081)

#### Шаг 3: Выполнение миграций

```bash
docker-compose exec web php yii migrate --interactive=0
```

#### Шаг 4: Доступ к приложению

- **Приложение**: http://localhost:8080
- **phpMyAdmin**: http://localhost:8081

#### Управление контейнерами

Остановка:
```bash
docker-compose down
```

Остановка с удалением данных БД:
```bash
docker-compose down -v
```

Просмотр логов:
```bash
docker-compose logs -f web
docker-compose logs -f db
```

Выполнение команд в контейнере:
```bash
docker-compose exec web bash
docker-compose exec db mysql -u short_user -pstrong_password short_url_db
```

#### Доступ к phpMyAdmin

- URL: http://localhost:8081
- Сервер: `db`
- Пользователь: `short_user`
- Пароль: `strong_password`
- Root пароль: `root_password`

### Способ 2: Локальное развертывание

#### Шаг 1: Установка зависимостей

```bash
composer install
```

#### Шаг 2: Настройка базы данных

1. Создайте базу данных MySQL:
```sql
CREATE DATABASE short_url_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'short_user'@'localhost' IDENTIFIED BY 'strong_password';
GRANT ALL PRIVILEGES ON short_url_db.* TO 'short_user'@'localhost';
FLUSH PRIVILEGES;
```

2. Обновите настройки в `config/db.php`:
```php
return [
    'class' => 'yii\db\Connection',
    'dsn' => 'mysql:host=localhost;dbname=short_url_db',
    'username' => 'short_user',
    'password' => 'strong_password',
    'charset' => 'utf8mb4',
];
```

#### Шаг 3: Настройка веб-сервера

**Apache:**

Убедитесь, что включен mod_rewrite и создайте виртуальный хост:

```apache
<VirtualHost *:80>
    ServerName short-url.local
    DocumentRoot /path/to/project/web
    
    <Directory /path/to/project/web>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

**Nginx:**

```nginx
server {
    listen 80;
    server_name short-url.local;
    root /path/to/project/web;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$args;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }
}
```

#### Шаг 4: Настройка прав доступа

```bash
chmod -R 755 runtime web/assets
chown -R www-data:www-data runtime web/assets
```

#### Шаг 5: Выполнение миграций

```bash
php yii migrate
```

#### Шаг 6: Настройка конфигурации

Обновите `cookieValidationKey` в `config/web.php`:
```php
'request' => [
    'cookieValidationKey' => 'your-secret-key-here',
],
```

## Использование

1. Откройте главную страницу приложения
2. Введите длинный URL в поле ввода (должен начинаться с `http://` или `https://`)
3. Нажмите кнопку "OK"
4. Система проверит валидность и доступность URL
5. При успешной проверке будет создана короткая ссылка и QR-код
6. Короткая ссылка имеет формат: `http://your-domain.com/r/AbCdEf`

## API

### Создание короткой ссылки

**POST** `/site/create`

Параметры:
- `UrlForm[url]` - длинный URL для сокращения

Ответ (успех):
```json
{
    "success": true,
    "short_code": "AbCdEf",
    "short_url": "http://your-domain.com/r/AbCdEf",
    "qr_code": "base64-encoded-image",
    "clicks": 0
}
```

Ответ (ошибка):
```json
{
    "success": false,
    "errors": {
        "url": ["Данный URL не доступен или сервер не отвечает."]
    }
}
```

### Переход по короткой ссылке

**GET** `/r/{code}` или `/redirect/go?code={code}`

Выполняет редирект на оригинальный URL и логирует переход.

## Структура базы данных

### Таблица `short_links`

- `id` - первичный ключ
- `original_url` - оригинальный URL (до 2048 символов)
- `short_code` - уникальный короткий код (до 10 символов)
- `clicks_count` - счетчик переходов
- `is_active` - флаг активности ссылки
- `created_at` - дата создания

### Таблица `click_logs`

- `id` - первичный ключ
- `short_link_id` - внешний ключ на `short_links.id`
- `ip_address` - IP-адрес пользователя (поддержка IPv6)
- `user_agent` - User-Agent браузера
- `created_at` - дата перехода

## Разработка

### Запуск тестов

Перед запуском тестов убедитесь, что создана тестовая база данных:

```sql
CREATE DATABASE short_url_db_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

И выполните миграции для тестовой БД:

```bash
# В Docker
docker-compose exec web php yii migrate --interactive=0

# Локально
php yii migrate --interactive=0
```

Запуск всех тестов:

```bash
# В Docker
docker-compose exec web vendor/bin/codecept run

# Локально
vendor/bin/codecept run
```

Запуск конкретного теста:

```bash
# В Docker
docker-compose exec web vendor/bin/codecept run unit models/ShortLinkTest
docker-compose exec web vendor/bin/codecept run unit controllers/SiteControllerTest

# Локально
vendor/bin/codecept run unit models/ShortLinkTest
vendor/bin/codecept run unit controllers/SiteControllerTest
```

### Структура тестов

- `tests/unit/models/` - юнит-тесты моделей:
  - `ShortLinkTest.php` - тесты модели ShortLink (генерация кодов, валидация, QR-коды, логирование)
  - `UrlFormTest.php` - тесты валидации URL формы
  - `ClickLogTest.php` - тесты модели логов переходов

- `tests/unit/controllers/` - юнит-тесты контроллеров:
  - `SiteControllerTest.php` - тесты создания коротких ссылок
  - `RedirectControllerTest.php` - тесты редиректа по коротким ссылкам

### Генерация кода через Gii

Для доступа к Gii в режиме разработки добавьте в `config/web.php`:

```php
if (YII_ENV_DEV) {
    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => 'yii\gii\Module',
        'allowedIPs' => ['127.0.0.1', '::1', '*'],
    ];
}
```

Доступ: http://localhost:8080/gii

## Безопасность

- Все URL валидируются на корректность формата
- Проверяется доступность ресурса перед созданием ссылки
- CSRF защита включена для форм
- SQL инъекции предотвращаются через ActiveRecord
- XSS защита через экранирование вывода

## Лицензия

BSD-3-Clause

## Поддержка

При возникновении проблем проверьте:
1. Логи приложения: `runtime/logs/app.log`
2. Логи веб-сервера
3. Логи Docker: `docker-compose logs`
4. Настройки базы данных в `config/db.php`
5. Права доступа к директориям `runtime` и `web/assets`
