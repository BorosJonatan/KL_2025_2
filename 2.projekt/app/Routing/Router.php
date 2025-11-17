<?php
namespace App\Routing;
use App\Controllers\FilmController;
use App\Controllers\HomeController;

class Router {

public function handle(): void
{
    // get method and normalize
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    // use the path only (strip query string) so /films?actor=... matches /films
    $requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';

    // Check if the method is overridden by the `_method` field
    if ($method === 'POST' && isset($_POST['_method'])) {
        $method = strtoupper($_POST['_method']);
    }

    // Dispatch the request
    $this->dispatch($method, $requestUri);
}

    private function dispatch(string $method, string $requestUri): void
    {
        switch ($method) {
            case 'GET':
                $this->handleGetRequests($requestUri);
                break;
            case 'POST':
                $this->handlePostRequests($requestUri);
                break;
            case 'PATCH':
                $this->handlePatchRequests($requestUri);
                break;
            case 'DELETE':
                $this->handleDeleteRequests($requestUri);
                break;
            default:
                $this->methodNotAllowed();
        }
    }

    private function handleGetRequests(mixed $requestUri)
    {
        switch ($requestUri) {
            case '/':
                $filmController = new FilmController();
                $filmController->index();
                return;
            case '/films':
                $filmController = new FilmController();
                $filmController->index();
                break;
            case '/films/create':
                $filmController = new FilmController();
                $filmController->create();
                break;
            default:
                $this->notFound();

        }
    }

    private function handlePostRequests(mixed $requestUri)
    {
        $data = $this->filterPostData($_POST);
        $id = $data['id'] ?? null;

        switch ($requestUri) {
            case '/films':
                // If this POST contains a rating, handle it via the controller index (which processes ratings),
                // otherwise treat as a create/save of a film.
                if (isset($_POST['rating']) && isset($_POST['film_id'])) {
                    $filmController = new FilmController();
                    $filmController->index();
                    break;
                }

                if (!empty($data)) {
                    $filmController = new FilmController();
                    $filmController->save($data);
                }
                break;
            case '/films/create':
                $filmController =  new FilmController();
                $filmController->create();
                break;
            case '/films/edit':
                $filmController =  new FilmController();
                $filmController->edit($id);
                break;
            default:
                $this->notFound();
        }
    }

    private function handlePatchRequests(mixed $requestUri) {
        $data = $this->filterPostData($_POST);
        switch ($requestUri) {
            case '/films':
                $id = $data['id'] ?? null;
                $filmController =  new FilmController();
                $filmController->update($id, $data);
                break;
            default:
                $this->notFound();
        }
    }

    private function handleDeleteRequests(mixed $requestUri) {
        $data = $this->filterPostData($_POST);
        switch ($requestUri) {
            case '/films':
                $filmController = new FilmController();
                $filmController->delete((int) $data['id']);
                break;
            default:
                $this->notFound();
        }
    }

    private function filterPostData(array $data): array
    {
        // Remove unnecessary keys in a clean and simple way
        $filterKeys = ['_method', 'submit', 'btn-del', 'btn-save', 'btn-edit', 'btn-plus', 'btn-update'];
        return array_diff_key($data, array_flip($filterKeys));
    }

    private function notFound(): void
    {
        header($_SERVER['SERVER_PROTOCOL'] . ' 404 Not Found');
        echo "404 Not Found";
    }

    private function methodNotAllowed(): void
    {
        header($_SERVER['SERVER_PROTOCOL'] . ' 405 Method Not Allowed');
        echo "405 Method Not Allowed";
    }

}