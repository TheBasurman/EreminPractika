<?php
// Трейт: "у объекта есть дата создания". Подключим и к Post, и к Comment.
trait Timestampable {
    public $createdAt;

    public function initTimestamp() {
        $this->createdAt = date("d.m.Y H:i");
    }
}

// Контракт: всё, что выводится на странице, обязано иметь render()
interface Renderable {
    public function render();
}

class User {
    public $name;

    public function __construct($name) {
        $trimmed = trim((string)$name);
        $this->name = $trimmed !== "" ? $trimmed : "Гость";
    }

    public function getRole() { return "Автор"; }
    public function canDelete() { return false; }
}

class Admin extends User {
    public function getRole() { return "Администратор"; }
    public function canDelete() { return true; }
}

class Comment implements Renderable {
    use Timestampable;

    public $author;
    public $text;

    public function __construct($author, $text) {
        $this->author = $author;
        $this->text   = $text;
        $this->initTimestamp();
    }

    public function render() {
        $a = htmlspecialchars($this->author);
        $t = nl2br(htmlspecialchars($this->text));
        return "<div class='comment'><b>$a</b> "
             . "<small>({$this->createdAt})</small><br>$t</div>";
    }
}

class Post implements Renderable {
    use Timestampable;

    public $id;
    public $author;
    public $title;
    public $text;
    public $likes = 0;
    private $comments = [];   // массив объектов Comment

    public function __construct($id, $author, $title, $text, $likes = 0) {
        $this->id     = (int)$id;
        $this->author = $author;
        $this->title  = $title;
        $this->text   = $text;
        $this->likes  = (int)$likes;
        $this->initTimestamp();
    }

    public function like() {
        $this->likes++;
    }

    public function addComment(Comment $c) {
        $this->comments[] = $c;
    }

    public function getComments() {
        return $this->comments;
    }

    public function commentsCount() {
        return count($this->comments);
    }

    public function render(bool $full = false) {
        $t = htmlspecialchars($this->title);
        $a = htmlspecialchars($this->author);

        $titleHtml = $full
            ? "<h2>$t</h2>"
            : "<h2><a href='?post={$this->id}'>$t</a></h2>";

        if ($full) {
            $bodyText = nl2br(htmlspecialchars($this->text));
        } else {
            $isLong = mb_strlen($this->text) > 120;
            $excerpt = mb_substr($this->text, 0, 120);
            $bodyText = nl2br(htmlspecialchars($excerpt)) . ($isLong ? "..." : "");
        }

        $html  = "<div class='post'>{$titleHtml}";
        $html .= "<small>$a • {$this->createdAt} • "
               . "комментариев: {$this->commentsCount()}</small>";
        $html .= "<p>{$bodyText}</p>";

        if (!$full) {
            $html .= "<div><a href='?post={$this->id}'>Читать далее</a></div>";
        }

        $html .= "</div>";
        return $html;
    }
}

class Blog {
    private $posts = [];
    private $file = "blog.json";

    public function addPost(Post $p) {
        // новые посты — в начало списка
        array_unshift($this->posts, $p);
    }

    public function all() { return $this->posts; }

    public function nextId() {
        $max = 0;
        foreach ($this->posts as $p) {
            if ($p->id > $max) $max = $p->id;
        }
        return $max + 1;
    }

    public function findPost($id) {
        foreach ($this->posts as $p) {
            if ($p->id === (int)$id) return $p;
        }
        return null;
    }

    public function removePost($id) {
        $this->posts = array_values(array_filter(
            $this->posts, fn($p) => $p->id !== (int)$id
        ));
    }

    public function save() {
        $data = [];
        foreach ($this->posts as $p) {
            $comments = [];
            foreach ($p->getComments() as $c) {
                $comments[] = [
                    "author"    => $c->author,
                    "text"      => $c->text,
                    "createdAt" => $c->createdAt,
                ];
            }
            $data[] = [
                "id"        => $p->id,
                "author"    => $p->author,
                "title"     => $p->title,
                "text"      => $p->text,
                "likes"     => $p->likes,
                "createdAt" => $p->createdAt,
                "comments"  => $comments,
            ];
        }
        file_put_contents(
            $this->file,
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        );
    }

    public function load() {
        if (!file_exists($this->file)) return;
        $data = json_decode(file_get_contents($this->file), true);
        $this->posts = [];
        foreach ($data ?? [] as $a) {
            $p = new Post(
                $a["id"],
                $a["author"],
                $a["title"],
                $a["text"],
                $a["likes"] ?? 0
            );
            $p->createdAt = $a["createdAt"];   // восстанавливаем дату
            foreach ($a["comments"] ?? [] as $ca) {
                $c = new Comment($ca["author"], $ca["text"]);
                $c->createdAt = $ca["createdAt"];
                $p->addComment($c);
            }
            $this->posts[] = $p;
        }
    }
}

$blog = new Blog();
$blog->load();

$isAdmin = ($_GET["role"] ?? "") === "admin";
$roleSuffix = $isAdmin ? "?role=admin" : "";

// имя из формы (если не передано — "Гость" для обычного пользователя или "Админ" для админа)
$defaultName = $isAdmin ? "Админ" : "Гость";
$inputName = $_POST["name"] ?? $defaultName;
$user = $isAdmin ? new Admin($inputName) : new User($inputName);

// лайк посту
if (isset($_GET["like"])) {
    $post = $blog->findPost((int)$_GET["like"]);
    if ($post) {
        $post->like();
        $blog->save();
    }
    $redirect = isset($_GET["post"])
        ? "index.php?post=" . (int)$_GET["post"] . ($isAdmin ? "&role=admin" : "")
        : "index.php" . $roleSuffix;
    header("Location: " . $redirect);
    exit;
}

// новый пост
if (isset($_POST["title"], $_POST["text"])) {
    if (trim($_POST["title"]) !== "" && trim($_POST["text"]) !== "") {
        $blog->addPost(new Post(
            $blog->nextId(),
            $user->name,
            trim($_POST["title"]),
            trim($_POST["text"])
        ));
        $blog->save();
    }
    header("Location: index.php" . $roleSuffix);
    exit;
}

// новый комментарий к посту
if (isset($_POST["comment_text"], $_POST["post_id"])) {
    $postId = (int)$_POST["post_id"];
    $post = $blog->findPost($postId);
    if ($post && trim($_POST["comment_text"]) !== "") {
        $post->addComment(new Comment($user->name, trim($_POST["comment_text"])));
        $blog->save();
    }
    $redirect = isset($_GET["post"])
        ? "index.php?post=" . $postId . ($isAdmin ? "&role=admin" : "")
        : "index.php" . $roleSuffix;
    header("Location: " . $redirect);
    exit;
}

// удаление поста — ТОЛЬКО администратор
if (isset($_GET["delete"]) && $user->canDelete()) {
    $blog->removePost((int)$_GET["delete"]);
    $blog->save();
    header("Location: index.php?role=admin");
    exit;
}

$isSinglePost = isset($_GET["post"]);
if ($isSinglePost) {
    $single = $blog->findPost((int)$_GET["post"]);
    $postsToShow = $single ? [$single] : [];
} else {
    $postsToShow = $blog->all();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Мини-блог</title>
  <style>
    body { font-family: sans-serif; max-width: 700px; margin: 30px auto; }
    .post { border: 1px solid #ddd; border-radius: 10px; padding: 12px 18px; margin: 14px 0; }
    .post h2 a { text-decoration: none; color: inherit; }
    .comment { background: #f6f0e7; border-radius: 8px; padding: 8px 12px; margin: 6px 0; }
    form { background: #fbeee0; padding: 12px; border-radius: 8px; margin: 10px 0; }
    textarea, input[type=text] { width: 95%; margin: 4px 0; }
    .post-actions { margin: 8px 0 12px; display: flex; gap: 14px; align-items: center; }
  </style>
</head>
<body>
  <h1>Мини-блог</h1>
  <p>Вы вошли как: <b><?= htmlspecialchars($user->name) ?></b> (<?= $user->getRole() ?>)
    | <a href="?role=admin">войти как админ</a>
    | <a href="./">войти как автор</a></p>

  <?php if ($isSinglePost): ?>
    <p><a href="index.php<?= $roleSuffix ?>">← Вернуться ко всем постам</a></p>
  <?php else: ?>
    <form method="post">
      <b>Новый пост</b><br>
      <input type="text" name="name" placeholder="Ваше имя"
             value="<?= htmlspecialchars($isAdmin ? "Админ" : "") ?>"><br>
      <input type="text" name="title" placeholder="Заголовок" required><br>
      <textarea name="text" rows="3" placeholder="Текст поста" required></textarea><br>
      <button>Опубликовать</button>
    </form>
  <?php endif; ?>

  <?php if ($isSinglePost && empty($postsToShow)): ?>
    <p>Пост не найден.</p>
  <?php endif; ?>

  <?php foreach ($postsToShow as $post): ?>
    <?= $post->render($isSinglePost) ?>

    <div class="post-actions">
      <?php
        $likeUrl = "?like=" . $post->id
          . ($isSinglePost ? "&post=" . $post->id : "")
          . ($isAdmin ? "&role=admin" : "");
      ?>
      <a href="<?= $likeUrl ?>">❤ <?= $post->likes ?></a>

      <?php if ($user->canDelete()): ?>
        <a href="?role=admin&delete=<?= $post->id ?>">🗑 Удалить пост</a>
      <?php endif; ?>
    </div>

    <?php foreach ($post->getComments() as $c): ?>
      <?= $c->render() ?>
    <?php endforeach; ?>

    <form method="post">
      <input type="hidden" name="post_id" value="<?= $post->id ?>">
      <input type="text" name="name" placeholder="Ваше имя"
             value="<?= htmlspecialchars($isAdmin ? "Админ" : "") ?>"><br>
      <input type="text" name="comment_text" placeholder="Ваш комментарий..." required>
      <button>Отправить</button>
    </form>
  <?php endforeach; ?>
</body>
</html>