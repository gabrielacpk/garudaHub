<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BidController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\RatingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ProjectController::class, 'index'])->name('projects.index');

Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [ProjectController::class, 'dashboard'])->name('dashboard');

    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');

    Route::post('/projects/{project}/bids', [BidController::class, 'store'])
        ->whereNumber('project')
        ->name('bids.store');
    Route::post('/projects/{project}/bids/{bid}/winner', [BidController::class, 'pickWinner'])
        ->whereNumber(['project', 'bid'])
        ->name('bids.winner');
    Route::post('/projects/{project}/rating', [RatingController::class, 'store'])
        ->whereNumber('project')
        ->name('ratings.store');

    Route::get('/admin', [ProjectController::class, 'adminIndex'])->name('admin.index');
    Route::post('/admin/projects/{project}/status', [ProjectController::class, 'updateStatus'])
        ->whereNumber('project')
        ->name('admin.projects.status');
    Route::delete('/admin/projects/{project}', [ProjectController::class, 'destroyProject'])
        ->whereNumber('project')
        ->name('admin.projects.destroy');
    Route::post('/admin/users/{targetUser}/role', [ProjectController::class, 'updateUserRole'])
        ->whereNumber('targetUser')
        ->name('admin.users.role');
    Route::delete('/admin/users/{targetUser}', [ProjectController::class, 'destroyUser'])
        ->whereNumber('targetUser')
        ->name('admin.users.destroy');
});

Route::get('/projects/{project}', [ProjectController::class, 'show'])
    ->whereNumber('project')
    ->name('projects.show');
