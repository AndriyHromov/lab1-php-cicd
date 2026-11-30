<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\EntityFactory;
use App\Services\ConsoleLogger;
use App\Services\EntityService;
use App\Services\FileLogger;
use App\Tasks\Book;
use App\Tasks\Category;
use App\Tasks\DieselEngine;
use App\Tasks\TurbojetEngine;
use App\Tasks\Worker;
use Faker\Factory;

use function App\Services\applyDiscount;
use function App\Services\calculateInvoiceTotal;

require_once 'vendor/autoload.php';
require_once 'app/Services/CalculationFunctions.php';
require_once 'app/Services/DataProcessor.php';

$faker = Factory::create();
$invoiceAmounts = [];

for ($i = 0; $i < 10; $i++) {
    $invoiceAmounts[] = $faker->randomFloat(2, 50, 2000);
}

$minThreshold = 500.0;
$largeInvoices = array_filter(
    $invoiceAmounts,
    function (float $amount) use ($minThreshold): bool {
        return $amount > $minThreshold;
    }
);

$invoiceTotal = calculateInvoiceTotal(85.5, 6);

$sumInput = 10;
$text = 'Оплата комунальних послуг за листопад рахунок 1042';
$sumResult = sumNaturalNumbers($sumInput);
$lastWords = lastThreeWords($text);
$shuffledWords = shuffleWords($text);

$formatAmount = static function (float $amount): string {
    return number_format($amount, 2, '.', ' ');
};
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Lab 3 — Система оплати комунальних послуг</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; }
        h1, h2, h3 { color: #1f4e79; }
        code { background: #f2f2f2; padding: 2px 4px; }
    </style>
</head>
<body>
<h1>Лабораторна робота 3 — Основи PHP</h1>
<p>Тема: <strong>Система оплати комунальних послуг</strong> (варіант 15).</p>

<?php require_once 'app/Models/EntityArray.php'; ?>

<h2>Завдання 2. Користувацькі функції та строга типізація</h2>
<p>
    <code>calculateInvoiceTotal(85.50, 6)</code> =
    <?= htmlspecialchars($formatAmount($invoiceTotal), ENT_QUOTES, 'UTF-8') ?>
</p>

<h2>Завдання 3. Faker, array_filter та замикання з use</h2>
<p>Згенеровані суми рахунків (10 випадкових числових значень):</p>
<ul>
<?php foreach ($invoiceAmounts as $amount) { ?>
    <li><?= htmlspecialchars($formatAmount($amount), ENT_QUOTES, 'UTF-8') ?></li>
<?php } ?>
</ul>
<p>Відфільтровані рахунки за критерієм <code>$minThreshold = 500.00</code>:</p>
<ul>
<?php foreach ($largeInvoices as $amount) { ?>
    <li><?= htmlspecialchars($formatAmount($amount), ENT_QUOTES, 'UTF-8') ?></li>
<?php } ?>
</ul>

<h2>Завдання 4. Обробка винятків (try / catch / finally)</h2>
<p>Некоректний виклик <code>applyDiscount(1000.0, 150.0)</code> (знижка 150 %):</p>
<?php
try {
    $discountedTotal = applyDiscount(1000.0, 150.0);
    echo '<p>Сума зі знижкою: '
        .htmlspecialchars($formatAmount($discountedTotal), ENT_QUOTES, 'UTF-8').'</p>';
} catch (Exception $e) {
    echo '<p><strong>Помилка:</strong> '
        .htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8').'</p>';
} finally {
    echo '<p><strong>Finally:</strong> Завершення спроби розрахунку.</p>';
}
?>

<h2>Завдання 5. Індивідуальне алгоритмічне завдання (варіант 15)</h2>
<ul>
    <li>Табл. 3.2 №6 — сума натуральних чисел від 1 до <?= $sumInput ?>:
        <strong><?= $sumResult ?></strong></li>
    <li>Табл. 3.3 №3 — останні три слова рядка:
        <strong><?= htmlspecialchars($lastWords, ENT_QUOTES, 'UTF-8') ?></strong></li>
    <li>Табл. 3.4 №3 — слова у випадковому порядку:
        <strong><?= htmlspecialchars($shuffledWords, ENT_QUOTES, 'UTF-8') ?></strong></li>
</ul>
<p>Вихідний рядок: <?= htmlspecialchars($text, ENT_QUOTES, 'UTF-8') ?></p>

<h2>Лабораторна робота 4 — ООП, трейти та патерни проєктування</h2>
<?php
$database = Database::getInstance();
$factory = new EntityFactory;

$invoice = $factory->createEntity('invoice', [
    'id' => 'INV-2026-011',
    'createdAt' => '2026-11-30',
    'accountId' => '771',
    'total' => 486.35,
    'status' => 'pending',
]);
$consumer = $factory->createEntity('consumer', [
    'id' => 'CONS-015',
    'createdAt' => '2026-11-30',
    'name' => 'Іваненко Іван Іванович',
    'accountNumber' => 'UA77-001-771',
]);
?>
<p><strong>Factory + AbstractEntity:</strong>
    <?= htmlspecialchars($invoice->getDetails(), ENT_QUOTES, 'UTF-8') ?></p>
<p><?= htmlspecialchars($consumer->getDetails(), ENT_QUOTES, 'UTF-8') ?></p>
<p><strong>ExportableInterface + JsonExportTrait (JSON):</strong></p>
<pre><?= htmlspecialchars($invoice->exportToJson(), ENT_QUOTES, 'UTF-8') ?></pre>

<h3>Dependency Injection (LoggerInterface)</h3>
<?php
$consoleService = new EntityService(new ConsoleLogger);
$consoleService->registerPayment('771', 486.35);
$consoleService->calculateDiscountedTotal(1000.0, 10.0);

$fileService = new EntityService(new FileLogger);
$fileService->registerPayment('772', 150.0);
?>

<h3>Індивідуальне завдання (варіант 15)</h3>
<ul>
<?php
$category = new Category('UTILITY-2026', 'Комунальні послуги');
$category->addBook(new Book('B1', 'Облік комунальних послуг', ['Іванов І.'], 2026));
$category->addBook(new Book('B2', 'Тарифи на воду', ['Петренко П.', 'Сидоренко С.'], 2025));
$category->removeBook('B2');
foreach ($category->getBooks() as $book) {
    echo '<li>Табл. 4.2 №3 — '.htmlspecialchars($book->title, ENT_QUOTES, 'UTF-8')
        .' ('.$book->pubYear.')</li>';
}

foreach ([new DieselEngine('Д-245'), new TurbojetEngine('ТР-1')] as $engine) {
    echo '<li>Табл. 4.3 №4 — '.htmlspecialchars($engine->startEngine(), ENT_QUOTES, 'UTF-8').'</li>';
}

$worker = new Worker(5000.0, 120, 250.0);
echo '<li>Табл. 4.4 №3 — зарплата: '.htmlspecialchars((string) $worker->calculateSalary(), ENT_QUOTES, 'UTF-8').'</li>';
?>
</ul>
</body>
</html>
