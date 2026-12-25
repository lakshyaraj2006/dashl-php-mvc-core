<?php

namespace dashl\phpmvc\db;

use dashl\phpmvc\Application;
use dashl\phpmvc\Model;

abstract class DbModel extends Model
{
    abstract public static function tableName(): string;

    abstract public static function attributes(): array;

    abstract public static function primaryKey(): string;

    public function save()
    {
        $tableName = $this->tableName();
        $attributes = $this->attributes();
        $params = array_map(fn($attr) => ":$attr", $attributes);
        $statement = self::prepare("INSERT INTO $tableName (".implode(',', $attributes).") VALUES (".implode(",", $params).")");

        foreach ($attributes as $attribute) {
            $value = $this->{$attribute};
            if ($value instanceof \BackedEnum) $value = $value->value;
            $statement->bindValue(":$attribute", $value);
        }

        $statement->execute();
        return true;
    }

    public static function findOne($where): DbModel | null
    {
        $tableName = static::tableName();
        $attributes = array_keys($where);
        $sql = implode("AND ", array_map(fn($attr) => "$attr = :$attr", $attributes));
        $statement = self::prepare("SELECT * FROM $tableName WHERE $sql");

        foreach ($where as $key => $item) {
            $statement->bindValue(":$key", $item);
        }

        $statement->execute();
        return $statement->fetchObject(static::class);
    }

    public static function prepare(string $sql)
    {
        return Application::$app->db->pdo->prepare($sql);
    }
}