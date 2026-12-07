<?php

use App\Http\Controllers\CollectionController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// CRUD standar Media: index, show, store, update, destroy (5 route dalam 1 baris).
// parameters(): tanpa ini Laravel memberi nama parameter {medium} (bentuk singular "media"),
// jadi dipaksa tetap {media} agar cocok dengan variabel $media di controller.
Route::apiResource('media', MediaController::class)
    ->parameters(['media' => 'media']);

// Data pengguna (hanya baca)
Route::apiResource('users', UserController::class)
    ->only(['index', 'show']);

// Custom action di luar CRUD standar: mengubah relasi koleksi (pivot media_user)
Route::get('users/{user}/collection', [CollectionController::class, 'index']);
Route::post('users/{user}/collection', [CollectionController::class, 'store']);
Route::patch('users/{user}/collection/{media}', [CollectionController::class, 'update']);
Route::delete('users/{user}/collection/{media}', [CollectionController::class, 'destroy']);
