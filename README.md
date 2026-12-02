# Грижа+ (Online Babysitter Assistant with Parents Control)

Уеб базирано приложение за комуникация и проследяване на дневния режим между родители и детегледачи.

## Технологичен стек
* **Backend:** PHP 8.x (слоеста архитектура: Presentation -> Logic -> Data Access)
* **База данни:** MySQL 8 / MariaDB (`utf8mb4`, PDO Prepared Statements)
* **Frontend:** HTML5, CSS3, JavaScript (Fetch API / AJAX)

## Инсталация и стартиране
1. Клонирайте репозиторито в директорията на вашия уеб сървър (напр. `C:\xampp\htdocs\babysitter`).
2. Стартирайте **Apache** и **MySQL** от контролния панел на XAMPP.
3. Отворете `http://localhost/phpmyadmin` и импортирайте файла `database.sql` (създава база данни `babysitter_db`, таблиците и тестовите записи).
4. Копирайте `config/database.example.php` като `config/database.php` и въведете вашите настройки за връзка с базата данни.
5. Отворете приложението в браузър на адрес: `http://localhost/babysitter`.

## Демо акаунти (парола и за двата: `password`)
* **Родител (Кристияна Шейтанова):** потребителско име `kristiyana_parent`
* **Детегледач (Симона Димитрова):** потребителско име `simona_sitter`
