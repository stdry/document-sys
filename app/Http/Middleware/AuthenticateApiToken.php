<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use App\Services\AuditService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next, ?string $scope = null): Response
    {
        $bearer = $request->bearerToken();
        if (! $bearer) {
            return response()->json(['message' => 'Missing bearer token.'], 401);
        }

        $hash = hash('sha256', $bearer);
        $token = ApiToken::with('user')->where('token_hash', $hash)->first();

        if (! $token || ! $token->user || ($token->expires_at && $token->expires_at->isPast())) {
            return response()->json(['message' => 'Invalid or expired API token.'], 401);
        }

        if ($scope && ! $token->allows($scope)) {
            return response()->json(['message' => "Token missing required scope: {$scope}"], 403);
        }

        $token->forceFill(['last_used_at' => now()])->save();
        Auth::setUser($token->user);

        app(AuditService::class)->log("API access: {$request->method()} {$request->path()}", [
            'event_type' => 'api.accessed',
            'user_id' => $token->user->id,
            'metadata' => ['token_id' => $token->id, 'scope' => $scope],
        ]);

        return $next($request);
    }
}
