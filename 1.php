<?php

abstract class Animal
{
    protected $name;

    public function __construct($name)
    {
        $this->name = $name;
    }

    abstract public function makeSound();

    public function introduce()
    {
        echo "Меня зовут {$this->name}, и я говорю: " . $this->makeSound() . "\n";
    }
}

interface Pet
{
    public function play();
}

class Dog extends Animal implements Pet
{
    public function makeSound()
    {
        return "Гав!";
    }

    public function play()
    {
        echo "{$this->name} приносит палку.\n";
    }
}

class Cat extends Animal implements Pet
{
    public function makeSound()
    {
        return "Мяу!";
    }

    public function play()
    {
        echo "{$this->name} гоняется за клубком.\n";
    }
}

class Cow extends Animal
{
    public function makeSound()
    {
        return "Му-у!";
    }
}


$animals = [
    new Dog("Шарик"),
    new Cat("Мурка"),
    new Cow("Бурёнка"),
];


foreach ($animals as $animal) {
    $animal->introduce();
}


foreach ($animals as $animal) {
    if ($animal instanceof Pet) {
        $animal->play();
    }
}