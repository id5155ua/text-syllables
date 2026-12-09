<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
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

Artisan::command('user:password {email}', function (string $email): int {
    $user = User::where('email', $email)->first();

    if ($user === null) {
        $this->error("User <{$email}> not found.");

        return 1;
    }

    $password = (string) $this->secret('Password');
    $confirmation = (string) $this->secret('Confirm password');

    $validator = Validator::make(
        ['password' => $password, 'password_confirmation' => $confirmation],
        ['password' => ['required', 'string', 'confirmed', Password::defaults()]],
    );

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    $closed = DB::transaction(function () use ($user, $password): int {
        $user->forceFill([
            'password' => $password,
            'remember_token' => Str::random(60),
        ])->save();

        if (config('session.driver') !== 'database') {
            return 0;
        }

        return DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $user->getKey())
            ->delete();
    });

    $this->info("Password for user #{$user->id} <{$user->email}> changed. Sessions closed: {$closed}.");

    return 0;
})->purpose('Set a new password for a user and close their sessions');
