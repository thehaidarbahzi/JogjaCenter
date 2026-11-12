<?php

namespace App\Http\Middleware;

use App\Models\Preference;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireRole
{
    /**
     * Default permission definitions if not customized in preferences
     */
    protected static array $defaultRolePermissions = [
        'superadmin' => [
            'dashboard' => ['lihat' => true, 'buat' => true, 'ubah' => true, 'hapus' => true],
            'superset' => ['lihat' => true, 'buat' => true, 'ubah' => true, 'hapus' => true],
            'user' => ['lihat' => true, 'buat' => true, 'ubah' => true, 'hapus' => true],
            'preferensi' => ['lihat' => true, 'buat' => true, 'ubah' => true, 'hapus' => true],
            'log' => ['lihat' => true, 'buat' => false, 'ubah' => false, 'hapus' => false],
        ],
        'admin' => [
            'dashboard' => ['lihat' => true, 'buat' => true, 'ubah' => true, 'hapus' => true],
            'superset' => ['lihat' => true, 'buat' => true, 'ubah' => true, 'hapus' => true],
            'user' => ['lihat' => true, 'buat' => true, 'ubah' => true, 'hapus' => true],
            'preferensi' => ['lihat' => true, 'buat' => true, 'ubah' => true, 'hapus' => true],
            'log' => ['lihat' => true, 'buat' => false, 'ubah' => false, 'hapus' => false],
        ],
        'user' => [
            'dashboard' => ['lihat' => true, 'buat' => false, 'ubah' => false, 'hapus' => false],
            'superset' => ['lihat' => false, 'buat' => false, 'ubah' => false, 'hapus' => false],
            'user' => ['lihat' => false, 'buat' => false, 'ubah' => false, 'hapus' => false],
            'preferensi' => ['lihat' => false, 'buat' => false, 'ubah' => false, 'hapus' => false],
            'log' => ['lihat' => false, 'buat' => false, 'ubah' => false, 'hapus' => false],
        ],
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(
        Request $request,
        Closure $next,
        string $roles,
    ): Response {
        $user = $request->user();
        $requiredRoles = explode("|", $roles);

        if (
            !$user ||
            !$user->roles()->whereIn("name", $requiredRoles)->exists()
        ) {
            return response()->json(
                ["message" => "Forbidden: Insufficient permissions"],
                Response::HTTP_FORBIDDEN,
            );
        }

        // Determine user's primary role name
        $userRole = $user->roles()->first()?->name ?? 'user';

        // Superadmin role always has bypass access
        if ($userRole === 'superadmin') {
            return $next($request);
        }

        // Resolve target module and action from request path and method
        $module = $this->resolveModule($request);
        $action = $this->resolveAction($request);

        if ($module && $action) {
            if (!$this->hasDynamicPermission($user, $userRole, $module, $action)) {
                return response()->json(
                    [
                        "message" => "Forbidden: Akses ditolak berdasarkan matriks izin hak akses ({$module}.{$action}).",
                        "module" => $module,
                        "action" => $action,
                    ],
                    Response::HTTP_FORBIDDEN,
                );
            }
        }

        return $next($request);
    }

    /**
     * Determine module key from request URI.
     */
    protected function resolveModule(Request $request): ?string
    {
        $uri = $request->path();

        if (str_contains($uri, 'dashboard/logs')) {
            return 'log';
        }
        if (str_contains($uri, 'dashboard/menu') || str_contains($uri, 'dashboard/content')) {
            return 'dashboard';
        }
        if (str_contains($uri, 'superset')) {
            return 'superset';
        }
        if (str_contains($uri, 'setting/preference')) {
            return 'preferensi';
        }
        if (str_contains($uri, 'user') || str_contains($uri, 'role')) {
            return 'user';
        }

        return null;
    }

    /**
     * Determine action key from request HTTP method.
     */
    protected function resolveAction(Request $request): ?string
    {
        $method = strtoupper($request->method());

        return match ($method) {
            'GET', 'HEAD' => 'lihat',
            'POST' => 'buat',
            'PUT', 'PATCH' => 'ubah',
            'DELETE' => 'hapus',
            default => null,
        };
    }

    /**
     * Verify whether the user/role possesses the given permission in the matrix.
     */
    protected function hasDynamicPermission($user, string $userRole, string $module, string $action): bool
    {
        try {
            $pref = Preference::where('key', 'role_permissions')->first();
            if ($pref && $pref->value) {
                $data = is_array($pref->value) ? $pref->value : json_decode($pref->value, true);

                // 1. Check user-specific permissions first
                if (isset($data['userPermissions'][$user->id])) {
                    $userModules = $data['userPermissions'][$user->id];
                    foreach ($userModules as $mod) {
                        if (($mod['key'] ?? '') === $module) {
                            return (bool) ($mod[$action] ?? false);
                        }
                    }
                }

                // 2. Check role-specific permissions
                if (isset($data['rolePermissions'][$userRole])) {
                    $roleModules = $data['rolePermissions'][$userRole];
                    foreach ($roleModules as $mod) {
                        if (($mod['key'] ?? '') === $module) {
                            return (bool) ($mod[$action] ?? false);
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            // Silently continue to fallback
        }

        // Fall back to system defaults
        $defaults = self::$defaultRolePermissions[$userRole][$module] ?? null;
        if ($defaults && isset($defaults[$action])) {
            return (bool) $defaults[$action];
        }

        return true;
    }
}
