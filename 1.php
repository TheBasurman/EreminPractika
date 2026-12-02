<?php

class Book
{
    public $title;
    public $author;
    private $year;
    private $pages;

    public function __construct($title, $author, $year, $pages){
        $this->title = $title;
        $this->author = $author;
        
        if ($year < 1450 or $year > date("Y")) {
            $this->year = 0;
        }
        else {
            $this->year = $year;
        }

        $this->pages = $pages;
    }

    public function getInfo(){
        return "$this->title, автор: $this->author, $this->year г., $this->pages страниц";
    }
    
    public function isThick(){
        if($this->pages >= 500){
            echo " - Крупное издание \n";
            return true;
        }
    }
    
    public function getYear(){
        return $this->year;
    }
    
    public function setYear($year){
        $this->year = $year;
    }

}

$svo = new Book("Война и мир", "Л. Н. Толстой", 1869, 1225);
$pelmeni = new Book("Уральские пельмени", "Мясников", 2077, 134);
$odinC = new Book("1С", "контора 1С repack by Basurman", 2017, 922);


echo "{$svo->getInfo()}"; echo "{$svo->isThick()} \n ";

echo $svo->getYear() . "\n";

$svo->setYear(2006);

echo $svo->getYear() . "\n";

echo "{$pelmeni->getInfo()}"; echo "{$pelmeni->isThick()} \n ";

echo "{$odinC->getInfo()}"; echo "{$odinC->isThick()} \n ";

// echo date("Y");