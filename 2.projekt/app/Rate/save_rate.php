<?php
require_once("../../vendor/autoload");
use App\Database\Database;


$film_id = (int)($_POST["film_id"] ?? 0);
$rating = (int)($_POST["rating"] ?? 0);

if ($film_id > 0 && $rating >=1 && $rating <= 5){
    $db = new Database(["host" => "localhost", "user" => "root", "password" => "", "database" => "mysql"]);
    $sql = "INSERT INTO film_ratings (film_id, rating) VALUES (:film_id, :rating)";
    $db->execSql($sql, ['film_id' => $film_id, 'rating' => $rating]);
}

// redirect back to films page
header('Location: /films');
exit;