# Инструкция по запуску проекта через Docker

## Требования
- Docker
- Docker Compose

## Быстрый старт

1. Соберите и запустите контейнеры:
```bash
docker-compose up -d --build
```

2. Выполните миграции базы данных:
```bash
docker-compose exec web php yii migrate --interactive=0
```

3. Откройте в браузере:
- Приложение: http://localhost:8080
- phpMyAdmin: http://localhost:8081

## Управление контейнерами

Остановка:
```bash
docker-compose down
```

Остановка с удалением volumes (удалит данные БД):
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

## Доступ к phpMyAdmin

- URL: http://localhost:8081
- Сервер: db
- Пользователь: short_user
- Пароль: strong_password
- Root пароль: root_password

## Структура сервисов

- **web** (порт 8080) - PHP приложение на Apache
- **db** (порт 3306) - MySQL 8.0
- **phpmyadmin** (порт 8081) - phpMyAdmin для управления БД

## Переменные окружения

Все настройки БД находятся в `config/db.php`. Для Docker используется host `db`, для локального запуска измените на `localhost`.
