<?php
$submitted = $_SERVER['REQUEST_METHOD'] === 'POST';

$errors = [];
$name = $age = $lang = '';
$ok = false;

if ($submitted) {
    $name = trim($_POST['name'] ?? '');
    $age  = (int)($_POST['age'] ?? '');
    $lang = $_POST['lang'] ?? '';

    if ($name === '') {
        $errors[] = 'Заполните ФИО.';
    }
    if ($age < 14) {
        $errors[] = 'Возраст должен быть указан и не меньше 14.';
    }
    if (!isset($_POST['agree'])) {
        $errors[] = 'Без согласия анкета не принимается.';
    }

    $ok = empty($errors) && $lang !== '';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Анкета абитуриента</title>
</head>
<body>

<?php if (!$ok): ?>
<form method="POST">
    <p>ФИО: <input type="text" name="name" value="<?= htmlspecialchars($name) ?>"></p>
    <p>Возраст: <input type="number" name="age" value="<?= htmlspecialchars($age ?: '') ?>"></p>
    <p>Любимый язык программирования:
        <select name="lang">
            <option value="">— выберите —</option>
            <option value="PHP"        <?= $lang === 'PHP' ? 'selected' : '' ?>>PHP</option>
            <option value="Python"    <?= $lang === 'Python' ? 'selected' : '' ?>>Python</option>
            <option value="JavaScript"><?= $lang === 'JavaScript' ? 'selected' : '' ?>>JavaScript</option>
            <option value="C++"       <?= $lang === 'C++' ? 'selected' : '' ?>>C++</option>
        </select>
    </p>
    <p><label><input type="checkbox" name="agree"> Согласен на обработку данных</label></p>
    <button type="submit">Отправить</button>
</form>
<?php endif; ?>

<?php if ($submitted): ?>
    <?php foreach ($errors as $e): ?>
        <p style="color:red"><?= htmlspecialchars($e) ?></p>
    <?php endforeach; ?>
<?php endif; ?>

<?php if ($ok): ?>
    <h2>Анкета принята!</h2>
    <p>Имя: <?= htmlspecialchars($name) ?></p>
    <p>Возраст: <?= htmlspecialchars($age) ?></p>
    <p>Любимый язык: <?= htmlspecialchars($lang) ?></p>
    <?php if ($lang === 'PHP'): ?>
        <p>Отличный выбор!</p>
    <?php endif; ?>
<?php endif; ?>

</body>
</html>