<?php
$n = null;
if (isset($_GET['n'])) {
    $n = (int)$_GET['n'];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Таблица умножения</title>
</head>
<body>

<form method="GET">
    <select name="n">
        <?php for ($i = 2; $i <= 9; $i++): ?>
            <option value="<?= $i ?>" <?= $n === $i ? 'selected' : '' ?>><?= $i ?></option>
        <?php endfor; ?>
    </select>
    <button type="submit">Показать</button>
</form>

<?php if ($n === null): ?>
    <p>Выберите число и нажмите «Показать».</p>
<?php else: ?>
    <h2>Таблица умножения на <?= $n ?></h2>
    <table border="1">
        <?php for ($i = 1; $i <= 10; $i++):
            $res = $n * $i;
            $bg = $res % 2 == 0 ? ' style="background:#ffe9d2"' : '';
        ?>
            <tr<?= $bg ?>>
                <td><?= $n ?> × <?= $i ?></td>
                <td><?= $res ?></td>
            </tr>
        <?php endfor; ?>
    </table>
<?php endif; ?>

</body>
</html>