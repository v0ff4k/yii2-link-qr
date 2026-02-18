# Тестирование

## Настройка тестовой базы данных

Перед запуском тестов необходимо создать тестовую базу данных:

```sql
CREATE DATABASE short_url_db_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

И выполнить миграции:

```bash
# В Docker
docker-compose exec web php yii migrate --interactive=0

# Локально
php yii migrate --interactive=0
```

## Запуск тестов

### Все тесты

```bash
# В Docker
docker-compose exec web vendor/bin/codecept run

# Локально
vendor/bin/codecept run
```

### Конкретный тест

```bash
# Тесты моделей
vendor/bin/codecept run unit models/ShortLinkTest
vendor/bin/codecept run unit models/UrlFormTest
vendor/bin/codecept run unit models/ClickLogTest

# Тесты контроллеров
vendor/bin/codecept run unit controllers/SiteControllerTest
vendor/bin/codecept run unit controllers/RedirectControllerTest
```

## Структура тестов

### Модели

- **ShortLinkTest** - тестирует:
  - Генерацию уникальных коротких кодов
  - Валидацию модели
  - Уникальность коротких кодов
  - Сохранение ссылок
  - Генерацию QR-кодов
  - Логирование переходов
  - Связи с логами

- **UrlFormTest** - тестирует:
  - Обязательность поля URL
  - Валидацию формата URL (http://, https://)
  - Проверку корректности URL

- **ClickLogTest** - тестирует:
  - Валидацию модели логов
  - Обязательные поля
  - Связи с ShortLink
  - Ограничения длины полей

### Контроллеры

- **SiteControllerTest** - тестирует:
  - Отображение главной страницы
  - Создание коротких ссылок через AJAX
  - Валидацию входных данных
  - Возврат существующих ссылок

- **RedirectControllerTest** - тестирует:
  - Редирект по валидным коротким ссылкам
  - Обработку несуществующих ссылок
  - Обработку неактивных ссылок
  - Инкремент счетчика переходов
  - Создание логов переходов
