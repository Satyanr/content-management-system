<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class WorkspaceService
{
    public const SESSION_KEY = 'workspace_company_id';
    private const REVISION_KEY = 'workspace_revision';

    public function snapshotContext(): string
    {
        return hash_hmac('sha256', json_encode([Auth::id(), $this->companyId(), Session::get(self::REVISION_KEY)], JSON_THROW_ON_ERROR), config('app.key'));
    }

    public function companyId(): ?int
    {
        $user = Auth::user();

        if (! $user) {
            return null;
        }

        if (! $user->hasRole('super-admin')) {
            return $user->company_id;
        }

        $companyId = Session::get(self::SESSION_KEY);

        return $companyId ? (int) $companyId : null;
    }

    public function company(): ?Company
    {
        $companyId = $this->companyId();

        if ($companyId === null) {
            return null;
        }

        return Company::query()
            ->where('id', '=', $companyId)
            ->first();
    }

    public function isAllCompanies(): bool
    {
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        if (! $user->hasRole('super-admin')) {
            return false;
        }

        return Session::get(self::SESSION_KEY) === null;
    }

    public function setCompany(?int $companyId): void
    {
        abort_unless(Auth::user()?->hasRole('super-admin'), 403);

        if ($companyId !== $this->companyId()) {
            Session::put(self::REVISION_KEY, Str::random(32));
        }

        if ($companyId === null) {
            Session::forget(self::SESSION_KEY);

            return;
        }

        $companyExists = Company::query()
            ->where('id', '=', $companyId)
            ->exists();

        if (! $companyExists) {
            Session::forget(self::SESSION_KEY);

            return;
        }

        Session::put(self::SESSION_KEY, $companyId);
    }
}
