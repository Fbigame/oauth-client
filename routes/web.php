<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OAuthController;

Route::get('/', function () {
    return view('welcome');
});

// OAuth 路由
Route::get('/login', [OAuthController::class, 'redirectToProvider'])->name('login');
Route::get('/callback', [OAuthController::class, 'handleCallback']);
Route::get('/dashboard', function () {
    $userId = session('user_id');
    if (!$userId) {
        return redirect('/')->with('error', 'Not authenticated');
    }
    
    $user = \App\Models\User::find($userId);
    return view('dashboard', ['user' => $user]);
});
Route::get('/refresh', [OAuthController::class, 'refreshToken']);
Route::get('/logout', [OAuthController::class, 'logout']);
