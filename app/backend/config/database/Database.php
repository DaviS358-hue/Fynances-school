<?php

class Database
{
    private static PDO $conn;

    public static function getConnection(): PDO
    {
        if (!isset(self::$conn)) {
            try {
                self::$conn = new PDO("mysql:host=" . HOST . ";dbname=" . DATABASE, USERNAME, PASSWORD);
                self::$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            } catch (PDOException $e) {
                error_log("Database connection error: " . $e->getMessage());
                throw new ExceptionDatabase("Database connection error: " . $e->getMessage());
            }
        }
        return self::$conn;
    }
}