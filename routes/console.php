<?php

use App\Models\Company;
use App\Models\User;
use App\Models\MediaAsset;
use App\Services\MediaIntegrity;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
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
    ], ['password' => ['required', 'string', 'min:12', 'confirmed', Password::defaults()]]);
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

Artisan::command('cms:media-checksums {--verify : Reverify recorded checksums without accepting changes} {--company= : Limit work to one company}', function (MediaIntegrity $integrity): int {
    $company = $this->option('company');
    if ($company !== null && (! ctype_digit($company) || (int) $company < 1)) {
        $this->error('Use a positive numeric company ID.');

        return 1;
    }
    $failures = 0;
    $checked = 0;
    $query = MediaAsset::query()->where('is_active', true)
        ->when($company !== null, fn ($query) => $query->where('company_id', (int) $company))
        ->when(! $this->option('verify'), fn ($query) => $query->whereNull('sha256'));
    foreach ($query->lazyById(100) as $asset) {
        $file = $integrity->open($asset);
        if ($file !== null) {
            fclose($file['handle']);
        }
        if ($file === null || ! $integrity->record($asset, $file)) {
            $failures++;
            $this->warn('Unavailable or mismatched media ID '.$asset->id);
        } else {
            $checked++;
        }
    }
    $this->info("Verified: $checked. Unavailable or mismatched: $failures.");

    return $failures === 0 ? 0 : 1;
})->purpose('Backfill immutable checksums for existing private media');
