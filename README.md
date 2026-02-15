# PHP Sessions Demo

## Структура проекта

```
php-sessions-v2/
├── vercel.json          # Один entrypoint: api/index.php
├── api/
│   └── index.php        # ← единственная Vercel Function
└── src/
    ├── bootstrap.php    # Сессии, user-store, хелперы безопасности, layout
    └── pages.php        # Все страницы: home, register, login, profile, logout
```

## Почему один entrypoint?

Vercel требует, чтобы паттерн в `functions` совпадал с **реальными файлами**.
При использовании `api/*.php` Vercel пытается сделать serverless function
из каждого .php файла, включая вспомогательные (bootstrap.php и т.д.).

**Решение:** один `api/index.php` + роутинг внутри него. Вся логика в `src/`.

## Деплой на Vercel через GitHub

```bash
git init
git add .
git commit -m "init: PHP sessions app"
git remote add origin https://github.com/<ВАШ_АККАУНТ>/<РЕПО>.git
git push -u origin main
```

Затем: [vercel.com](https://vercel.com) → **Add New Project** → выбрать репо →
Framework Preset: **Other** → **Deploy**.

## Реализованные требования

| Требование | Реализация |
|---|---|
| Регистрация | Уникальность username/email, `password_hash(PASSWORD_BCRYPT)` |
| Аутентификация | `password_verify()`, `session_regenerate_id(true)` |
| Профиль | Просмотр имени и email, смена пароля (старый + новый × 2) |
| Logout | POST-форма с CSRF, полное уничтожение сессии |
| XSS | `strip_tags()` на входе, `htmlspecialchars()` на выходе |
| CSRF | Токены на смене пароля и выходе |
| Логирование | `error_log()` → `/tmp/errors.log` |

## ⚠️ Ограничение Vercel (serverless)

`/tmp/users.json` живёт в рамках одного экземпляра функции.
Для персистентности используйте Vercel KV или внешнюю БД.
