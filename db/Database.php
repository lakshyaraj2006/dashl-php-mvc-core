<?php

namespace dashl\phpmvc\db;

use dashl\phpmvc\Application;

class Database
{
    public \PDO $pdo;

    public function __construct(array $config)
    {
        $dsn = $config['dsn'] ?? '';
        $user = $config['user'] ?? '';
        $password = $config['password'] ?? '';
        $this->pdo = new \PDO($dsn, $user, $password);
        $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
    }

    public function applyMigrations(): void
    {
        $this->createTableMigrations();
        $appliedMigrations = $this->getAppliedMigrations();

        $files = scandir(Application::$ROOT_DIR.'/migrations');
        $toApplyMigrations = array_diff($files, $appliedMigrations, ['.', '..']);
        $newMigrations = [];

        foreach ($toApplyMigrations as $migration) {
            if (!str_ends_with($migration, '.php')) {
                continue;
            }

            require_once Application::$ROOT_DIR . '/migrations/' . $migration;

            $className = 'app\\migrations\\' . pathinfo($migration, PATHINFO_FILENAME);
            $instance = new $className();

            $this->log("Applying migration $migration");

            $instance->up();

            $this->log("Applied migration $migration");

            $newMigrations[] = $migration;
        }

        if (!empty($newMigrations)) {
            $this->saveMigrations($newMigrations);
        } else {
            $this->log("All migrations are applied");
        }
    }

    public function createTableMigrations(): void
    {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS migrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    migration VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=INNODB;");
    }

    private function getAppliedMigrations(): array
    {
        $statement = $this->pdo->prepare("SELECT migration FROM migrations");
        $statement->execute();

        return $statement->fetchAll(\PDO::FETCH_COLUMN);
    }

    private function saveMigrations(array $migrations): void
    {
        $statement = $this->pdo->prepare(
            "INSERT INTO migrations (migration) VALUES (?)"
        );

        foreach ($migrations as $migration) {
            $statement->execute([$migration]);
        }
    }

    public function prepare(string $sql): false|\PDOStatement
    {
        return $this->pdo->prepare($sql);
    }

    protected function log(string $message): void
    {
        echo '['.date('Y-m-d H:i:s').'] - ' . $message . PHP_EOL;
    }
}

?>