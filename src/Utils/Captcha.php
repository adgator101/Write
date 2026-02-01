<?php

namespace Aaditya\Cms\Utils;

class Captcha
{
    public function generate()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $num1 = rand(1, 10);
        $num2 = rand(1, 10);
        
        $answer = $num1 + $num2;
        
        $_SESSION['captcha_answer'] = $answer;
        
        return "$num1 + $num2 = ?";
    }

    public static function check($input)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['captcha_answer'])) {
            return false;
        }

        return (int)$input === (int)$_SESSION['captcha_answer'];
    }
}

