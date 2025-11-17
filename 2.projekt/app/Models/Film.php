<?php

namespace App\Models;

class Film extends Model
{
    public string|null $name = null;

    protected static $table = 'films';

    // DB primary key column for this model
    protected static string $primaryKey = 'film_id';

    // list of actual DB columns for safe create/update
    protected static array $columns = [
        'name','studio','director_id','category_id','age_restr','lang','subtitle','text', 'picts', 'rating'
    ];

    public int|null $age_restr = null;
    public string|null $studio = null;
    public int|null $director_id = null;
    public int|null $category_id = null;
    public string|null $lang = null;
    public bool|null $subtitle = null;
    public string|null $text = null;
    public string|null $picts = null;
    public float|null $rating = null;


    // derived/display properties (won't be saved)
    public ?string $director_name = null;
    public ?string $category_name = null;
    public ?string $actors = null; // comma separated actor names

    public function __construct(?string $name = null, ?string $picts = null, ?string $age_restr = null, ?float $rating = null,  ?string $studio = null, ?string $director_id = null, ?string $category_id = null, ?string $lang = null,?string $subtitle = null, ?string $text = null)
    {
        parent::__construct();
        if($name){
            $this->name = $name;
        }
        if($age_restr){
            $this->age_restr = $age_restr;
        }
        if($studio){
            $this->studio = $studio;
        }
        if($director_id){
            $this->director_id = $director_id;
        }
        if($category_id){
            $this->category_id = $category_id;
        }
        if($lang){
            $this->lang = $lang;
        }
        if($subtitle !== null){
            $this->subtitle = (bool)$subtitle;
        }
        if($text){
            $this->text = $text;
        }
        if($picts){
            $this->picts = $picts;
        }
        if($rating){
            $this->rating = $rating;
        }
    }

    /**
     * Return all films with director name and comma-separated actors.
     */
        public function allWithRelations($orderBy = [], array $filters = []): array
    {
        $orderSql = '';
        if (!empty($orderBy)) {
            $fields = $orderBy['order_by'] ?? [];
            $directions = $orderBy['direction'] ?? [];
            $parts = [];
            foreach ($fields as $i => $f) {
                $dir = strtoupper($directions[$i] ?? 'ASC');
                $parts[] = "f.`$f` $dir";
            }
            if (!empty($parts)) $orderSql = ' ORDER BY ' . implode(', ', $parts);
        }

        // build optional WHERE clauses and params
        $where = [];
        $params = [];

        if (!empty($filters['studio'])) {
            $where[] = 'f.studio LIKE :studio';
            $params['studio'] = '%' . $filters['studio'] . '%';
        }

        if (!empty($filters['actor'])) {
            $where[] = 'EXISTS (
                SELECT 1 FROM film_actor fa2
                JOIN actors a2 ON fa2.actor_id = a2.actor_id
                WHERE fa2.film_id = f.film_id AND a2.name LIKE :actor
            )';
            $params['actor'] = '%' . $filters['actor'] . '%';
        }

        if (isset($filters['category'])) {
            if (is_numeric($filters['category'])) {
                $where[] = 'f.category_id = :category_id';
                $params['category_id'] = (int)$filters['category'];
            } else {
                $where[] = 'c.name LIKE :category_name';
                $params['category_name'] = '%' . $filters['category'] . '%';
            }
        }

        $whereSql = '';
        if (!empty($where)) {
            $whereSql = ' WHERE ' . implode(' AND ', $where);
        }

        $sql = "SELECT f.*, f.`" . static::$primaryKey . "` AS id,
                       d.name AS director_name,
                       c.name AS category_name,
                       GROUP_CONCAT(a.name SEPARATOR ', ') AS actors
                FROM `" . static::$table . "` f
                LEFT JOIN directors d ON f.director_id = d.director_id
                LEFT JOIN categories c ON f.category_id = c.category_id
                LEFT JOIN film_actor fa ON f.film_id = fa.film_id
                LEFT JOIN actors a ON fa.actor_id = a.actor_id
                {$whereSql}
                GROUP BY f.film_id" . $orderSql . ";";

        $rows = $this->db->execSql($sql, $params);
        if (empty($rows)) return [];

        $out = [];
        foreach ($rows as $row) {
            $m = $this->mapToModel($row);
            $m->director_name = $row['director_name'] ?? null;
            $m->category_name = $row['category_name'] ?? null;
            $m->actors = $row['actors'] ?? null;
            $m->subtitle = isset($m->subtitle) ? (bool)$m->subtitle : false;
            $out[] = $m;
        }
        return $out;
    }

    /**
     * Find a single film with director and actors populated.
     */
    public function findWithRelations(int $id): ?static
    {
        $sql = "SELECT f.*, f.`" . static::$primaryKey . "` AS id,
                       d.name AS director_name,
                       c.name AS category_name,
                       GROUP_CONCAT(a.name SEPARATOR ', ') AS actors
                FROM `" . static::$table . "` f
                LEFT JOIN directors d ON f.director_id = d.director_id
                LEFT JOIN categories c ON f.category_id = c.category_id
                LEFT JOIN film_actor fa ON f.film_id = fa.film_id
                LEFT JOIN actors a ON fa.actor_id = a.actor_id
                WHERE f.`" . static::$primaryKey . "` = :id
                GROUP BY f.film_id;";

        $rows = $this->db->execSql($sql, ['id' => $id]);
        if (empty($rows)) return null;

        $row = $rows[0];
        $m = $this->mapToModel($row);
        $m->director_name = $row['director_name'] ?? null;
        $m->category_name = $row['category_name'] ?? null;
        $m->actors = $row['actors'] ?? null;
        $m->subtitle = isset($m->subtitle) ? (bool)$m->subtitle : false;

        return $m;
    }
    public function getAverageRating(): float
    {
        $sql = "SELECT AVG(rating) AS avg_rating
                FROM film_ratings
                WHERE film_id = :film_id";
        $row = $this->db->execSql($sql, ['film_id' => $this->id]);
        return isset($row[0]['avg_rating']) ? (float) $row[0]['avg_rating'] : 0.0;
    }
}