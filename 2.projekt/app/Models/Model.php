<?php

namespace App\Models;

use App\Database\Database;
use App\Interfaces\ModelInterface;

abstract class Model implements ModelInterface
{
    public int $id;

    protected $db;

    protected static $table;

    // default primary key column name (can be overridden in subclasses)
    protected static string $primaryKey = 'id';

    public function __construct(){
        $this->db = Database::getInstance();
    }

    function mapToModel(array $data): Model{
        $model = new static();      //Creates an instance of the current model
        foreach ($data as $key => $value){
            if (property_exists($model, $key)){
                $model-> $key = $value;
            }
        }
        return $model;
    }

    static function select(): string
    {
        return "SELECT `" . static::$table . "`.*, `" . static::$primaryKey . "` AS id FROM `" . static::$table . "` ";
    }

    static function orderBy($orderBy = []): string
    {
        if (empty($orderBy)) {
            return "";
        }

        $orderByClauses = [];

        //Extract 'orderBy' and 'direction' fields
        $fields = $orderBy['order_by'] ?? [];
        $directions = $orderBy['direction'] ?? [];

        foreach ($fields as $index => $field){
            //USe the corresponding direction of default to 'ASC'
            $direction = $directions[$index] ?? 'ASC';
            $orderByClauses[] = "$field $direction";
        }

        if (empty($orderByClauses)){
            return "";
        }

        return " ORDER BY " . implode(', ', $orderByClauses) . ";";
    }

    function find(int $id): ?static
    {
        $sql = self::select() . " WHERE `" . static::$primaryKey . "` = :id";

        $qryResult = $this->db->execSql($sql, ['id' => $id]);
        if(empty($qryResult)){
            return null;
        }

        return $this->mapToModel(($qryResult[0]));
    }

    function all($orderBy = []): array
    {
        $sql = self::select();

        $sql.= self::orderBy($orderBy);

        $qryResults = $this->db->execSql($sql);

        if(empty($qryResults)){
            return [];
        }

        $results = [];
        foreach ($qryResults as $row){
            $results[] = $this->mapToModel($row);
        }

        return $results;
    }

    function delete()
    {
        $sql = "DELETE FROM `" . static::$table . "`  WHERE `" . static::$primaryKey . "` = :id";
        return $this->db->execSql($sql, ['id' => $this->id]);
    }
    
    public function create()
    {
        $columnsList = static::$columns;
        if (empty($columnsList)) {
            $props = array_keys(get_object_vars($this));
            $columnsList = array_filter($props, fn($k) => !in_array($k, ['id','db']));
        }

        $values = [];
        foreach ($columnsList as $col) {
            $values[$col] = $this->$col ?? null;
        }

        $columns = implode(', ', array_map(fn($c) => "`$c`", $columnsList));
        $placeholders = implode(', ', array_map(fn($c) => ":$c", $columnsList));

        $sql = "INSERT INTO `" . static::$table . "` ($columns) VALUES ($placeholders)";

        $this->db->execSql($sql, $values);

        // return last insert id (string) or 0/'' if none
        return (int)$this->db->getPdo()->lastInsertId();
    }
 
public function update(): bool
{
    $pkColumn = static::$primaryKey ?? 'id';
    $pkValue = $this->{$pkColumn} ?? $this->id ?? null;
    if ($pkValue === null) {
        return false;
    }

    $columns = static::$columns ?? [];
    if (empty($columns)) {
        return false;
    }

    $sets = [];
    $params = [];
    foreach ($columns as $col) {
        // skip primary key if accidentally included
        if ($col === $pkColumn) continue;
        $sets[] = "`$col` = :$col";
        // use null for unset properties
        $params[$col] = $this->{$col} ?? null;
    }

    if (empty($sets)) {
        return true; // nothing to update
    }

    $sql = "UPDATE `" . static::$table . "` SET " . implode(', ', $sets) . " WHERE `$pkColumn` = :_pk";
    $params['_pk'] = $pkValue;

    try {
        $stmt = $this->db->getPdo()->prepare($sql);
        $ok = $stmt->execute($params);
        return $ok === true;
    } catch (\Throwable $e) {
        // optional: log DB error for debugging
        @file_put_contents(__DIR__ . '/../../runtime/update_debug.log',
            date('c') . " Model::update exception: " . $e->getMessage() . "\n", FILE_APPEND);
        return false;
    }
}
}