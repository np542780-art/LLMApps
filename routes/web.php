
<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\PersonaController;
use Illuminate\Support\Facades\Route;

// ========================================
// HALAMAN UTAMA
// ========================================

Route::get('/', function () {
    return view('welcome');
});

// ========================================
// DASHBOARD
// ========================================

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// ========================================
// AI CHAT DAN AI PERSONA
// ========================================

Route::middleware(['auth', 'verified'])->group(function () {

    // ====================================
    // AI CHAT
    // ====================================

    Route::get('/chat', [ChatController::class, 'index'])
        ->name('chat.index');

    Route::post('/chat/sessions', [ChatController::class, 'storeSessions'])
        ->name('chat.sessions.store');

    Route::delete('/chat/sessions/{chatSession}', [ChatController::class, 'destroySessions'])
        ->name('chat.sessions.destroy');

    Route::post('/chat/sessions/{chatSession}/messages', [ChatController::class, 'storeMessages'])
        ->name('chat.messages.store');


    // ====================================
    // AI PERSONA
    // Resource kecuali show
    // ====================================

    Route::resource('personas', PersonaController::class)
        ->except(['show']);

});

// ========================================
// PROFILE
// ========================================

Route::middleware('auth')->group(function () {

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
});

// ========================================
// AUTHENTICATION
// ========================================

require __DIR__.'/auth.php';
