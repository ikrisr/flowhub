<?php

use App\Http\Controllers\ActionCatalogController;
use App\Http\Controllers\AutomationController;
use App\Http\Controllers\ConnectionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\McpTriggerController;
use App\Http\Controllers\McpAutomationController;
use App\Http\Controllers\McpConnectionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TriggerCatalogController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
    ]);
})->name('home');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

/*
|--------------------------------------------------------------------------
| Webhook público
|--------------------------------------------------------------------------
*/

Route::post(
    '/webhook/{provider}/{webhookToken}',
    WebhookController::class
)->name('webhooks.receive');

/**
*|--------------------------------------------------------------------------
*| Integración con aplicaciones externas
*|--------------------------------------------------------------------------
*
*| Estas rutas permiten que el servidor interno consulte y active
*| automatizaciones del usuario autorizado.
*|
*/
Route::get(
    '/mcp/automations',
    [McpAutomationController::class, 'index']
)->name('mcp.automations');

Route::post(
    '/mcp/trigger',
    McpTriggerController::class
)->name('mcp.trigger');

/*
|--------------------------------------------------------------------------
| Rutas autenticadas
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Automatizaciones
    |--------------------------------------------------------------------------
    */

    Route::get('/automations', [AutomationController::class, 'index'])
        ->name('automations.index');

    Route::get('/automations/create', [AutomationController::class, 'create'])
        ->name('automations.create');

    Route::post('/automations', [AutomationController::class, 'store'])
        ->name('automations.store');

    Route::get(
        '/automations/{automation}/edit',
        [AutomationController::class, 'edit']
    )->name('automations.edit');

    Route::patch(
        '/automations/{automation}',
        [AutomationController::class, 'update']
    )->name('automations.update');

    Route::delete(
        '/automations/{automation}',
        [AutomationController::class, 'destroy']
    )->name('automations.destroy');

    Route::get(
        '/automations/{automation}',
        [AutomationController::class, 'show']
    )->name('automations.show');

    /*
    |--------------------------------------------------------------------------
    | Historial de ejecuciones
    |--------------------------------------------------------------------------
    */

    Route::get('/history', [HistoryController::class, 'index'])
        ->name('history.index');

    /*
    |--------------------------------------------------------------------------
    | Catálogos
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/catalog/actions',
        [ActionCatalogController::class, 'index']
    )->name('catalog.actions');

    Route::get(
        '/catalog/triggers',
        [TriggerCatalogController::class, 'index']
    )->name('catalog.triggers');

    /**
        *--------------------------------------------------------------------------
        *Conexiones
        *--------------------------------------------------------------------------
    */

    Route::get(
        '/connections',
        [ConnectionController::class, 'index']
    )->name('connections.index');

    /*
 * Claude Desktop / aplicaciones externas
 * Deben ir antes de la ruta genérica {connection}.
 */
    Route::post(
        '/connections/mcp',
        [McpConnectionController::class, 'store']
    )->name('connections.mcp.store');

    Route::delete(
        '/connections/mcp',
        [McpConnectionController::class, 'destroy']
    )->name('connections.mcp.destroy');

    /*
 * Conexiones OAuth normales.
 */
    Route::get(
        '/connections/{provider}/redirect',
        [ConnectionController::class, 'redirect']
    )->name('connections.redirect');

    Route::get(
        '/connections/{provider}/callback',
        [ConnectionController::class, 'callback']
    )->name('connections.callback');

    Route::delete(
        '/connections/{connection}',
        [ConnectionController::class, 'destroy']
    )
        ->whereNumber('connection')
        ->name('connections.destroy');

    /*
    |--------------------------------------------------------------------------
    | Perfil
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/profile',
        [ProfileController::class, 'edit']
    )->name('profile.edit');

    Route::patch(
        '/profile',
        [ProfileController::class, 'update']
    )->name('profile.update');

    Route::delete(
        '/profile',
        [ProfileController::class, 'destroy']
    )->name('profile.destroy');
});

require __DIR__ . '/auth.php';
