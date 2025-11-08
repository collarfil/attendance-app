<?php

namespace App\Helpers;

class JsonSanitizer
{
    /**
     * Recursively sanitizes data to ensure all strings are valid UTF-8,
     * preventing "Malformed UTF-8 characters" errors during JSON encoding.
     *
     * @param mixed $data The data (array, string, or object) to sanitize.
     * @return mixed The sanitized data.
     */
    public static function sanitize($data)
    {
        if (is_array($data)) {
            // Apply sanitation recursively to all array elements
            return array_map([self::class, 'sanitize'], $data);
        }

        if (is_object($data)) {
            // Convert object properties to an array, sanitize, then convert back to object
            $data = (array)$data;
            return (object)array_map([self::class, 'sanitize'], $data);
        }

        if (is_string($data)) {
            // Use mb_convert_encoding to force conversion to UTF-8,
            // replacing any characters that cannot be mapped with '?'
            // The '?' replacement is the key to preventing the error.
            return mb_convert_encoding($data, 'UTF-8', 'UTF-8');
        }

        // Return all other data types (integers, booleans, null) unchanged
        return $data;
    }
}
