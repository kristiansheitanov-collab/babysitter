# Документация на проект „Грижа+“

## Част 1: Системна документация (Ръководство за програмиста)

### 1. Архитектура на приложението
Приложението е изградено по трислоен модел без смесване на SQL заявки в HTML шаблоните:

```mermaid
graph TD
    A[Слой за представяне: views/header.php, footer.php, HTML/CSS, JS Fetch API] --> B[Бизнес логика: register.php, login.php, parent_dashboard.php, sitter_dashboard.php, calendar.php, api_activity.php]
    B --> C[Достъп до данни и сигурност: src/Database.php, src/Security.php]
    C --> D[(База данни: MySQL / MariaDB - babysitter_db)]
```

### 2. ER диаграма на базата данни (`babysitter_db`)

```mermaid
erDiagram
    USERS ||--o{ CHILDREN : "отглежда (parent_id)"
    USERS ||--o{ PARENT_BABYSITTER : "кани (parent_id)"
    USERS ||--o{ PARENT_BABYSITTER : "приема (babysitter_id)"
    CHILDREN ||--o{ ACTIVITIES : "има записи"
    USERS ||--o{ ACTIVITIES : "въвежда"
    ACTIVITY_TYPES ||--o{ ACTIVITIES : "категоризира"
    ACTIVITIES ||--o{ COMMENTS : "има коментари"
    USERS ||--o{ COMMENTS : "пише"
    USERS ||--o{ NOTIFICATIONS : "получава"

    USERS {
        int id PK
        string full_name
        string address
        string phone
        enum role
        string username
        string email
        string password_hash
    }
    CHILDREN {
        int id PK
        int parent_id FK
        string full_name
        date birth_date
        text health_notes
        string emergency_phone
    }
    PARENT_BABYSITTER {
        int id PK
        int parent_id FK
        int babysitter_id FK
        enum status
    }
    ACTIVITY_TYPES {
        int id PK
        string name
        string color_code
    }
    ACTIVITIES {
        int id PK
        int child_id FK
        int babysitter_id FK
        int activity_type_id FK
        date activity_date
        time time_slot
        text description
    }
    COMMENTS {
        int id PK
        int activity_id FK
        int user_id FK
        text comment_text
    }
    NOTIFICATIONS {
        int id PK
        int user_id FK
        string message
        string link
        tinyint is_read
    }
```

### 3. Поставени и решени задачи
* Разделяне на потребителите на две роли („Родител“ и „Детегледач“) с отделни табла и права.
* Динамично зареждане на видовете активности от базата данни (`activity_types`).
* Месечен и дневен календар (06:00 – 23:00 през 15 минути) с обновяване без презареждане (AJAX).
* Система за вътрешни известия в реално време с брояч в навигационното меню.

### 4. Приложени мерки за сигурност
* **Пароли:** `password_hash()` (Bcrypt) и `password_verify()`.
* **SQL Injection:** Използване само на PDO подготвени заявки с параметри (`prepare` / `execute`).
* **XSS:** Екраниране на всички изходни данни чрез `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
* **CSRF:** Криптографски токен (`random_bytes(32)`) във всяка POST форма и AJAX заявка.
* **Контрол на достъпа:** Сървърна проверка при всяка заявка дали родителят е собственик на детето и дали детегледачът има статус `accepted`.

---

## Част 2: Потребителска документация (Ръководство за потребителя)

### 1. Примерен сценарий за използване
1. **Вход на родител:** Родителят Кристияна Шейтанова влиза с `kristiyana_parent` / `password`.
2. **Управление на дете и достъп:** Преглежда здравните бележки на Даниел Шейтанов (алергия към ядки) и контролира достъпа на детегледача Симона Димитрова.
3. **Записване на активност от детегледач:** Симона Димитрова влиза с `simona_sitter`, отваря календара за деня, избира слот `10:00`, вид активност „Хранене“ и записва „Закуска с плодове“ без презареждане на страницата.
4. **Обратна връзка:** Родителят получава известие (брояч `1` в менюто), отваря календара и оставя коментар към активността.

### 2. Екрани от приложението
* **Екран за вход:** ![Вход](screenshots/login.png)
* **Родителско табло:** ![Родителско табло](screenshots/parent.png)
* **Табло на детегледача:** ![Табло на детегледача](screenshots/sitter.png)
* **Дневен календар през 15 мин. и коментари:** ![Календар](screenshots/calendar.png)

---

## Част 3: Анализ на съществуващи приложения

1. **Baby Connect**
   * *Предимства:* Богата статистика и графики за хранене, сън и растеж; синхронизация между няколко устройства.
   * *Недостатъци:* Платен абонамент след пробен период; претрупан интерфейс за бързо въвеждане от телефон.
2. **Brightwheel**
   * *Предимства:* Професионална платформа за ясли и детски градини с фактуриране и споделяне на снимки.
   * *Недостатъци:* Твърде сложна и насочена към големи институции, а не към индивидуални детегледачи и семейства.
3. **Tadpoles**
   * *Предимства:* Лесни дневни отчети за родителите в края на деня.
   * *Недостатъци:* Липсва детайлно разграфяване по 15-минутни интервали и гъвкав контрол за мигновено прекратяване на достъпа от страна на родителя.

**Предимство на „Грижа+“:** Напълно безплатна, лека и responsive уеб система, фокусирана върху директната връзка родител–детегледач с 15-минутно проследяване в реално време и мигновено управление на правата за достъп.
