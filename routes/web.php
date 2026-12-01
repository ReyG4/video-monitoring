<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::get('/login', fn () => response()->file(public_path('app/login.html')));
Route::get('/dashboard', fn () => response()->file(public_path('app/dashboard.html')));
Route::get('/projects', fn () => response()->file(public_path('app/projects.html')));
Route::get('/project', fn () => response()->file(public_path('app/project.html')));
Route::get('/users', fn () => response()->file(public_path('app/users.html')));