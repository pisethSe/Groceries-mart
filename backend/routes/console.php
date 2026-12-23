<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('market:admin {email}', function () {
    $data = ['email' => $this->argument('email'), 'name' => $this->ask('Display name', 'pisethSe'), 'password' => $this->secret('Password (at least 12 characters)')];
    $validated = validator($data, [
        'email' => 'required|email|unique:users,email|max:255',
        'name' => 'required|string|max:255',
        'password' => 'required|string|min:12',
    ]);
    if ($validated->fails()) {
        $this->error($validated->errors()->first());

        return 1;
    }
    User::create($data + ['role' => 'admin', 'status' => 'active']);
    $this->info('Administrator created.');
})->purpose('Create a Groceries-mart administrator with a private password');
