<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves and switches the active database connection based on the
 * authenticated user's allowlisted `db_key`.
 */
class ResolveUserDatabase
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $dbKey = $user->db_key ?? 'primary';
        $allowlist = config('database.tenant_connections', []);

        if (! is_string($dbKey) || ! array_key_exists($dbKey, $allowlist)) {
            abort(403, 'Invalid or unmapped database allocation.');
        }

        $targetConnection = $allowlist[$dbKey];

        if (DB::getDefaultConnection() !== $targetConnection) {
            DB::purge($targetConnection);
            DB::setDefaultConnection($targetConnection);
            DB::reconnect($targetConnection);
        }

        return $next($request);
    }
}
