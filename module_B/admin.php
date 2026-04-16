<?php
require 'db.php';
session_start();

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$message = '';
$error = '';

// Обработка добавления/редактирования
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $type = $_POST['type'] ?? '';
        $address = $_POST['address'] ?? '';
        $price = $_POST['price'] ?? 0;
        $area = $_POST['area'] ?? null;
        $rooms = $_POST['rooms'] ?? null;
        $description = $_POST['description'] ?? '';
        
        $image_path = '';
        
        // Обработка загрузки фото
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($file_ext, $allowed_ext)) {
                $new_filename = uniqid() . '.' . $file_ext;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $image_path = $upload_path;
                }
            }
        }
        
        if ($action === 'add') {
            // Добавление нового объекта
            $stmt = $pdo->prepare("
                INSERT INTO objects (type, address, price, area, rooms, image_path, description)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$type, $address, $price, $area, $rooms, $image_path, $description]);
            $message = 'Объект добавлен';
            
        } elseif ($action === 'edit') {
            // Редактирование объекта
            $id = $_POST['id'] ?? 0;
            
            if ($image_path) {
                // Если загрузили новое фото
                $stmt = $pdo->prepare("
                    UPDATE objects 
                    SET type=?, address=?, price=?, area=?, rooms=?, image_path=?, description=?
                    WHERE id=?
                ");
                $stmt->execute([$type, $address, $price, $area, $rooms, $image_path, $description, $id]);
            } else {
                // Без изменения фото
                $stmt = $pdo->prepare("
                    UPDATE objects 
                    SET type=?, address=?, price=?, area=?, rooms=?, description=?
                    WHERE id=?
                ");
                $stmt->execute([$type, $address, $price, $area, $rooms, $description, $id]);
            }
            $message = 'Объект обновлен';
        }
    }
    
    // Удаление объекта
    if ($action === 'delete') {
        $id = $_POST['id'] ?? 0;
        $stmt = $pdo->prepare("SELECT image_path FROM objects WHERE id = ?");
        $stmt->execute([$id]);
        $obj = $stmt->fetch();
        
        if ($obj && $obj['image_path'] && file_exists($obj['image_path'])) {
            unlink($obj['image_path']); // Удаляем фото
        }
        
        $stmt = $pdo->prepare("DELETE FROM objects WHERE id = ?");
        $stmt->execute([$id]);
        $message = 'Объект удален';
    }
}

// Получаем все объекты
$stmt = $pdo->query("SELECT * FROM objects ORDER BY created_at DESC");
$objects = $stmt->fetchAll();

// Для редактирования
$edit_object = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM objects WHERE id = ?");
    $stmt->execute([$id]);
    $edit_object = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель администратора</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="container">
            <h1>🔧 Панель управления</h1>
            <nav>
                <span>Привет, <?= htmlspecialchars($_SESSION['user_login']) ?></span>
                <a href="index.php">На сайт</a>
                <a href="logout.php">Выйти</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <?php if ($message): ?>
            <div class="success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Форма добавления/редактирования -->
        <div class="admin-section">
            <h2><?= $edit_object ? 'Редактировать объект' : 'Добавить объект' ?></h2>
            
            <form method="POST" enctype="multipart/form-data" class="object-form">
                <input type="hidden" name="action" value="<?= $edit_object ? 'edit' : 'add' ?>">
                <?php if ($edit_object): ?>
                    <input type="hidden" name="id" value="<?= $edit_object['id'] ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="type">Тип объекта *</label>
                        <select id="type" name="type" required>
                            <option value="Квартира" <?= ($edit_object['type'] ?? '') == 'Квартира' ? 'selected' : '' ?>>Квартира</option>
                            <option value="Дом" <?= ($edit_object['type'] ?? '') == 'Дом' ? 'selected' : '' ?>>Дом</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="price">Цена (₽) *</label>
                        <input type="number" id="price" name="price" value="<?= $edit_object['price'] ?? '' ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address">Адрес *</label>
                    <input type="text" id="address" name="address" value="<?= $edit_object['address'] ?? '' ?>" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="area">Площадь (м²)</label>
                        <input type="number" id="area" name="area" value="<?= $edit_object['area'] ?? '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="rooms">Количество комнат</label>
                        <input type="number" id="rooms" name="rooms" value="<?= $edit_object['rooms'] ?? '' ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="image">Фотография</label>
                    <input type="file" id="image" name="image" accept="image/*">
                    <?php if ($edit_object && $edit_object['image_path']): ?>
                        <p class="current-image">Текущее фото: <img src="<?= $edit_object['image_path'] ?>" alt="Фото" style="max-width: 100px; margin-top: 5px;"></p>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label for="description">Описание</label>
                    <textarea id="description" name="description" rows="3"><?= $edit_object['description'] ?? '' ?></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <?= $edit_object ? 'Сохранить изменения' : 'Добавить объект' ?>
                    </button>
                    <?php if ($edit_object): ?>
                        <a href="admin.php" class="btn btn-secondary">Отмена</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Список объектов -->
        <div class="admin-section">
            <h2>Все объекты (<?= count($objects) ?>)</h2>
            
            <table class="objects-table">
                <thead>
                    <tr>
                        <th>Фото</th>
                        <th>Тип</th>
                        <th>Адрес</th>
                        <th>Цена</th>
                        <th>Площадь</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($objects as $obj): ?>
                        <tr>
                            <td>
                                <?php if ($obj['image_path'] && file_exists($obj['image_path'])): ?>
                                    <img src="<?= $obj['image_path'] ?>" alt="Фото" style="max-width: 50px;">
                                <?php else: ?>
                                    Нет фото
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($obj['type']) ?></td>
                            <td><?= htmlspecialchars($obj['address']) ?></td>
                            <td><?= number_format($obj['price'], 0, '.', ' ') ?> ₽</td>
                            <td><?= $obj['area'] ?> м²</td>
                            <td class="actions">
                                <a href="admin.php?edit=<?= $obj['id'] ?>" class="btn btn-small">✏️</a>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Удалить объект?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $obj['id'] ?>">
                                    <button type="submit" class="btn btn-small btn-danger">🗑️</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>