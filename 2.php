<?php

$fizzBuzzCount = $fizzCount = $buzzCount = 0;

for ($i=0; $i <= 30; $i++) { 
    
    if ($i % 3 == 0 and $i % 5 == 0) {
        echo "FizzBuzz ";
        $fizzBuzzCount++;
    }

    elseif($i % 3 == 0){
        echo "Fizz ";
        $fizzCount++;
    }

    elseif($i % 5 == 0){
        echo "Buzz ";
        $buzzCount++;
    }

    else {
        echo "$i ";
    }

}

echo "\n--- Fizz = $fizzCount; Buzz = $buzzCount; FizzBuzz = $fizzBuzzCount";

