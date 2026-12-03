<?php
session_start();

// === Авто-определение кодировки файла: чинит ??? даже если файл в ANSI ===
function u($s){
    return mb_check_encoding($s,'UTF-8') ? $s : mb_convert_encoding($s,'UTF-8','Windows-1251');
}

$host = 'sql204.infinityfree.com';
$db   = 'if0_43598852_infowik';
$user = 'if0_43598852';
$pass = 'Art567SUPER059';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    $pdo->exec("SET NAMES utf8mb4");

    if (!is_dir(__DIR__ . '/uploads/avatars'))  mkdir(__DIR__ . '/uploads/avatars', 0755, true);
    if (!is_dir(__DIR__ . '/uploads/articles')) mkdir(__DIR__ . '/uploads/articles', 0755, true);

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        login VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        avatar VARCHAR(255) DEFAULT NULL,
        bio TEXT DEFAULT NULL,
        is_admin TINYINT(1) DEFAULT 0,
        is_banned TINYINT(1) DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) UNIQUE NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS articles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        content TEXT NOT NULL,
        author VARCHAR(50) NOT NULL,
        category_id INT DEFAULT NULL,
        image_path VARCHAR(255) DEFAULT NULL,
        audio_path VARCHAR(255) DEFAULT NULL,
        views INT DEFAULT 0,
        likes INT DEFAULT 0,
        created_at DATE DEFAULT (CURRENT_DATE),
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        article_id INT NOT NULL,
        user_id INT NOT NULL,
        content TEXT NOT NULL,
        likes INT DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS likes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        article_id INT NOT NULL,
        user_id INT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_like (article_id, user_id),
        FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS profile_likes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        liker_id INT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_plike (user_id, liker_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (liker_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS comment_likes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        comment_id INT NOT NULL,
        user_id INT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_clike (comment_id, user_id),
        FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Категории по умолчанию (обёрнуты в u())
    $catCount = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
    if ($catCount == 0) {
        $cats = [u('Наука'), u('Технологии'), u('История'), u('Культура'), u('Другое')];
        $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
        foreach ($cats as $c) $stmt->execute([$c]);
    }

    // 5 стартовых статей (обёрнуты в u())
    $artCount = $pdo->query("SELECT COUNT(*) FROM articles")->fetchColumn();
    if ($artCount == 0) {
        $defaults = [
            [u('Программирование'), u("Программирование — процесс создания компьютерных программ.\n\nОсновные языки: Python, JavaScript, C++, Java, Go."), 'system', 2],
            [u('Интернет'), u("Интернет — всемирная система объединённых компьютерных сетей.\n\nИстория началась с ARPANET в 1969 году."), 'system', 2],
            [u('Искусственный интеллект'), u("Искусственный интеллект (ИИ) — свойство интеллектуальных систем выполнять творческие функции человека."), 'system', 1],
            [u('Космос'), u("Космос — безграничное пространство.\n\nВозраст Вселенной: около 13,8 млрд лет."), 'system', 1],
            [u('Математика'), u("Математика — наука о структурах, порядке и отношениях.\n\nОсновные разделы: арифметика, алгебра, геометрия, анализ."), 'system', 1]
        ];
        $stmt = $pdo->prepare("INSERT INTO articles (title, content, author, category_id) VALUES (?, ?, ?, ?)");
        foreach ($defaults as $d) $stmt->execute($d);
    }
} catch (\PDOException $e) {
    die(u("Ошибка подключения к БД: ") . $e->getMessage());
}

function e($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function currentUser() {
    global $pdo;
    if (!isset($_SESSION['user'])) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE login = ?");
    $stmt->execute([$_SESSION['user']]);
    return $stmt->fetch();
}
?>