<?php

namespace App\Http\Middleware;

use App\Services\CmsMfa;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireCmsMfa
{
    public function __construct(private CmsMfa $mfa) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user->mfa_secret !== null && ! $this->mfa->verified($user, $request->session())) {
            return redirect()->guest(route('mfa.challenge'));
        }
        if ($user->mfa_secret === null && $this->mfa->required($user)) {
            return redirect()->guest(route('mfa.setup'));
        }

        return $next($request);
    }
}
