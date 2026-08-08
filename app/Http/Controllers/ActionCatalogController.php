<?php

namespace App\Http\Controllers;

use App\Services\Connectors\ActionCatalog;
use Inertia\Inertia;
use Inertia\Response;

class ActionCatalogController extends Controller
{
    public function index(ActionCatalog $catalog): Response
    {
        return Inertia::render('Catalog/Actions', [
            'catalog' => $catalog->all(),
        ]);
    }
}
