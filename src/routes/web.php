<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoomCatalogController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', ['tenant' => app(\App\Tenancy\TenantManager::class)->tenant()]);
});

Route::get('/panel', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');
Route::redirect('/dashboard', '/panel');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::patch('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
    Route::post('/projects/{project}/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::patch('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::patch('/tasks/{task}/toggle', [TaskController::class, 'toggle'])->name('tasks.toggle');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    // Catálogo de habitaciones (disponibilidad por fechas)
    Route::get('/habitaciones', [RoomCatalogController::class, 'index'])->name('rooms.index');
    Route::middleware('role:admin')->group(function () {
        Route::post('/habitaciones/tipos', [RoomCatalogController::class, 'storeType'])->name('rooms.types.store');
        Route::put('/habitaciones/tipos/{roomType}', [RoomCatalogController::class, 'updateType'])->name('rooms.types.update');
        Route::post('/habitaciones/tipos/{roomType}/habitaciones', [RoomCatalogController::class, 'storeRoom'])->name('rooms.store');
        Route::patch('/habitaciones/{room}/mantenimiento', [RoomCatalogController::class, 'toggleRoom'])->name('rooms.toggle');
    });

    // Flujo de reservas (misma lógica que la API, vía ReservationService)
    Route::get('/reservas', [ReservationController::class, 'index'])->name('reservations.index');
    Route::post('/reservas', [ReservationController::class, 'store'])->name('reservations.store');
    Route::post('/reservas/liberar-vencidas', [ReservationController::class, 'expire'])
        ->middleware('role:admin,recepcionista')->name('reservations.expire');
    Route::post('/reservas/{reservation}/pago', [ReservationController::class, 'pay'])->name('reservations.pay');
    Route::put('/reservas/{reservation}/estado', [ReservationController::class, 'updateStatus'])->name('reservations.status');
});

require __DIR__.'/auth.php';
