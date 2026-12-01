<?php

$data = "молоко:80, хлеб:45, сыр:320, яблоки:150, кофе:540";

$names = [];
$prices = [];

foreach (explode(",", $data) as $item) {
    $parts = explode(":", trim($item));
    $names[] = $parts[0];
    $prices[] = (int)$parts[1];
}

function formatPrice($p) {
    return $p . " руб.";
}

$total = array_sum($prices);                    
$maxPrice = max($prices);                       
$minPrice = min($prices);                       
$avg = round($total / count($prices));          

$maxName = $names[array_search($maxPrice, $prices)];   
$minName = $names[array_search($minPrice, $prices)];   

sort($names);

echo "Общая сумма: " . formatPrice($total) . "\n";
echo "Самый дорогой: $maxName - " . formatPrice($maxPrice) . "\n";
echo "Самый дешёвый: $minName - " . formatPrice($minPrice) . "\n";
echo "Средняя цена: " . formatPrice($avg) . "\n";
echo "Товары по алфавиту: " . implode(", ", $names) . "\n";