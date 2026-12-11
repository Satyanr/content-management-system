<?php

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('cms:create-admin {email}', function (string $email): int {
    $company = Company::query()->where('code', 'MAIN')->first();
    if (! $company || ! Role::query()->where('name', 'super-admin')->exists()) {
        $this->error('Run the database seeders before creating a CMS administrator.');

        return 1;
    }

    $email = strtolower(trim($email));
    $emailCheck = Validator::make(['email' => $email], [
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
    ]);
    if ($emailCheck->fails()) {
        $this->error($emailCheck->errors()->first());

        return 1;
    }

    $password = $this->secret('New password');
    $passwordCheck = Validator::make([
        'password' => $password,
        'password_confirmation' => $this->secret('Confirm password'),
    ], ['password' => ['required', 'string', 'min:12', 'max:72', 'confirmed']]);
    if ($passwordCheck->fails()) {
        $this->error($passwordCheck->errors()->first());

        return 1;
    }

    DB::transaction(function () use ($company, $email, $password): void {
        $user = User::create([
            'company_id' => $company->id,
            'name' => 'CMS Administrator',
            'email' => $email,
            'password' => Hash::make($password),
        ]);
        $user->assignRole('super-admin');
    });
    $this->info('CMS administrator created.');

    return 0;
})->purpose('Create a CMS administrator with a password entered interactively');
