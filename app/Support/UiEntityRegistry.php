<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Account;
use App\Models\AccountTariff;
use App\Models\Consumer;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Meter;
use App\Models\MeterReading;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Provider;
use App\Models\Tariff;
use App\Models\User;

/**
 * Опис сутностей предметної галузі для універсального Blade-контролера.
 *
 * Кожен запис задає модель, поля форм (тип, правила валідації, довідники
 * для зв'язків 1:M/M:M), колонки таблиці та жадібне завантаження зв'язків.
 * Це дозволяє побудувати CRUD-інтерфейс для всіх сутностей без дублювання
 * однакового коду контролерів і шаблонів.
 */
final class UiEntityRegistry
{
    /** @return array<string, array<string, mixed>> */
    public static function all(): array
    {
        return [
            'providers' => [
                'model' => Provider::class,
                'title' => 'Постачальники',
                'single' => 'постачальника',
                'orderBy' => 'name',
                'fields' => [
                    'name' => ['label' => 'Назва', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                    'edrpou' => ['label' => 'ЄДРПОУ', 'type' => 'text', 'rules' => ['required', 'string', 'max:10'], 'unique' => 'providers,edrpou'],
                    'bank_account' => ['label' => 'Банківський рахунок', 'type' => 'text', 'rules' => ['required', 'string', 'max:34']],
                    'address' => ['label' => 'Адреса', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                ],
                'columns' => [
                    'id' => 'ID',
                    'name' => 'Назва',
                    'edrpou' => 'ЄДРПОУ',
                    'address' => 'Адреса',
                ],
                'relations' => [
                    'tariffs' => 'name',
                    'accounts' => 'number',
                ],
            ],
            'tariffs' => [
                'model' => Tariff::class,
                'title' => 'Тарифи',
                'single' => 'тариф',
                'orderBy' => 'name',
                'fields' => [
                    'provider_id' => [
                        'label' => 'Постачальник (1:M)',
                        'type' => 'select',
                        'rules' => ['required', 'integer', 'exists:providers,id'],
                        'options' => ['model' => Provider::class, 'label' => 'name'],
                    ],
                    'name' => ['label' => 'Назва тарифу', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                    'service_type' => [
                        'label' => 'Тип послуги',
                        'type' => 'select',
                        'rules' => ['required', 'string', 'in:electricity,water,gas,heating,garbage'],
                        'static' => ['electricity' => 'Електроенергія', 'water' => 'Вода', 'gas' => 'Газ', 'heating' => 'Опалення', 'garbage' => 'Сміття'],
                    ],
                    'price_per_unit' => ['label' => 'Ціна за одиницю', 'type' => 'number', 'rules' => ['required', 'numeric', 'min:0'], 'attributes' => ['step' => '0.01']],
                    'unit' => ['label' => 'Одиниця виміру', 'type' => 'text', 'rules' => ['required', 'string', 'max:16']],
                    'effective_from' => ['label' => 'Дата введення', 'type' => 'date', 'rules' => ['required', 'date_format:Y-m-d']],
                    'is_active' => ['label' => 'Активний', 'type' => 'checkbox', 'rules' => ['boolean']],
                ],
                'with' => ['provider:id,name'],
                'columns' => [
                    'id' => 'ID',
                    'name' => 'Тариф',
                    'provider.name' => 'Постачальник',
                    'service_type' => 'Послуга',
                    'price_per_unit' => 'Ціна',
                    'unit' => 'Од.',
                ],
                'relations' => [
                    'accounts' => 'number',
                    'invoiceLines' => 'quantity',
                ],
            ],
            'users' => [
                'model' => User::class,
                'title' => 'Користувачі',
                'single' => 'користувача',
                'orderBy' => 'name',
                'fields' => [
                    'name' => ['label' => 'Ім\'я', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                    'email' => ['label' => 'E-mail', 'type' => 'email', 'rules' => ['required', 'email', 'max:255'], 'unique' => 'users,email'],
                    'password' => ['label' => 'Пароль', 'type' => 'password', 'rules' => ['required', 'string', 'min:8'], 'rulesUpdate' => ['sometimes', 'string', 'min:8']],
                ],
                'columns' => [
                    'id' => 'ID',
                    'name' => 'Ім\'я',
                    'email' => 'E-mail',
                ],
                'relations' => [
                    'consumer' => 'phone',
                    'notifications' => 'subject',
                ],
            ],
            'consumers' => [
                'model' => Consumer::class,
                'title' => 'Споживачі',
                'single' => 'споживача',
                'orderBy' => 'id',
                'fields' => [
                    'user_id' => [
                        'label' => 'Користувач (1:1)',
                        'type' => 'select',
                        'rules' => ['required', 'integer', 'exists:users,id'],
                        'options' => ['model' => User::class, 'label' => 'name'],
                        'unique' => 'consumers,user_id',
                    ],
                    'phone' => ['label' => 'Телефон', 'type' => 'text', 'rules' => ['required', 'string', 'max:20']],
                    'passport' => ['label' => 'Паспорт', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:20'], 'unique' => 'consumers,passport'],
                    'address' => ['label' => 'Адреса', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                    'balance' => ['label' => 'Баланс', 'type' => 'number', 'rules' => ['required', 'numeric'], 'attributes' => ['step' => '0.01']],
                ],
                'with' => ['user:id,name,email'],
                'columns' => [
                    'id' => 'ID',
                    'user.name' => 'Користувач',
                    'phone' => 'Телефон',
                    'address' => 'Адреса',
                    'balance' => 'Баланс',
                ],
                'relations' => ['accounts' => 'number'],
            ],
            'accounts' => [
                'model' => Account::class,
                'title' => 'Особові рахунки',
                'single' => 'особовий рахунок',
                'orderBy' => 'number',
                'fields' => [
                    'number' => ['label' => 'Номер рахунку', 'type' => 'text', 'rules' => ['required', 'string', 'max:32'], 'unique' => 'accounts,number'],
                    'consumer_id' => [
                        'label' => 'Споживач (1:M)',
                        'type' => 'select',
                        'rules' => ['required', 'integer', 'exists:consumers,id'],
                        'options' => ['model' => Consumer::class, 'label' => 'user.name', 'with' => ['user:id,name'], 'orderBy' => 'id'],
                    ],
                    'provider_id' => [
                        'label' => 'Постачальник (1:M)',
                        'type' => 'select',
                        'rules' => ['required', 'integer', 'exists:providers,id'],
                        'options' => ['model' => Provider::class, 'label' => 'name'],
                    ],
                    'address' => ['label' => 'Адреса', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                    'status' => [
                        'label' => 'Стан',
                        'type' => 'select',
                        'rules' => ['required', 'string', 'in:active,suspended,closed'],
                        'static' => ['active' => 'Активний', 'suspended' => 'Призупинено', 'closed' => 'Закрито'],
                    ],
                    'balance' => ['label' => 'Баланс', 'type' => 'number', 'rules' => ['required', 'numeric'], 'attributes' => ['step' => '0.01']],
                    'tariffs' => [
                        'label' => 'Підключені тарифи (M:M)',
                        'type' => 'checkboxes',
                        'rules' => ['nullable', 'array'],
                        'rulesItem' => ['integer', 'exists:tariffs,id'],
                        'options' => ['model' => Tariff::class, 'label' => 'name'],
                        'pivot' => 'tariffs',
                    ],
                ],
                'with' => [
                    'consumer:id,user_id,phone',
                    'consumer.user:id,name',
                    'provider:id,name',
                    'tariffs:id,name',
                    'meters:id,account_id,serial_number',
                ],
                'columns' => [
                    'id' => 'ID',
                    'number' => 'Номер',
                    'consumer.user.name' => 'Споживач',
                    'provider.name' => 'Постачальник',
                    'address' => 'Адреса',
                    'status' => 'Стан',
                    'balance' => 'Баланс',
                ],
                'relations' => [
                    'tariffs' => 'name',
                    'meters' => 'serial_number',
                    'invoices' => 'period',
                ],
            ],
            'meters' => [
                'model' => Meter::class,
                'title' => 'Лічильники',
                'single' => 'лічильник',
                'orderBy' => 'serial_number',
                'fields' => [
                    'account_id' => [
                        'label' => 'Особовий рахунок (1:M)',
                        'type' => 'select',
                        'rules' => ['required', 'integer', 'exists:accounts,id'],
                        'options' => ['model' => Account::class, 'label' => 'number'],
                    ],
                    'serial_number' => ['label' => 'Серійний номер', 'type' => 'text', 'rules' => ['required', 'string', 'max:32'], 'unique' => 'meters,serial_number'],
                    'type' => ['label' => 'Тип', 'type' => 'select', 'rules' => ['required', 'string', 'in:electricity,water,gas'], 'static' => ['electricity' => 'Електрика', 'water' => 'Вода', 'gas' => 'Газ']],
                    'installed_at' => ['label' => 'Дата встановлення', 'type' => 'date', 'rules' => ['required', 'date_format:Y-m-d']],
                    'is_active' => ['label' => 'Активний', 'type' => 'checkbox', 'rules' => ['boolean']],
                ],
                'with' => ['account:id,number'],
                'columns' => [
                    'id' => 'ID',
                    'serial_number' => 'Серійний номер',
                    'account.number' => 'Рахунок',
                    'type' => 'Тип',
                    'installed_at' => 'Встановлено',
                ],
                'relations' => ['readings' => 'period'],
            ],
            'meter-readings' => [
                'model' => MeterReading::class,
                'title' => 'Показники лічильників',
                'single' => 'показник',
                'orderBy' => 'id',
                'fields' => [
                    'meter_id' => [
                        'label' => 'Лічильник (1:M)',
                        'type' => 'select',
                        'rules' => ['required', 'integer', 'exists:meters,id'],
                        'options' => ['model' => Meter::class, 'label' => 'serial_number'],
                    ],
                    'value' => ['label' => 'Значення', 'type' => 'number', 'rules' => ['required', 'numeric', 'min:0'], 'attributes' => ['step' => '0.001']],
                    'reading_date' => ['label' => 'Дата зняття', 'type' => 'date', 'rules' => ['required', 'date_format:Y-m-d']],
                    'period' => ['label' => 'Період (YYYY-MM)', 'type' => 'text', 'rules' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']],
                    'source' => ['label' => 'Джерело', 'type' => 'select', 'rules' => ['required', 'string', 'in:consumer,operator'], 'static' => ['consumer' => 'Споживач', 'operator' => 'Оператор']],
                ],
                'with' => ['meter:id,serial_number'],
                'columns' => [
                    'id' => 'ID',
                    'meter.serial_number' => 'Лічильник',
                    'value' => 'Значення',
                    'reading_date' => 'Дата',
                    'period' => 'Період',
                    'source' => 'Джерело',
                ],
                'relations' => [],
            ],
            'invoices' => [
                'model' => Invoice::class,
                'title' => 'Рахунки',
                'single' => 'рахунок',
                'orderBy' => 'id',
                'fields' => [
                    'account_id' => [
                        'label' => 'Особовий рахунок (1:M)',
                        'type' => 'select',
                        'rules' => ['required', 'integer', 'exists:accounts,id'],
                        'options' => ['model' => Account::class, 'label' => 'number'],
                    ],
                    'period' => ['label' => 'Період (YYYY-MM)', 'type' => 'text', 'rules' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'], 'unique' => 'invoices,period', 'uniqueScope' => 'account_id'],
                    'issued_at' => ['label' => 'Дата виставлення', 'type' => 'date', 'rules' => ['required', 'date_format:Y-m-d']],
                    'due_date' => ['label' => 'Термін оплати', 'type' => 'date', 'rules' => ['required', 'date_format:Y-m-d', 'after_or_equal:issued_at']],
                    'total' => ['label' => 'Сума', 'type' => 'number', 'rules' => ['required', 'numeric', 'min:0'], 'attributes' => ['step' => '0.01']],
                    'status' => ['label' => 'Стан', 'type' => 'select', 'rules' => ['required', 'string', 'in:pending,paid,overdue'], 'static' => ['pending' => 'Очікує оплати', 'paid' => 'Сплачено', 'overdue' => 'Прострочено']],
                ],
                'with' => [
                    'account:id,number,consumer_id',
                    'account.consumer:id,user_id',
                    'account.consumer.user:id,name',
                    'lines:id,invoice_id,tariff_id,quantity,amount',
                    'lines.tariff:id,name',
                    'payments:id,invoice_id,amount,status',
                ],
                'columns' => [
                    'id' => 'ID',
                    'account.number' => 'Рахунок',
                    'account.consumer.user.name' => 'Споживач',
                    'period' => 'Період',
                    'issued_at' => 'Виставлено',
                    'due_date' => 'Термін',
                    'total' => 'Сума',
                    'status' => 'Стан',
                ],
                'relations' => [
                    'lines' => 'tariff.name',
                    'payments' => 'amount',
                ],
            ],
            'invoice-lines' => [
                'model' => InvoiceLine::class,
                'title' => 'Позиції рахунків',
                'single' => 'позицію',
                'orderBy' => 'id',
                'fields' => [
                    'invoice_id' => [
                        'label' => 'Рахунок (1:M)',
                        'type' => 'select',
                        'rules' => ['required', 'integer', 'exists:invoices,id'],
                        'options' => ['model' => Invoice::class, 'label' => 'period'],
                    ],
                    'tariff_id' => [
                        'label' => 'Тариф (1:M)',
                        'type' => 'select',
                        'rules' => ['required', 'integer', 'exists:tariffs,id'],
                        'options' => ['model' => Tariff::class, 'label' => 'name'],
                    ],
                    'quantity' => ['label' => 'Кількість', 'type' => 'number', 'rules' => ['required', 'numeric', 'min:0'], 'attributes' => ['step' => '0.001']],
                    'unit_price' => ['label' => 'Ціна за одиницю', 'type' => 'number', 'rules' => ['required', 'numeric', 'min:0'], 'attributes' => ['step' => '0.01']],
                    'amount' => ['label' => 'Сума позиції', 'type' => 'number', 'rules' => ['required', 'numeric', 'min:0'], 'attributes' => ['step' => '0.01']],
                ],
                'with' => ['invoice:id,account_id,period', 'tariff:id,name'],
                'columns' => [
                    'id' => 'ID',
                    'invoice.period' => 'Рахунок',
                    'tariff.name' => 'Тариф',
                    'quantity' => 'Кількість',
                    'unit_price' => 'Ціна',
                    'amount' => 'Сума',
                ],
                'relations' => [],
            ],
            'payments' => [
                'model' => Payment::class,
                'title' => 'Платежі',
                'single' => 'платіж',
                'orderBy' => 'id',
                'fields' => [
                    'invoice_id' => [
                        'label' => 'Рахунок (1:M)',
                        'type' => 'select',
                        'rules' => ['required', 'integer', 'exists:invoices,id'],
                        'options' => ['model' => Invoice::class, 'label' => 'period'],
                    ],
                    'amount' => ['label' => 'Сума', 'type' => 'number', 'rules' => ['required', 'numeric', 'min:0'], 'attributes' => ['step' => '0.01']],
                    'paid_at' => ['label' => 'Дата оплати', 'type' => 'datetime-local', 'rules' => ['required', 'date']],
                    'method' => ['label' => 'Спосіб оплати', 'type' => 'select', 'rules' => ['required', 'string', 'in:card,cash,bank_transfer'], 'static' => ['card' => 'Картка', 'cash' => 'Готівка', 'bank_transfer' => 'Банківський переказ']],
                    'transaction_id' => ['label' => 'ID транзакції', 'type' => 'text', 'rules' => ['required', 'string', 'max:36'], 'unique' => 'payments,transaction_id'],
                    'status' => ['label' => 'Стан', 'type' => 'select', 'rules' => ['required', 'string', 'in:success,pending,failed'], 'static' => ['success' => 'Успішно', 'pending' => 'Обробляється', 'failed' => 'Помилка']],
                ],
                'with' => ['invoice:id,period'],
                'columns' => [
                    'id' => 'ID',
                    'invoice.period' => 'Рахунок',
                    'amount' => 'Сума',
                    'paid_at' => 'Дата оплати',
                    'method' => 'Спосіб',
                    'status' => 'Стан',
                ],
                'relations' => [],
            ],
            'notifications' => [
                'model' => Notification::class,
                'title' => 'Сповіщення',
                'single' => 'сповіщення',
                'orderBy' => 'id',
                'fields' => [
                    'user_id' => [
                        'label' => 'Користувач (1:M)',
                        'type' => 'select',
                        'rules' => ['required', 'integer', 'exists:users,id'],
                        'options' => ['model' => User::class, 'label' => 'name'],
                    ],
                    'channel' => ['label' => 'Канал', 'type' => 'select', 'rules' => ['required', 'string', 'in:email,sms,push'], 'static' => ['email' => 'E-mail', 'sms' => 'SMS', 'push' => 'Push']],
                    'subject' => ['label' => 'Тема', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
                    'body' => ['label' => 'Текст', 'type' => 'textarea', 'rules' => ['required', 'string']],
                    'sent_at' => ['label' => 'Дата надсилання', 'type' => 'datetime-local', 'rules' => ['nullable', 'date']],
                    'is_read' => ['label' => 'Прочитано', 'type' => 'checkbox', 'rules' => ['boolean']],
                ],
                'with' => ['user:id,name'],
                'columns' => [
                    'id' => 'ID',
                    'user.name' => 'Користувач',
                    'channel' => 'Канал',
                    'subject' => 'Тема',
                    'sent_at' => 'Надіслано',
                    'is_read' => 'Прочитано',
                ],
                'relations' => [],
            ],
            'account-tariff' => [
                'model' => AccountTariff::class,
                'table' => 'account_tariff',
                'title' => 'Зв\'язок рахунок–тариф (M:M)',
                'single' => 'зв\'язок',
                'orderBy' => 'id',
                'fields' => [
                    'account_id' => [
                        'label' => 'Особовий рахунок',
                        'type' => 'select',
                        'rules' => ['required', 'integer', 'exists:accounts,id'],
                        'options' => ['model' => Account::class, 'label' => 'number'],
                    ],
                    'tariff_id' => [
                        'label' => 'Тариф',
                        'type' => 'select',
                        'rules' => ['required', 'integer', 'exists:tariffs,id'],
                        'options' => ['model' => Tariff::class, 'label' => 'name'],
                    ],
                ],
                'columns' => [
                    'id' => 'ID',
                    'account_id' => 'Рахунок ID',
                    'tariff_id' => 'Тариф ID',
                    'created_at' => 'Створено',
                ],
                'relations' => [],
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function get(string $slug): array
    {
        $entities = self::all();

        if (! isset($entities[$slug])) {
            abort(404, 'Невідома сутність предметної галузі.');
        }

        return $entities[$slug];
    }

    /** @return list<string> */
    public static function slugs(): array
    {
        return array_keys(self::all());
    }

    /**
     * Слуг сутності визначається з поточного маршруту (ui/{entity}/...).
     * Це дозволяє використати Route::resource без додаткових defaults.
     */
    public static function fromRoute(): string
    {
        $uri = request()->route()?->uri() ?? '';
        $segments = explode('/', trim($uri, '/'));
        $slug = $segments[1] ?? '';

        if (! isset(self::all()[$slug])) {
            abort(404, 'Невідома сутність предметної галузі.');
        }

        return $slug;
    }
}
