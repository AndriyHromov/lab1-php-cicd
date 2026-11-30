<?php

declare(strict_types=1);

// Індексний масив: п'ять сутностей предметної галузі.
$entityNames = ['Payment', 'Account', 'Consumer', 'Meter', 'Invoice'];
sort($entityNames);

// Асоціативний масив: об'єкт головного класу Invoice з UML-діаграми класів.
// Ключі відповідають атрибутам класу: id, accountId, period, issuedAt, dueDate, total, status.
$invoice = [
    'id' => 1042,
    'accountId' => 771,
    'period' => '2026-11',
    'issuedAt' => '2026-11-01',
    'dueDate' => '2026-11-15',
    'total' => 486.35,
    'status' => 'pending',
];
?>
<h2>Завдання 1. Масиви та структури даних</h2>
<h3>Індексний масив (5 сутностей, відсортовано функцією sort())</h3>
<ul>
<?php foreach ($entityNames as $entityName) { ?>
    <li><?= htmlspecialchars($entityName, ENT_QUOTES, 'UTF-8') ?></li>
<?php } ?>
</ul>
<h3>Асоціативний масив (об'єкт Invoice за UML-діаграмою)</h3>
<ul>
<?php foreach ($invoice as $key => $value) { ?>
    <li><strong><?= htmlspecialchars((string) $key, ENT_QUOTES, 'UTF-8') ?>:</strong>
        <?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?></li>
<?php } ?>
</ul>
