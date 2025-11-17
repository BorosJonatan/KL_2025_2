<?php

namespace App\Views;

class Display
{

    static function message($message, $type = null)
    {
        $class = $type ? " class='$type'" : "";
        echo "<div{$class}>$message</div>";
    }
    

}