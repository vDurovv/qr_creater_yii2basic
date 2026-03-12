# Сервис коротких ссылок + QR

## Как развернуть проект (Docker)

### Требования

- [Docker](https://docs.docker.com/get-docker/) и [Docker Compose](https://docs.docker.com/compose/install/)

### Шаг 1. Клонирование

Скопируйте проект в каталог на вашем компьютере.

### Шаг 2. Запуск контейнеров

В корне проекта выполните:

```bash
docker compose up -d
```

Поднимаются два сервиса:
- **php** — приложение (Apache + PHP 7.4), доступно на порту **8080**
- **db** — MySQL 8.0, база `yii2basic`, пользователь `yii` / пароль `yii`

Подключение к БД из приложения уже настроено в `config/db.php` (хост `db`).

### Шаг 3. Миграции

Выполните миграции внутри контейнера:

```bash
docker compose exec php php yii migrate --interactive=0
```

Создаются таблицы `short_link` и `short_link_hit`.

### Шаг 4. Проверка

1. Откройте в браузере: **http://localhost:8080**
2. Введите URL (например, `https://www.yiiframework.com`) и нажмите «ОК».
3. Должны появиться QR-код и короткая ссылка.
4. Переход по короткой ссылке выполняет редирект на исходный URL; в БД пишется IP и счётчик переходов.

### Остановка

```bash
docker compose down
```

Данные MySQL сохраняются в volume `db_data`. Чтобы удалить и их:

```bash
docker compose down -v
```

---

## Развёртывание без Docker

Если PHP и MySQL уже установлены локально:

1. Создайте БД: `CREATE DATABASE yii2basic CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`
2. В `config/db.php` укажите `host=localhost` и свои `username`/`password`.
3. Выполните `composer install` и `php yii migrate --interactive=0`.
4. Запустите веб-сервер с корнем в каталоге `web` (например, `php -S localhost:8080 -t web`).

---

## Структура БД

- **short_link**: `id`, `url`, `short_code`, `created_at`
- **short_link_hit**: `id`, `short_link_id`, `ip`, `created_at` — лог переходов

Миграция: `migrations/m240312_000000_create_short_link_tables.php`.
