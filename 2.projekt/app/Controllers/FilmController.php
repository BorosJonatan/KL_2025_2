<?php
namespace App\Controllers;
use App\Models\Film;
use App\Views\Display;
use App\Database\Database;


class FilmController extends Controller {

    public function __construct()
    {
        $film = new Film();
        parent::__construct($film);
    }

    public function index(): void
    {
        // read optional filters from query string (GET)
        $filters = [];
        if (!empty($_GET['actor'])) {
            $filters['actor'] = trim($_GET['actor']);
        }
        if (!empty($_GET['studio'])) {
            $filters['studio'] = trim($_GET['studio']);
        }
        if (!empty($_GET['category'])) {
            $filters['category'] = trim($_GET['category']); // can be id or name
        }

        if (isset($_POST['rating'])) {
            $film_id = (int)($_POST["film_id"] ?? 0);
            $rating = (int)($_POST["rating"] ?? 0);
            if ($film_id > 0 && $rating >= 1 && $rating <= 5) {
                $sql = "INSERT INTO film_ratings (film_id, rating) VALUES (:film_id, :rating)";
                $db = new Database(["host" => "localhost", "user" => "root", "password" => "", "database" => "films"]);
                $db->execSql($sql, ['film_id' => $film_id, 'rating' => $rating]);
            }
            // After handling rating, redirect back to list to avoid falling through to save/create logic
            $this->redirect('/films');
            return;
        }

        $films = $this->model->allWithRelations(['order_by' => ['name'], 'direction' => ['DESC']], $filters);
        $this->render('films/index', ['films' => $films, 'filters' => $filters]);
    }

    public function create(): void
    {
        $this->render('films/create');
    }
    public function edit(int $id): void
    {
        $film = $this->model->find($id);
        if (!$film) {
            // Handle invalid ID gracefully
            $_SESSION['warning_message'] = "A tantárgy a megadott azonosítóval: $id nem található.";
            $this->redirect('/films');
            
        }
        $this->render('films/edit', ['film' => $film]);
    }

    public function save(array $data): void
    {
        if (empty($data['name'])) {
            $_SESSION['warning_message'] = "A tantárgy neve kötelező mező.";
            $this->redirect('/films/create'); // Redirect if input is invalid
        }

        // create a fresh Film instance for saving
        $film = new Film();
        $film->name = trim($data['name']);
        
        $film->age_restr = isset($data['age_restr']) ? (int)$data['age_restr'] : null;
        $film->studio = $data['studio'] ?? null;
        $film->director_id = isset($data['director_id']) ? (int)$data['director_id'] : null;
        $film->category_id = isset($data['category_id']) ? (int)$data['category_id'] : null;
        $film->lang = $data['lang'] ?? null;
        // ensure subtitle stored as 0/1
        $film->subtitle = isset($data['subtitle']) ? (int)$data['subtitle'] : 0; // <<< biztos cast ide
        $film->text = $data['text'] ?? null;
        $film->picts = $data['picts'] ?? null;
        $film->rating = $data['rating'] ?? null;
        $insertId = $film->create();

        if ($insertId) {
            $_SESSION['success_message'] = "Film mentve (id: $insertId).";
            $this->redirect('/films');
        } else {
            $_SESSION['error_message'] = "Hiba a mentés során.";
            // optional: keep user on create page for correction
            $this->redirect('/films/create');
        }
    }

    public function update(int $id, array $data): void
    {
        @file_put_contents(__DIR__ . '/../../runtime/update_debug.log',
            date('c') . " ENTER update id={$id} data=" . json_encode($data) . "\n",
            FILE_APPEND
        );

        $film = $this->model->find($id);
        if (!$film) {
            @file_put_contents(__DIR__ . '/../../runtime/update_debug.log',
                date('c') . " UPDATE_ABORT: film id={$id} not found\n",
                FILE_APPEND
            );
            $_SESSION['warning_message'] = "A film a megadott azonosítóval: $id nem található.";
            $this->redirect('/films');
            return;
        }

        // ensure id is present for Model::update WHERE clause
        $film->id = $id;
        $film->film_id = $id;

        $fields = ['name','age_restr','studio','director_id','category_id','lang','subtitle','text', 'picts', 'rating'];
        foreach ($fields as $f) {
            if (array_key_exists($f, $data)) {
                if ($f === 'subtitle') {
                    $film->subtitle = (int)($data['subtitle'] ?? 0);
                } elseif (in_array($f, ['age_restr','director_id','category_id'], true)) {
                    $film->$f = ($data[$f] !== '' && $data[$f] !== null) ? (int)$data[$f] : null;
                } else {
                    $film->$f = $data[$f];
                }
            } else {
                if ($f === 'subtitle' && !array_key_exists('subtitle', $data)) {
                    $film->subtitle = 0;
                }
            }
        }

        @file_put_contents(__DIR__ . '/../../runtime/update_debug.log',
            date('c') . " BEFORE_UPDATE film=" . print_r($film, true) . "\n",
            FILE_APPEND
        );

        try {
            $result = $film->update();
        } catch (\Throwable $e) {
            @file_put_contents(__DIR__ . '/../../runtime/update_debug.log',
                date('c') . " EXCEPTION during update: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n",
                FILE_APPEND
            );
            $_SESSION['error_message'] = "Hiba történt a frissítés során: " . $e->getMessage();
            $this->redirect('/films');
            return;
        }

        if (!$result) {
            try {
                $pdo = \App\Database\Database::getInstance()->getPdo();
                @file_put_contents(__DIR__ . '/../../runtime/update_debug.log',
                    date('c') . " PDO errorInfo: " . json_encode($pdo->errorInfo()) . "\n",
                    FILE_APPEND
                );
            } catch (\Throwable $e) {
                @file_put_contents(__DIR__ . '/../../runtime/update_debug.log',
                    date('c') . " PDO access error: " . $e->getMessage() . "\n",
                    FILE_APPEND
                );
            }
        }

        @file_put_contents(__DIR__ . '/../../runtime/update_debug.log',
            date('c') . " EXIT update id={$id} result=" . var_export($result, true) . "\n",
            FILE_APPEND
        );

        if ($result) {
            $_SESSION['success_message'] = "Film sikeresen frissítve.";
        } else {
            $_SESSION['error_message'] = "Hiba történt a frissítés során.";
        }

        $this->redirect('/films');
    }

    public function show(int $id): void
    {
        // get single film with relations
        $film = $this->model->findWithRelations($id);
        if (!$film) {
            $_SESSION['warning_message'] = "A film a megadott azonosítóval: $id nem található.";
            $this->redirect('/films');
        }
        $this->render('films/show', ['film' => $film]);
    }

    function delete(int $id): void
    {
        $film = $this->model->find($id);
        if ($film) {
            $result = $film->delete();
            if ($result) {
                $_SESSION['success_message'] = 'Sikeresen törölve';
            }
        }

        $this->redirect('/films'); // Redirect regardless of success
    }

}
