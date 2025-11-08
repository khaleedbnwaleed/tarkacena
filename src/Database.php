<?php
declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $connection = null;

    public static function initialize(): void
    {
        $pdo = self::getConnection();
        self::applyMigrations($pdo);
        self::seedAdmin($pdo);
    }

    public static function getConnection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $dsn = 'sqlite:' . DB_PATH;

        try {
            $pdo = new PDO($dsn);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->exec('PRAGMA foreign_keys = ON');
        } catch (PDOException $exception) {
            throw new PDOException('Database connection failed: ' . $exception->getMessage(), (int)$exception->getCode());
        }

        self::$connection = $pdo;

        return $pdo;
    }

    private static function applyMigrations(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS admins (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS students (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                student_id TEXT NOT NULL UNIQUE,
                full_name TEXT NOT NULL,
                email TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS sessions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                session_date TEXT NOT NULL,
                location TEXT,
                qr_token TEXT NOT NULL UNIQUE,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS attendance (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                session_id INTEGER NOT NULL,
                student_id INTEGER NOT NULL,
                check_in_time TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE(session_id, student_id),
                FOREIGN KEY(session_id) REFERENCES sessions(id) ON DELETE CASCADE,
                FOREIGN KEY(student_id) REFERENCES students(id) ON DELETE CASCADE
            )'
        );
    }

    private static function seedAdmin(PDO $pdo): void
    {
        $stmt = $pdo->query('SELECT COUNT(*) AS count FROM admins');
        $count = (int)($stmt->fetch()['count'] ?? 0);

        if ($count === 0) {
            $passwordHash = password_hash('admin123', PASSWORD_DEFAULT);
            $insert = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (:username, :password)');
            $insert->execute([
                ':username' => 'admin',
                ':password' => $passwordHash,
            ]);
        }
    }
}
