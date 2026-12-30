<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRecentPassword extends RequirePassword
{
    /**
     * @param  Request  $request
     * @param  Closure(Request): (Response)  $next
     * @param  string|null  $redirectToRoute
     * @param  string|int|null  $passwordTimeoutSeconds
     */
    public function handle($request, $next, $redirectToRoute = null, $passwordTimeoutSeconds = null): mixed
    {
        $passwordTimeout = $passwordTimeoutSeconds === null
            ? null
            : (int) $passwordTimeoutSeconds;

        if (
            $request->isMethodSafe()
            || ! $this->shouldConfirmPassword($request, $passwordTimeout)
            || $request->expectsJson()
        ) {
            return parent::handle($request, $next, $redirectToRoute, $passwordTimeout);
        }

        $request->session()->put('auth.security_return_url', $this->safeReturnUrl($request));

        return to_route($redirectToRoute ?: 'password.confirm');
    }

    private function safeReturnUrl(Request $request): string
    {
        $candidate = url()->previous();
        $origin = $request->getSchemeAndHttpHost();

        return $candidate === $origin || str_starts_with($candidate, $origin.'/')
            ? $candidate
            : route('security.edit');
    }
}
