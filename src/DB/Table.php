<?php

namespace Jostar\Php\DB;

class Table
{
    protected string $path;
    protected string $name;
    protected array $data = [];
    protected bool $loaded = false;

    // Query-Builder intern
    protected array $wheres = [];
    protected ?string $orderBy = null;
    protected string $orderDir = 'asc';
    protected ?int $limit = null;
    protected ?array $selected = null;
    protected array $with = [];
    protected ?string $modelClass = null;

    public function __construct(string $folder, string $name)
    {
        $this->name = $name;
        $this->path = $folder . DIRECTORY_SEPARATOR . $name . '.json';
    }

    // ---------------------------------------------------------------------
    // 🧠 Daten laden / speichern
    // ---------------------------------------------------------------------
    protected function load(): void
    {
        if ($this->loaded) return;
        if (file_exists($this->path)) {
            $json = file_get_contents($this->path);
            $this->data = json_decode($json, true) ?: [];
        } else {
            $this->data = [];
        }
        if ($this->modelClass && ($this->modelClass::$appends ?? false)) {
            foreach ($this->data as &$row) {
                $model = new $this->modelClass($row);
                foreach ($model::$appends as $append) {
                    // get camelCaps
                    $getter = 'get' . implode('', array_map('ucfirst', explode('_', $append)));
                    if (method_exists($model, $getter)) {
                        $row[$append] = $model->$getter();
                    }
                }
            }
        }
        $this->loaded = true;
    }

    protected function save(): void
    {
        // Datei-Lock optional (nicht nötig, siehe Kommentar)
        // $fp = fopen($this->path, 'w');
        // if (flock($fp, LOCK_EX)) {
        //     fwrite($fp, json_encode($this->data, JSON_PRETTY_PRINT));
        //     flock($fp, LOCK_UN);
        //     fclose($fp);
        // }
        file_put_contents($this->path, json_encode($this->data, JSON_PRETTY_PRINT));
    }

    // ---------------------------------------------------------------------
    // 🔍 CRUD Basisfunktionen
    // ---------------------------------------------------------------------

    public function all(): array
    {
        return $this->resetQuery()->get();
    }

    public function find(int|string $id): ?array
    {
        return $this->where('id', $id)->first();
    }

    public function insert(array $row): array
    {
        $this->load();
        if (!isset($row['id'])) {
            $maxId = max(array_column($this->data, 'id') ?: [0]);
            $row['id'] = $maxId + 1;
        }
        $this->data[] = $row;
        $this->save();
        return $row;
    }

    public function update(int|string $id, array $newData): bool
    {
        $this->load();
        foreach ($this->data as &$row) {
            if (($row['id'] ?? null) == $id) {
                $row = array_merge($row, $newData);
                $this->save();
                return true;
            }
        }
        return false;
    }

    public function delete(int|string $id): bool
    {
        $this->load();
        $countBefore = count($this->data);
        $this->data = array_values(array_filter($this->data, fn($r) => $r['id'] != $id));
        if (count($this->data) !== $countBefore) {
            $this->save();
            return true;
        }
        return false;
    }

    // ---------------------------------------------------------------------
    // 🧮 Query Builder
    // ---------------------------------------------------------------------

    public function where(string $column, string|int|float $operatorOrValue, mixed $value = null): self
    {
        if ($value === null) {
            $value = $operatorOrValue;
            $operator = '=';
        } else {
            $operator = $operatorOrValue;
        }

        $this->wheres[] = ['column' => $column, 'operator' => $operator, 'value' => $value];
        return $this;
    }

    public function orderBy(string $column, string $direction = 'asc'): self
    {
        $this->orderBy = $column;
        $this->orderDir = strtolower($direction) === 'desc' ? 'desc' : 'asc';
        return $this;
    }

    public function limit(int $limit): self
    {
        $this->limit = $limit;
        return $this;
    }

    public function select(array $columns): self
    {
        $this->selected = $columns;
        return $this;
    }

    public function pluck(string $column): array
    {
        return array_column($this->get(), $column);
    }

    public function setModel(string $modelClass): self
    {
        $this->modelClass = $modelClass;
        return $this;
    }

    public function with(string ...$relations): self
    {
        $this->with = array_merge($this->with, $relations);
        return $this;
    }

    // ---------------------------------------------------------------------
    // ▶️ Abfrage ausführen
    // ---------------------------------------------------------------------
    public function get(): array
    {
        $this->load();
        $result = $this->data;

        // WHERE
        foreach ($this->wheres as $w) {
            $result = array_values(array_filter($result, function ($row) use ($w) {
                $val = $row[$w['column']] ?? null;
                return match ($w['operator']) {
                    '=', '==' => $val == $w['value'],
                    '!=', '<>' => $val != $w['value'],
                    '>' => $val > $w['value'],
                    '>=' => $val >= $w['value'],
                    '<' => $val < $w['value'],
                    '<=' => $val <= $w['value'],
                    'in' => in_array($val, $w['value']),
                    'has', 'contains' => in_array($w['value'], $val),
                    default => false,
                };
            }));
        }

        // ORDER BY
        if ($this->orderBy !== null) {
            usort($result, function ($a, $b) {
                $col = $this->orderBy;
                $dir = $this->orderDir;
                return ($dir === 'asc')
                    ? ($a[$col] <=> $b[$col])
                    : ($b[$col] <=> $a[$col]);
            });
        }

        // LIMIT
        if ($this->limit !== null) {
            $result = array_slice($result, 0, $this->limit);
        }

        // SELECT
        if ($this->selected !== null) {
            // Map erstellen: newKey => oldKey
            $map = [];
            foreach ($this->selected as $key => $value) {
                if (is_int($key)) {
                    // numerischer Key → value als Spaltenname verwenden
                    $map[$value] = $value;
                } else {
                    // assoziativ: key = neuer Name, value = alter Name
                    $map[$key] = $value;
                }
            }

            $result = array_map(function ($row) use ($map) {
                $out = [];
                foreach ($map as $newKey => $oldKey) {
                    if (array_key_exists($oldKey, $row)) {
                        $out[$newKey] = $row[$oldKey];
                    }
                }
                return $out;
            }, $result);
        }

        // WITH (vereinfacht aus dem vorherigen Code)
        if (!empty($this->with) && $this->modelClass) {
            foreach ($result as &$row) {
                $model = new $this->modelClass($row);
                foreach ($this->with as $rel) {
                    if (method_exists($model, $rel)) {
                        $relationData = $model->$rel();
                        if (is_object($relationData)) $relationData = $relationData->get();
                        $row[$rel] = $relationData;
                    }
                }
            }
        }

        /*
        // Falls Model-Rückgabe gewünscht ist
        if ($this->modelClass) {
            $result = array_map(fn($row) => new $this->modelClass($row), $result);
        }
        */

        // Reset Query nach Ausführung
        $this->resetQuery();
        return $result;
    }

    public function first(): ?array
    {
        return $this->limit(1)->get()[0] ?? null;
    }

    protected function resetQuery(): self
    {
        $this->wheres = [];
        $this->orderBy = null;
        $this->orderDir = 'asc';
        $this->limit = null;
        $this->selected = null;
        $this->with = [];
        return $this;
    }

    // ---------------------------------------------------------------------
    // 🧰 Helper
    // ---------------------------------------------------------------------
    public function count(): int
    {
        return count($this->get());
    }

    public function exists(): bool
    {
        return $this->count() > 0;
    }

    public function deleteWhere(): int
    {
        $rows = $this->get();
        $deleted = 0;
        foreach ($rows as $r) {
            if (isset($r['id'])) {
                $this->delete($r['id']);
                $deleted++;
            }
        }
        return $deleted;
    }
}
