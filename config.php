<?php
session_start();


// 1. Хост БД — берётся из раздела "MySQL Databases" в панели,
//    выглядит как sql###.infinityfree.com (НЕ localhost!)
$host = 'sql204.infinityfree.com';   // ← замени на свой, например sql200.infinityfree.com

// 2. Имя БД — создаётся в "MySQL Databases", префикс обязателен
$db   = 'if0_43598852_infowik';         // ← если при создании назвал базу "wiki"

// 3. Пользователь БД — всегда совпадает с именем аккаунта
$user = 'if0_43598852';              // ← уже подставлено

// 4. Пароль от БД — тот, что ты задал при создании базы в панели
//    (это НЕ пароль от аккаунта, а отдельный пароль для MySQL)
$pass = 'Art567SUPER059';         // ← замени на пароль из "MySQL Databases"

$charset = 'utf8mb4';
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);

    // Создаём таблицу пользователей
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        login VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // Создаём таблицу статей
    $pdo->exec("CREATE TABLE IF NOT EXISTS articles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        content TEXT NOT NULL,
        author VARCHAR(50) NOT NULL,
        created_at DATE DEFAULT (CURRENT_DATE)
    )");

    // Добавляем 5 начальных статей, если таблица пуста
    $count = $pdo->query("SELECT COUNT(*) FROM articles")->fetchColumn();
    if ($count == 0) {
        $defaults = [
            ['Программирование', "Программирование — процесс создания компьютерных программ.\n\nОсновные языки: Python, JavaScript, C++, Java, Go.", 'system'],
            ['Интернет', "Интернет — всемирная система объединённых компьютерных сетей.\n\nИстория началась с ARPANET в 1969 году.", 'system'],
            ['Искусственный интеллект', "Искусственный интеллект (ИИ) — свойство интеллектуальных систем выполнять творческие функции человека.", 'system'],
            ['Космос', "Космос — безграничное пространство.\n\nВозраст Вселенной: около 13,8 млрд лет.", 'system'],
            ['Математика', "Математика — наука о структурах, порядке и отношениях.\n\nОсновные разделы: арифметика, алгебра, геометрия, анализ.", 'system']
        ];
        $stmt = $pdo->prepare("INSERT INTO articles (title, content, author) VALUES (?, ?, ?)");
        foreach ($defaults as $d) {
            $stmt->execute($d);
        }
    }
} catch (\PDOException $e) {
    die("Ошибка подключения к БД. Проверьте config.php: " . $e->getMessage());
}

function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>