<?php

namespace Aaditya\Cms\Utils;

class Validator
{
    /**
     * Validate email format
     * @param string $email
     * @return bool
     */
    public static function validateEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate name (letters, spaces, hyphens only)
     * @param string $name
     * @return bool
     */
    public static function validateName(string $name): bool
    {
        return preg_match("/^[a-zA-Z\s\-]+$/", $name) === 1;
    }

    /**
     * Validate password strength (min 8 chars, at least 1 letter and 1 number)
     * @param string $password
     * @return bool
     */
    public static function validatePassword(string $password): bool
    {
        return strlen($password) >= 8 && 
               preg_match("/[a-zA-Z]/", $password) && 
               preg_match("/[0-9]/", $password);
    }

    /**
     * Sanitize string input and prevent XSS
     * @param string $input
     * @return string
     */
    public static function sanitizeString(string $input): string
    {
        return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
    }
}
