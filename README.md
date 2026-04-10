# Work Schedule

Сервис расписания смен на Symfony с REST API, админкой EasyAdmin, Swagger/OpenAPI, PostgreSQL и Docker.

## Требования

- Docker + Docker Compose
- Порт `8080` (web) и `5432` (PostgreSQL) должны быть свободны

## Быстрый старт

1. Поднять контейнеры:

```bash
docker compose up -d --build
```

2. Установить зависимости (в контейнере `app`):

```bash
docker compose exec app composer install
```

3. Применить миграции:

```bash
docker compose exec app php bin/console doctrine:migrations:migrate -n
```

После этого приложение доступно на:

- `http://localhost:8080`
- админка: `http://localhost:8080/admin`
- Swagger UI: `http://localhost:8080/api/doc`
- OpenAPI JSON: `http://localhost:8080/api/doc.json`

## Docker команды

- Поднять проект:

```bash
docker compose up -d
```

- Остановить проект:

```bash
docker compose down
```

- Остановить и удалить volume БД:

```bash
docker compose down -v
```

- Посмотреть логи:

```bash
docker compose logs -f app
docker compose logs -f web
docker compose logs -f db
```

## Миграции

- Создать миграцию:

```bash
docker compose exec app php bin/console doctrine:migrations:diff
```

- Применить миграции:

```bash
docker compose exec app php bin/console doctrine:migrations:migrate -n
```

- Откатить миграцию:

```bash
docker compose exec app php bin/console doctrine:migrations:migrate prev -n
```

## Тесты

Функциональные API-тесты запускаются в docker-контейнере.

1. Создать тестовую БД (один раз):

```bash
docker compose exec db psql -U app -d postgres -c "CREATE DATABASE work_schedule_test;"
```

2. Запустить тесты:

```bash
docker compose exec -e APP_ENV=test -e APP_DEBUG=1 app php vendor/bin/simple-phpunit tests/Functional/Api
```

## Создание пользователя

В проекте сейчас нет отдельной консольной команды `app:user:create`, поэтому пользователя можно создать через admin API.

Пример (из-под авторизованного администратора):

```http
POST /api/admin/users
Content-Type: application/json

{
  "email": "new.user@example.com",
  "password": "ChangeMe123!",
  "fullName": "Новый Пользователь",
  "roles": ["ROLE_USER"],
  "professionId": "<uuid>",
  "departmentId": "<uuid>",
  "birthday": "1990-01-01",
  "isActive": true
}
```

## Initial data (первичные данные)

Первичные данные добавляются миграцией `Version20260409154433`:

- начальные справочники (`profession`, `department`, `shift_type`);
- initial admin user.

Импорт initial data выполняется вместе с миграциями:

```bash
docker compose exec app php bin/console doctrine:migrations:migrate -n
```

## Swagger / OpenAPI

NelmioApiDoc настроен маршрутом:

- UI: `/api/doc`
- JSON: `/api/doc.json`

Если нужно проверить доступность:

```bash
curl -I http://localhost:8080/api/doc
curl -I http://localhost:8080/api/doc.json
```

