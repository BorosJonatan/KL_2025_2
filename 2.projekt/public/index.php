<?php

error_reporting(E_ALL);
ini_set('display_errors', '1');
set_exception_handler(function($e){
    http_response_code(500);
    echo '<pre>Exception: '.htmlspecialchars($e->getMessage())."\n".$e->getTraceAsString().'</pre>';
    exit;
});
@mkdir(__DIR__ . '/../runtime', 0777, true);
@file_put_contents(__DIR__ . '/../runtime/update_debug.log', date('c') . " PHP write test\n", FILE_APPEND);

require_once ("../vendor/autoload.php");

use App\Routing\Router;
use App\Database\CreateDB;

$appDir = __DIR__ . DIRECTORY_SEPARATOR . 'app';


$db = new CreateDB(["host" => "localhost", "user" => "root", "password" => "", "database" => "mysql"]);
if(!$db->Exists()) {
    $db->Create();
    $db->fill();
}

$router = new Router;
$router->handle();