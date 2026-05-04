<?php

namespace Jostar\Php\DB;

use Jostar\Php\DB;

abstract class Model
{
    protected static string $table;
    protected static ?JsonDB $db = null;
    protected array $data = [];

    public function __construct(array $data = [])
    {
        $this->data = $data;
    }

    public static function setDB(string $folder): void
    {
        static::$db = new JsonDB($folder);
    }

    protected static function table(): Table
    {
        return DB::table(static::$table)->setModel(static::class);
    }

    // ---------------- QueryBuilder-Passthrough ----------------
    public static function where(...$args): Table { return static::table()->where(...$args); }
    public static function orderBy(...$args): Table { return static::table()->orderBy(...$args); }
    public static function limit(...$args): Table { return static::table()->limit(...$args); }
    public static function select(...$args): Table { return static::table()->select(...$args); }
    public static function with(...$args): Table { return static::table()->with(...$args); }

    // ---------------- CRUD Shortcuts ----------------
    public static function all(): array { return static::table()->all(); }
    public static function first(): array { return static::table()->first(); }
    public static function find($id): ?array { return static::table()->find($id); }
    public static function insert(array $data): array { return static::table()->insert($data); }
    public static function update($id, array $data): bool { return static::table()->update($id, $data); }
    public static function delete($id): bool { return static::table()->delete($id); }

    public function getData(string $key): mixed { return $this->data[$key] ?? null; }

    protected function hasMany(string $relatedClass, string $foreignKey, string $localKey = 'id'): Table
    {
        return $relatedClass::where($foreignKey, $this->getData($localKey));
    }

    protected function belongsTo(string $relatedClass, string $foreignKey, string $ownerKey = 'id'): ?array
    {
        return $relatedClass::where($ownerKey, $this->getData($foreignKey))->first();
    }
}
