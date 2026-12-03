<?php
class Task {
    public $id;
    public $title;
    public $done = false;
    public $priority = "normal"; // normal | important
    public $createdAt;

    public function __construct($id, $title, $priority = "normal", $createdAt = null) {
        $this->id        = $id;
        $this->title     = $title;
        $this->priority  = $priority;
        $this->createdAt = $createdAt ?? date("d.m.Y H:i");
    }

    public function toggle() {
        $this->done = !$this->done;
    }

    public function toArray() {
        return [
            "id"        => $this->id,
            "title"     => $this->title,
            "done"      => $this->done,
            "priority"  => $this->priority,
            "createdAt" => $this->createdAt,
        ];
    }

    public static function fromArray($a) {
        $task = new Task(
            $a["id"],
            $a["title"],
            $a["priority"] ?? "normal",
            $a["createdAt"] ?? date("d.m.Y H:i")
        );
        $task->done = $a["done"] ?? false;
        return $task;
    }
}

class TaskList {
    private $tasks = [];
    private $file = "tasks.json";

    public function add(Task $t) {
        $this->tasks[] = $t;
    }

    public function all() {
        return $this->tasks;
    }

    public function nextId() {
        $max = 0;
        foreach ($this->tasks as $t) {
            if ($t->id > $max) $max = $t->id;
        }
        return $max + 1;
    }

    public function find($id) {
        foreach ($this->tasks as $t) {
            if ($t->id === $id) return $t;
        }
        return null;
    }

    public function remove($id) {
        $this->tasks = array_values(array_filter(
            $this->tasks,
            fn($t) => $t->id !== $id
        ));
    }

    // Пункт 2: подсчёт выполненных задач
    public function countDone() {
        $count = 0;
        foreach ($this->tasks as $t) {
            if ($t->done) $count++;
        }
        return $count;
    }

    // Пункт 3 и 4: фильтрация и сортировка
    public function filter($mode = "all") {
        $filtered = array_filter($this->tasks, function($t) use ($mode) {
            if ($mode === "active") return !$t->done;
            if ($mode === "done")   return $t->done;
            return true;
        });

        // Сортировка:
        // 1. Сначала невыполненные (false < true), выполненные в конец
        // 2. Внутри невыполненных: важные выше обычных ("important" > "normal" в обратном порядке)
        usort($filtered, function($a, $b) {
            if ($a->done !== $b->done) {
                return $a->done <=> $b->done;
            }
            return ($b->priority === "important") <=> ($a->priority === "important");
        });

        return $filtered;
    }

    public function save() {
        $data = [];
        foreach ($this->tasks as $t) {
            $data[] = $t->toArray();
        }
        file_put_contents(
            $this->file,
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        );
    }

    public function load() {
        if (!file_exists($this->file)) return;
        $data = json_decode(file_get_contents($this->file), true);
        foreach ($data ?? [] as $a) {
            $this->tasks[] = Task::fromArray($a);
        }
    }
}

$list = new TaskList();
$list->load();

// Текущий режим фильтрации
$filterMode = $_GET["filter"] ?? "all";

// 1. Добавление задачи
if (isset($_POST["title"]) && trim($_POST["title"]) !== "") {
    $priority = ($_POST["priority"] ?? "normal") === "important" ? "important" : "normal";
    $list->add(new Task($list->nextId(), trim($_POST["title"]), $priority));
    $list->save();
    header("Location: " . $_SERVER["PHP_SELF"]);
    exit;
}

// 2. Переключение статуса
if (isset($_GET["toggle"])) {
    $task = $list->find((int)$_GET["toggle"]);
    if ($task) {
        $task->toggle();
        $list->save();
    }
    header("Location: " . $_SERVER["PHP_SELF"] . "?filter=" . urlencode($filterMode));
    exit;
}

// 3. Удаление
if (isset($_GET["delete"])) {
    $list->remove((int)$_GET["delete"]);
    $list->save();
    header("Location: " . $_SERVER["PHP_SELF"] . "?filter=" . urlencode($filterMode));
    exit;
}

// Данные для счётчика и вывода
$totalCount = count($list->all());
$doneCount  = $list->countDone();
$leftCount  = $totalCount - $doneCount;
$visibleTasks = $list->filter($filterMode);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Мой список задач</title>
  <style>
    body { font-family: sans-serif; max-width: 600px; margin: 30px auto; line-height: 1.4; }
    .stats { color: #555; margin-bottom: 15px; font-size: 14px; }
    .filters { margin: 15px 0; }
    .filters a { margin-right: 12px; color: #047857; text-decoration: none; }
    .filters a.active { font-weight: bold; text-decoration: underline; }
    ul { padding-left: 20px; }
    li { margin: 10px 0; }
    .done .task-title { text-decoration: line-through; color: gray; }
    .task-date { display: block; font-size: 12px; color: #888; }
    .actions a { color: #047857; text-decoration: none; margin-left: 8px; }
  </style>
</head>
<body>
  <h1>Мой список задач</h1>

  <!-- Пункт 2: Счётчик -->
  <div class="stats">
    Всего задач: <strong><?= $totalCount ?></strong>,
    выполнено: <strong><?= $doneCount ?></strong>,
    осталось: <strong><?= $leftCount ?></strong>
  </div>

  <!-- Пункт 1: Форма с выбором приоритета -->
  <form method="post">
    <input type="text" name="title" placeholder="Новая задача..." required>
    <select name="priority">
      <option value="normal">Обычный</option>
      <option value="important">Важный</option>
    </select>
    <button type="submit">Добавить</button>
  </form>

  <!-- Пункт 3: Ссылки фильтрации -->
  <div class="filters">
    <a href="?filter=all" class="<?= $filterMode === 'all' ? 'active' : '' ?>">Все</a>
    <a href="?filter=active" class="<?= $filterMode === 'active' ? 'active' : '' ?>">Активные</a>
    <a href="?filter=done" class="<?= $filterMode === 'done' ? 'active' : '' ?>">Выполненные</a>
  </div>

  <ul>
  <?php foreach ($visibleTasks as $t): ?>
    <li class="<?= $t->done ? "done" : "" ?>">
      <span class="task-title">
        <?= $t->priority === "important" ? "🔥 " : "" ?><?= htmlspecialchars($t->title) ?>
      </span>
      <span class="actions">
        <a href="?toggle=<?= $t->id ?>&filter=<?= urlencode($filterMode) ?>">✓</a>
        <a href="?delete=<?= $t->id ?>&filter=<?= urlencode($filterMode) ?>">✖</a>
      </span>
      <!-- Пункт 4: Дата создания -->
      <span class="task-date"><?= htmlspecialchars($t->createdAt) ?></span>
    </li>
  <?php endforeach; ?>
  </ul>

  <?php if (count($visibleTasks) === 0): ?>
    <p>Задач в этом списке нет.</p>
  <?php endif; ?>

</body>
</html>
