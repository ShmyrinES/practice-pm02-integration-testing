<?php
require 'db.php';

// Получаем все объекты из БД
$stmt = $pdo->query("SELECT * FROM objects ORDER BY created_at DESC");
$objects = $stmt->fetchAll();

// Фильтрация по типу (если передан параметр)
$type_filter = $_GET['type'] ?? '';
if ($type_filter) {
    $stmt = $pdo->prepare("SELECT * FROM objects WHERE type = ? ORDER BY created_at DESC");
    $stmt->execute([$type_filter]);
    $objects = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Агентство недвижимости</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="container">
            <h1>🏠 Агентство недвижимости</h1>
            <nav>
                <a href="index.php">Каталог</a>
                <a href="login.php">Вход для сотрудников</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <h2>Каталог объектов</h2>
        
        <!-- Фильтры -->
        <div class="filters">
            <a href="index.php" class="filter-btn <?= !$type_filter ? 'active' : '' ?>">Все</a>
            <a href="index.php?type=Квартира" class="filter-btn <?= $type_filter == 'Квартира' ? 'active' : '' ?>">Квартиры</a>
            <a href="index.php?type=Дом" class="filter-btn <?= $type_filter == 'Дом' ? 'active' : '' ?>">Дома</a>
        </div>

        <!-- Сетка объектов -->
        <div class="objects-grid">
            <?php if (empty($objects)): ?>
                <p class="no-objects">Объектов пока нет</p>
            <?php else: ?>
                <?php foreach ($objects as $obj): ?>
                    <div class="object-card">
                        <?php if ($obj['image_path'] && file_exists($obj['image_path'])): ?>
                            <img src="<?= htmlspecialchars($obj['image_path']) ?>" alt="Объект">
                        <?php else: ?>
                            <div class="no-image">Нет фото</div>
                        <?php endif; ?>
                        
                        <div class="card-content">
                            <span class="object-type"><?= htmlspecialchars($obj['type']) ?></span>
                            <h3><?= htmlspecialchars($obj['address']) ?></h3>
                            <div class="object-info">
                                <?php if ($obj['area']): ?>
                                    <span>📐 <?= $obj['area'] ?> м²</span>
                                <?php endif; ?>
                                <?php if ($obj['rooms']): ?>
                                    <span>🛏️ <?= $obj['rooms'] ?> комн.</span>
                                <?php endif; ?>
                            </div>
                            <div class="object-price"><?= number_format($obj['price'], 0, '.', ' ') ?> ₽</div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 Агентство недвижимости</p>
        </div>
    </footer>
</body>
</html>