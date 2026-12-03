<?php
interface Renderable {
    public function render(int $index); // вернуть HTML-код карточки
}

abstract class MediaItem implements Renderable {
    public $title;
    public $year;
    public $isBorrowed = false;

    public function __construct($title, $year, $isBorrowed = false) {
        $this->title      = $title;
        $this->year       = (int)$year;
        $this->isBorrowed = (bool)$isBorrowed;
    }

    // каждый потомок обязан назвать свой тип ("Книга", "Журнал", "DVD"...)
    abstract public function getType();

    // общая логика поиска: ищем подстроку в названии (без учёта регистра)
    public function matches($query) {
        return $query === ""
            || mb_stripos($this->title, $query) !== false;
    }

    // возраст издания — общий метод для всех потомков
    public function getAge() {
        return (int)date("Y") - $this->year;
    }

    public function toggleBorrow() {
        $this->isBorrowed = !$this->isBorrowed;
    }
}

class Book extends MediaItem {
    public $author;

    public function __construct($title, $year, $author, $isBorrowed = false) {
        parent::__construct($title, $year, $isBorrowed);
        $this->author = $author;
    }

    public function getType() {
        return "Книга";
    }

    public function matches($query) {
        return parent::matches($query)
            || mb_stripos($this->author, $query) !== false;
    }

    public function render(int $index) {
        $t = htmlspecialchars($this->title);
        $a = htmlspecialchars($this->author);
        $borrowedClass = $this->isBorrowed ? " borrowed" : "";
        $badge = $this->isBorrowed ? " <span class='status-badge'>на руках</span>" : "";
        $actionText = $this->isBorrowed ? "Вернуть" : "Выдать";

        return "<div class='card-item{$borrowedClass}'>"
             . "<b>📕 $t</b>{$badge}<br>"
             . "{$this->getType()} • $a • {$this->year} г.<br>"
             . "<small>Возраст издания: {$this->getAge()} лет</small><br>"
             . "<a href='?borrow={$index}'>{$actionText}</a>"
             . "</div>";
    }
}

class Magazine extends MediaItem {
    public $number;

    public function __construct($title, $year, $number, $isBorrowed = false) {
        parent::__construct($title, $year, $isBorrowed);
        $this->number = (int)$number;
    }

    public function getType() {
        return "Журнал";
    }

    public function render(int $index) {
        $t = htmlspecialchars($this->title);
        $borrowedClass = $this->isBorrowed ? " borrowed" : "";
        $badge = $this->isBorrowed ? " <span class='status-badge'>на руках</span>" : "";
        $actionText = $this->isBorrowed ? "Вернуть" : "Выдать";

        return "<div class='card-item{$borrowedClass}'>"
             . "<b>📰 $t</b>{$badge}<br>"
             . "{$this->getType()} • №{$this->number} • {$this->year} г.<br>"
             . "<a href='?borrow={$index}'>{$actionText}</a>"
             . "</div>";
    }
}

class Dvd extends MediaItem {
    public $duration;

    public function __construct($title, $year, $duration, $isBorrowed = false) {
        parent::__construct($title, $year, $isBorrowed);
        $this->duration = (int)$duration;
    }

    public function getType() {
        return "DVD";
    }

    public function render(int $index) {
        $t = htmlspecialchars($this->title);
        $borrowedClass = $this->isBorrowed ? " borrowed" : "";
        $badge = $this->isBorrowed ? " <span class='status-badge'>на руках</span>" : "";
        $actionText = $this->isBorrowed ? "Вернуть" : "Выдать";

        return "<div class='card-item{$borrowedClass}'>"
             . "<b>🎬 $t</b>{$badge}<br>"
             . "{$this->getType()} • {$this->duration} мин. • {$this->year} г.<br>"
             . "<a href='?borrow={$index}'>{$actionText}</a>"
             . "</div>";
    }
}

class Library {
    private $items = [];
    private $file = "library.json";

    public function add(MediaItem $item) {
        $this->items[] = $item;
    }

    public function getByIndex($i) {
        return $this->items[$i] ?? null;
    }

    // поиск: сохраняем ключи массива, чтобы индекс совпадал с позицией в $this->items
    public function search($query) {
        $result = [];
        $trimmed = trim((string)$query);
        foreach ($this->items as $i => $item) {
            if ($item->matches($trimmed)) {
                $result[$i] = $item;
            }
        }
        return $result;
    }

    public function count() {
        return count($this->items);
    }

    public function stats() {
        $counts = [
            "books"     => 0,
            "magazines" => 0,
            "dvds"      => 0,
        ];

        foreach ($this->items as $item) {
            if ($item instanceof Book) {
                $counts["books"]++;
            } elseif ($item instanceof Magazine) {
                $counts["magazines"]++;
            } elseif ($item instanceof Dvd) {
                $counts["dvds"]++;
            }
        }

        return $counts;
    }

    public function sortByYear() {
        usort($this->items, function (MediaItem $a, MediaItem $b) {
            return $a->year <=> $b->year;
        });
    }

    public function save() {
        $data = [];
        foreach ($this->items as $item) {
            $data[] = $this->itemToArray($item);
        }
        file_put_contents(
            $this->file,
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        );
    }

    public function load() {
        if (!file_exists($this->file)) {
            return;
        }
        $data = json_decode(file_get_contents($this->file), true);
        $this->items = [];
        foreach ($data ?? [] as $a) {
            $borrowed = (bool)($a["isBorrowed"] ?? false);
            if (($a["type"] ?? "") === "book") {
                $this->items[] = new Book($a["title"], $a["year"], $a["author"] ?? "", $borrowed);
            } elseif (($a["type"] ?? "") === "magazine") {
                $this->items[] = new Magazine($a["title"], $a["year"], $a["number"] ?? 0, $borrowed);
            } elseif (($a["type"] ?? "") === "dvd") {
                $this->items[] = new Dvd($a["title"], $a["year"], $a["duration"] ?? 0, $borrowed);
            }
        }
    }

    private function itemToArray(MediaItem $item) {
        $base = [
            "title"      => $item->title,
            "year"       => $item->year,
            "isBorrowed" => $item->isBorrowed,
        ];

        if ($item instanceof Book) {
            return ["type" => "book", "author" => $item->author] + $base;
        }
        if ($item instanceof Magazine) {
            return ["type" => "magazine", "number" => $item->number] + $base;
        }
        if ($item instanceof Dvd) {
            return ["type" => "dvd", "duration" => $item->duration] + $base;
        }
        return $base;
    }
}

$lib = new Library();
$lib->load();

// переключение статуса выдачи по индексу ?borrow=N
if (isset($_GET["borrow"])) {
    $index = (int)$_GET["borrow"];
    $item  = $lib->getByIndex($index);
    if ($item !== null) {
        $item->toggleBorrow();
        $lib->save();
    }
    header("Location: index.php");
    exit;
}

// добавление издания
if (isset($_POST["title"], $_POST["year"], $_POST["kind"])) {
    $title = trim($_POST["title"]);
    $year  = (int)$_POST["year"];
    $kind  = $_POST["kind"];

    if ($title !== "" && $year > 1400 && $year <= (int)date("Y")) {
        if ($kind === "book") {
            $lib->add(new Book($title, $year, trim($_POST["author"] ?? "")));
        } elseif ($kind === "magazine") {
            $lib->add(new Magazine($title, $year, (int)($_POST["number"] ?? 0)));
        } elseif ($kind === "dvd") {
            $lib->add(new Dvd($title, $year, (int)($_POST["duration"] ?? 0)));
        }
        $lib->save();
        header("Location: index.php");
        exit;
    }
}

// сортировка по году издания (?sort=year)
if (($_GET["sort"] ?? "") === "year") {
    $lib->sortByYear();
}

$stats = $lib->stats();
$query = $_GET["q"] ?? "";
$found = $lib->search($query);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Библиотека</title>
  <style>
    body { font-family: sans-serif; max-width: 720px; margin: 30px auto; }
    .card-item { border: 1px solid #ccc; border-radius: 8px;
                 padding: 10px 14px; margin: 8px 0; background: #fff; }
    .card-item.borrowed { background: #e5e7eb; color: #374151; }
    .status-badge { display: inline-block; background: #9ca3af; color: #fff;
                    font-size: 12px; padding: 2px 7px; border-radius: 6px; margin-left: 6px; }
    form { margin: 14px 0; padding: 12px; background: #eef2fb; border-radius: 8px; }
    .stats { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;
             padding: 10px 14px; margin: 10px 0 14px; }
    .toolbar { margin: 10px 0; }
  </style>
</head>
<body>
  <h1>Электронная библиотека</h1>

  <div class="stats">
    <b>Статистика каталога:</b>
    Книг: <b><?= $stats["books"] ?></b> •
    Журналов: <b><?= $stats["magazines"] ?></b> •
    DVD: <b><?= $stats["dvds"] ?></b>
  </div>

  <div class="toolbar">
    <a href="?sort=year">Сортировать по году издания</a>
    <?php if (($_GET["sort"] ?? "") === "year"): ?>
      <small>(отсортировано по году)</small>
    <?php endif; ?>
  </div>

  <form method="get">
    <input type="text" name="q" placeholder="Поиск по названию или автору..."
           value="<?= htmlspecialchars($query) ?>">
    <button>Найти</button>
  </form>

  <form method="post">
    <b>Добавить издание:</b><br>
    <select name="kind">
      <option value="book">Книга</option>
      <option value="magazine">Журнал</option>
      <option value="dvd">DVD</option>
    </select>
    <input type="text" name="title" placeholder="Название" required>
    <input type="number" name="year" placeholder="Год" required>
    <input type="text" name="author" placeholder="Автор (для книги)">
    <input type="number" name="number" placeholder="Номер (для журнала)">
    <input type="number" name="duration" placeholder="Длительность, мин. (для DVD)">
    <button>Добавить</button>
  </form>

  <p>Найдено изданий: <b><?= count($found) ?></b>
     (всего в библиотеке: <?= $lib->count() ?>)</p>

  <?php foreach ($found as $i => $item): ?>
    <?= $item->render($i) ?>
  <?php endforeach; ?>
</body>
</html>