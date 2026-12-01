<?php

$rub = 15000; // сумма в рубляз

$usdRate = 92.5; // курс доллара

$eurRate = 99.8; // курс евро

$commission = 0.02; // комиссия

$usd = $rub / $usdRate; 
$usd = $usd - $usd * $commission;

$eur = $rub / $eurRate;
$eur = $eur - $eur * $commission;


echo "15000 руб. = $usd долларов или $eur евро с учетом комиссии.";

if ($usd <= 100){
    echo "Сумма в USD слишком мала для обмена.";
}
