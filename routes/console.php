<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('user:create {email} {name}', function (string $email, string $name): int {
    $password = (string) $this->secret('Password');

    $validator = Validator::make(compact('email', 'name', 'password'), [
        'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
        'name' => ['required', 'string', 'max:255'],
        'password' => ['required', 'string', Password::defaults()],
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    $user = User::create(compact('name', 'email', 'password'));
    $user->forceFill(['email_verified_at' => now()])->save();

    $this->info("User #{$user->id} <{$user->email}> created.");

    return 0;
})->purpose('Create a verified user (registration is disabled in production)');
