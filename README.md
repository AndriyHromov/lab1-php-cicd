# Система оплати комунальних послуг — Laravel

Навчальний проєкт з курсу «Веб-програмування (PHP)». Предметна галузь —
система оплати комунальних послуг (варіант 15).

## Лабораторні роботи

| ЛР | Тема | Реалізація |
| --- | --- | --- |
| 1 | CI/CD, Git, GitHub Actions | `.github/workflows/php-ci.yml` |
| 2 | Проєктування: Use Cases, діаграма класів | `docs/` |
| 3 | Основи PHP: масиви, функції, винятки | `app/Models/EntityArray.php`, `app/Services/EntityService.php`, `index.php` |
| 4 | ООП: абстракції, трейти, патерни | `app/Models/AbstractEntity.php`, `app/Core/`, `app/Traits/` |
| 5 | Laravel: маршрутизація, контролери, middleware | `routes/web.php`, `app/Http/`, `app/Repositories/` |

## Ендпоінти (лабораторна робота 5)

| Метод | Шлях | Призначення |
| --- | --- | --- |
| GET | `/health` | перевірка стану застосунку |
| GET | `/system-info` | інформація про середовище |
| GET | `/invoices` | перелік рахунків (фільтр `?status=`) |
| POST | `/invoices` | створення рахунку (потрібен заголовок `X-Billing-Client`) |
| GET | `/invoices/{id}` | перегляд рахунку за числовим ID |
| GET | `/reports/invoices` | зведений звіт за рахунками |

Middleware `CheckBillingClient` блокує POST-запити без заголовка
`X-Billing-Client` статусом `403 Forbidden` і додає до відповіді
`X-Security-Policy: Enforced`.

## Локальний запуск

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan serve
```

Застосунок буде доступний за адресою `http://127.0.0.1:8000`.

## Перевірки

```bash
./vendor/bin/pint --test
php artisan test
php artisan route:list
```
