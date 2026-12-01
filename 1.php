<?php

$login = "basurmanov"; // никнейм моего акка в гитхабе
$symbols = ["!","#","$","%"];

$echo "логин: $login";

$pass = mb_strtoupper(mb_substr($login, 0, 3)) .  rand(100, 999) . $symbols[rand(0, count($symbols)-1)];

echo "текущая длина пароля: " . mb_strlen($pass) . "\n";

if(mb_strlen($pass) < 8){
	$pass = $pass . str_repeat("!", 8 - mb_strlen($pass));
}

echo "ваш новый пароль: $pass \n";
echo "длина нового пароля: " . mb_strlen($pass) . "\n";
echo mb_substr($pass, 0, 2) . str_repeat("*", mb_strlen($pass) - 2);