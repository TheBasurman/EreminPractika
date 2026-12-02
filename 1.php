<?php

class Fraction
{
    private $numerator;
    private $denominator;

    const DEFAULT_DENOMINATOR = 1;

    public function __construct($numerator, $denominator)
    {
        $this->numerator = $numerator;

        if ($denominator == 0) {
            echo "Предупреждение: знаменатель 0, заменён на " . self::DEFAULT_DENOMINATOR . "\n";
            $this->denominator = self::DEFAULT_DENOMINATOR;
        } else {
            $this->denominator = $denominator;
        }
    }

    public function __toString()
    {
        return "{$this->numerator}/{$this->denominator}";
    }

    public function toDecimal()
    {
        return round($this->numerator / $this->denominator, 2);
    }

    public function __get($name)
    {
        switch ($name) {
            case "decimal":
                return $this->toDecimal();
            case "numerator":
                return $this->numerator;
            case "denominator":
                return $this->denominator;
            default:
                return "нет такого свойства";
        }
    }
}


$a = new Fraction(3, 4);
$b = new Fraction(10, 0);

echo $a . "\n";        
echo $b . "\n";        

echo $a->decimal . "\n";  
echo $b->decimal . "\n";  

echo $a->numerator . "\n";  
echo $a->color;             