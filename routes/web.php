<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});


Route::get('/u/{id}', function ($id) {
    return view('public-profile', compact('id'));
});
