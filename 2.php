<?php

class GameCharacter
{
    const MAX_HP = 100;
    const MIN_DAMAGE = 5;
    const MAX_DAMAGE = 25;

    private $name;
    private $hp;
    private $level;
    private $log = [];

    public function __construct($name)
    {
        $this->name = $name;
        $this->hp = self::MAX_HP;
        $this->level = 1;
        $this->log[] = "Персонаж {$this->name} создан";
    }

    public function takeDamage($dmg)
    {
        $old = $this->hp;
        $this->hp = max(0, $this->hp - $dmg);
        $this->log[] = "Получен урон {$dmg}: HP {$old} → {$this->hp}";
    }

    public function heal($amount)
    {
        $old = $this->hp;
        $this->hp = min(self::MAX_HP, $this->hp + $amount);
        $this->log[] = "Лечение +{$amount}: HP {$old} → {$this->hp}";
    }

    public function levelUp()
    {
        $this->level++;
        $this->log[] = "Уровень повышен до {$this->level}";
    }

    public function __toString()
    {
        return "Герой {$this->name}: HP {$this->hp}/" . self::MAX_HP . ", уровень {$this->level}";
    }

    public function __call($name, $args)
    {
        if (str_starts_with($name, "attackWith")) {
            $weapon = substr($name, 10);              
            $damage = rand(self::MIN_DAMAGE, self::MAX_DAMAGE);
            $target = $args[0] ?? "неизвестный противник";
            $this->log[] = "Атака оружием {$weapon}: урон {$damage} по {$target}";
            return $damage;
        }
        return "Такой способности нет";
    }

    public function printLog()
    {
        echo "<ol>\n";
        foreach ($this->log as $entry) {
            echo "<li>{$entry}</li>\n";
        }
        echo "</ol>\n";
    }
}


$hero = new GameCharacter("Артур");

$hero->attackWithSword("гоблин");      
$hero->attackWithBow("скелет");
$hero->attackWithAxe("орк");

$hero->takeDamage(30);                 
$hero->heal(15);                       
$hero->levelUp();                      

echo $hero . "\n";                     
$hero->printLog();

// несуществующий метод — проверка __call для «других» способностей
echo $hero->fly() . "\n";              