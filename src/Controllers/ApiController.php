<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\CatalogModel;

final class ApiController
{
    public function photographers(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if (!current_user()) {
            http_response_code(401);
            echo json_encode(['message' => 'Sign in to search photographers.']);
            return;
        }
        $search = trim((string) ($_GET['search'] ?? ''));
        if (strlen($search) > 100) {
            http_response_code(400);
            echo json_encode(['message' => 'Search text must be 100 characters or fewer.']);
            return;
        }
        $model = new CatalogModel(db(), 'photographers');
        $data = $model->searchPhotographers($search);
        echo json_encode(['data' => $data, 'meta' => ['count' => count($data)]], JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
