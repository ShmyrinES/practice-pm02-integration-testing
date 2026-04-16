<?php
// db.php - подключение к SQLite

$dsn = 'sqlite:' . __DIR__ . '/database.sqlite';

try {
    $pdo = new PDO($dsn);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Создаем таблицы, если их нет
    createTables($pdo);
    
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . $e->getMessage());
}

function createTables($pdo) {
    // Таблица пользователей (администраторы)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            login TEXT NOT NULL UNIQUE,
            password TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Таблица объектов недвижимости
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS objects (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            type TEXT NOT NULL,
            address TEXT NOT NULL,
            price INTEGER NOT NULL,
            area INTEGER,
            rooms INTEGER,
            image_path TEXT,
            description TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Создаем администратора по умолчанию (если нет)
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $result = $stmt->fetch();
    
    if ($result['count'] == 0) {
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $pdo->exec("INSERT INTO users (login, password) VALUES ('admin', '$password')");
    }
}
// db.php - подключение к SQLite через PDO
$dbPath = __DIR__ . '/database.sqlite';

if (!file_exists($dbPath)) {
    die('Файл базы данных database.sqlite не найден. Проверьте путь.');
}

try {
    $pdo = new PDO("sqlite:$dbPath");
    // Настройки PDO: выброс исключений при ошибках, ассоциативные массивы
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // В продакшене логировать ошибку, а не выводить на экран
    die("Ошибка подключения к БД: " . htmlspecialchars($e->getMessage()));
}
?>