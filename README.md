# Task Tracker

## Краткое описание проекта и использованного стека

**Task Tracker** — веб-приложение для учёта внутренних задач и заявок. Позволяет создавать задачи, просматривать список и детали, фильтровать по статусу, назначать исполнителя, менять статус и удалять задачи.

В задании рекомендован стек **Python + FastAPI + SQLAlchemy + SQLite**. В проекте использован альтернативный стек — **PHP**, так как в репозитории уже была подготовлена Docker-инфраструктура (PHP-FPM, Nginx, MySQL).

| Слой | Технологии |
|------|------------|
| **Backend** | PHP 8.3, Slim 4, PDO, Respect/Validation |
| **База данных** | MySQL 8.0 |
| **Frontend** | HTML, CSS, Vanilla JavaScript, Bootstrap 5 и Bootstrap Icons (CDN) |
| **Инфраструктура** | Docker Compose (nginx, php-fpm, mysql) |

**Почему PHP, а не Python:** не нужно поднимать второе окружение — образы и расширения (`pdo_mysql`) уже настроены в Docker. Slim 4 даёт лёгкий REST API с маршрутизацией и middleware; Respect/Validation выполняет роль Pydantic (валидация входных данных и ответы `422`). MySQL выбрана вместо SQLite для внешних ключей `tasks.assignee_id → users.id` и согласованности с контейнером `db`.

**Структура репозитория:**

```
public/              # Frontend (index.html, assets/) и точка входа API (index.php)
src/                 # Контроллеры, репозитории, валидация, конфигурация БД
database/            # schema.sql, seed.sql, migrate.php
docker/              # Dockerfile для nginx и php-fpm
docker-compose.yml   # Оркестрация сервисов
```

---

## Инструкция по запуску backend и frontend

Backend и frontend работают вместе через один домен: Nginx отдаёт статику из `public/`, а запросы к API проксирует в PHP-FPM (`public/index.php`).

### Запуск через Docker (рекомендуется)

**Требования:** Docker Desktop, Docker Compose.

**1. Запись в hosts** (файл `C:\Windows\System32\drivers\etc\hosts`):

```
127.0.0.1 task-tracker.local
```

**2. Переменные окружения:**

```powershell
cd "f:\Program Files (x86)\Project\TaskTracker"
copy .env.example .env
```

**3. Запуск контейнеров:**

```powershell
docker compose up -d --build
```

Поднимаются три сервиса:
- **app** — backend (PHP-FPM), порт 9000 внутри сети Docker;
- **nginx** — веб-сервер, порт **80** на хосте;
- **db** — MySQL 8.0, порт **3306** на хосте.

**4. Backend** — установка зависимостей PHP:

```powershell
docker compose exec app composer install
```

**5. Frontend** — отдельный сборщик не нужен: файлы уже в `public/`. После старта nginx страница доступна сразу.

**6. Открыть приложение в браузере:**

```
http://task-tracker.local
```

На этой же странице работает UI; API доступен по тем же путям (`/users`, `/tasks`, …).

### Запуск без Docker (локально)

**Backend:**

```powershell
composer install
copy .env.example .env
# Укажите в .env параметры локального MySQL (DB_HOST=127.0.0.1 и т.д.)
php database/migrate.php
php -S localhost:8080 -t public
```

**Frontend:** открыть в браузере `http://localhost:8080` — `index.html` и `assets/` раздаются из каталога `public/` встроенным сервером PHP; API на том же origin.

### Проверка, что backend отвечает

```powershell
curl http://task-tracker.local/users
```

Ожидается JSON со списком пользователей.

---

## Как инициализировать базу данных

Инициализация выполняется скриптом **`database/migrate.php`**.

**В Docker:**

```powershell
docker compose exec app php database/migrate.php
```

**Локально:**

```powershell
php database/migrate.php
```

**Что делает скрипт:**

1. Выполняет `database/schema.sql` — создаёт таблицы `users` и `tasks`.
2. Выполняет `database/seed.sql` — добавляет трёх демо-сотрудников, **если** таблица `users` пуста.

Повторный запуск безопасен: пользователи не дублируются.

**Параметры подключения** (Docker, сервис `db`):

| Переменная | Значение по умолчанию |
|------------|------------------------|
| `DB_HOST` | `db` |
| `DB_PORT` | `3306` |
| `DB_NAME` | `task_tracker` |
| `DB_USER` | `task_tracker` |
| `DB_PASSWORD` | `secret` |

---

## Описание реализованных эндпоинтов

Базовый URL: `http://task-tracker.local` (или `http://localhost:8080` при локальном запуске).

| Метод | Эндпоинт | Описание |
|-------|----------|----------|
| `GET` | `/users` | Список всех сотрудников (`id`, `name`, `email`) |
| `POST` | `/tasks` | Создать задачу. Статус по умолчанию — `new` |
| `GET` | `/tasks` | Список задач. Query-параметр `?status=` — фильтр (`new`, `in_progress`, `done`, `cancelled`) |
| `GET` | `/tasks/{task_id}` | Одна задача по ID |
| `PUT` | `/tasks/{task_id}` | Обновить статус и/или исполнителя (`assignee_id`). Поле `updated_at` обновляется автоматически |
| `DELETE` | `/tasks/{task_id}` | Удалить задачу. Ответ: `204 No Content` |

**Создание задачи** — `POST /tasks`:

```json
{
  "title": "Настроить VPN",
  "description": "Для удалённого отдела",
  "requester": "Иван Козлов",
  "assignee_id": 2
}
```

Обязательные поля: `title`, `requester`. `assignee_id` — опционально.

**Обновление** — `PUT /tasks/1`:

```json
{
  "status": "in_progress",
  "assignee_id": 3
}
```

Достаточно передать хотя бы одно из полей: `status`, `assignee_id` (или `null` для снятия исполнителя).

**Пример ответа задачи** (в списке и в деталях возвращается имя исполнителя в поле `assignee`):

```json
{
  "id": 1,
  "title": "Настроить VPN",
  "description": "Для удалённого отдела",
  "status": "new",
  "requester": "Иван Козлов",
  "assignee_id": 2,
  "assignee": "Борис Петров",
  "created_at": "2026-06-02 12:00:00",
  "updated_at": "2026-06-02 12:00:00"
}
```

**Коды ошибок:**

- `404` — задача или ресурс не найден;
- `422` — ошибка валидации, тело: `{ "error": "...", "details": { ... } }`;
- `500` — внутренняя ошибка сервера.

**Frontend (одна страница):**

- таблица задач, фильтр по статусу (подписи на русском);
- кнопка «+» — модальное окно создания задачи;
- модальное окно деталей — просмотр, смена статуса и исполнителя, удаление;
- взаимодействие с API через `fetch`.

---

## Что сделано, а что нет (и почему)

### Сделано

- Сущности **User** и **Task** со всеми полями из ТЗ;
- Все 6 обязательных REST-эндпоинтов;
- Валидация входных данных (Respect/Validation);
- Обработка ошибок (`404`, `422`, `500`);
- В списке и деталях задачи — поле **`assignee`** (имя исполнителя);
- При `PUT` обновляется **`updated_at`**;
- Одностраничный frontend по ТЗ (Bootstrap 5, Vanilla JS);
- Docker-окружение для локального запуска;
- Инициализация БД скриптом миграции и сидами.

### Не сделано (и почему)

| Функция | Причина |
|---------|---------|
| Аутентификация и авторизация | Не требовались в ТЗ |
| CRUD для пользователей | В ТЗ только `GET /users`; сотрудники задаются сидом |
| Пагинация и сортировка списка | Не требовались; при большом объёме данных — отдельная доработка |
| OpenAPI / Swagger | Не обязателен; API описан в README |
| Автотесты (PHPUnit) | Не входили в объём задания |
| Сборщик frontend (Webpack/Vite) | По ТЗ — Vanilla JS без сборки |

---

## С какими сложностями столкнулись


1. **Совмещение статики и API** — одна точка входа `public/`: Nginx через `try_files` отдаёт `index.html` и статические файлы, а маршруты `/users` и `/tasks` обрабатывает Slim в `index.php`.

2. **Согласование стека с ТЗ** — вместо FastAPI/Pydantic использованы Slim и Respect/Validation при сохранении той же логики (валидация, JSON, коды ошибок).

3. **Ожидание готовности MySQL** — сервис `app` зависит от healthcheck контейнера `db`, иначе миграция при старте может завершиться ошибкой подключения.

---

## Что бы улучшили, если было больше времени

- Версионируемые миграции (Phinx / Doctrine Migrations) вместо одного SQL-файла;
- PHPUnit: тесты API, валидации и репозиториев;
- Документация API в формате OpenAPI (Swagger UI);
- Пагинация, сортировка и поиск по заголовку в `GET /tasks`;
- JWT-аутентификация и роли (автор заявки, исполнитель, администратор);
- Логирование запросов и централизованная обработка исключений;
- CI/CD (GitHub Actions): lint, тесты, сборка образов.

---

## Быстрый старт (чеклист)

```powershell
# 1. hosts: 127.0.0.1 task-tracker.local
# 2.
copy .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php database/migrate.php
# 3. Браузер: http://task-tracker.local
```
