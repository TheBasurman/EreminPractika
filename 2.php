<?php

class Product
{
    public $name;
    public $price;

    public function __construct($name, $price)
    {
        $this->name = $name;
        $this->price = $price;
    }
}

class Cart
{
    private $items = [];

    // статическое свойство: сколько корзин создано
    public static $totalCarts = 0;

    public function __construct()
    {
        self::$totalCarts++;
    }

    // тип Product в параметре — передать можно только объект Product
    public function addProduct(Product $p)
    {
        $this->items[] = $p;
    }

    public function getTotal()
    {
        $sum = 0;
        foreach ($this->items as $item) {
            $sum += $item->price;
        }
        return $sum;
    }

    public function getCount()
    {
        return count($this->items);
    }

    public function printReceipt()
    {
        $sum = $this->getTotal();
        $discount = 0;

        echo "ЧЕК\n";
        echo "-------------------\n";
        foreach ($this->items as $item) {
            echo "{$item->name} — {$item->price} руб.\n";
        }
        echo "-------------------\n";
        echo "Товаров: {$this->getCount()}\n";
        echo "Сумма: {$sum} руб.\n";

        if ($sum > 10000) {
            $discount = round($sum * 0.05, 2);
            $sum -= $discount;
            echo "Скидка 5%: −{$discount} руб.\n";
        }
        echo "Итого: {$sum} руб.\n";
    }
}

// --- Демонстрация ---
$cart = new Cart();

$cart->addProduct(new Product("Клавиатура", 3490));
$cart->addProduct(new Product("Мышь", 1590));
$cart->addProduct(new Product("Монитор", 18900));
$cart->addProduct(new Product("Коврик", 790));

$cart->printReceipt();

echo "\nВсего создано корзин: " . Cart::$totalCarts . "\n";

$rpp = new Cart();

$rpp->addProduct(new Product("Р", 1));
$rpp->addProduct(new Product("П", 2));
$rpp->addProduct(new Product("П", 999));

$rpp->printReceipt();

echo "\nВсего создано корзин: " . Cart::$totalCarts . "\n";