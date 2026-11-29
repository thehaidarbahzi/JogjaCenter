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
            'katalog' => ['lihat' => true, 'buat' => false, 'ubah' => false, 'hapus' => false],
            'dashboard' => ['lihat' => true, 'buat' => true, 'ubah' => true, 'hapus' => true],
            'kategori' => ['lihat' => true, 'buat' => true, 'ubah' => true, 'hapus' => true],
            'superset' => ['lihat' => true, 'buat' => true, 'ubah' => true, 'hapus' => true],
            'user' => ['lihat' => true, 'buat' => true, 'ubah' => true, 'hapus' => true],
            'preferensi' => ['lihat' => true, 'buat' => false, 'ubah' => false, 'hapus' => false],
            'log' => ['lihat' => true, 'buat' => false, 'ubah' => false, 'hapus' => false],
        ],
        'admin' => [
            'katalog' => ['lihat' => true, 'buat' => false, 'ubah' => false, 'hapus' => false],
            'dashboard' => ['lihat' => true, 'buat' => true, 'ubah' => true, 'hapus' => true],
            'kategori' => ['lihat' => true, 'buat' => true, 'ubah' => true, 'hapus' => true],
            'superset' => ['lihat' => true, 'buat' => true, 'ubah' => true, 'hapus' => true],
            'user' => ['lihat' => true, 'buat' => true, 'ubah' => true, 'hapus' => true],
            'preferensi' => ['lihat' => true, 'buat' => false, 'ubah' => false, 'hapus' => false],
            'log' => ['lihat' => true, 'buat' => false, 'ubah' => false, 'hapus' => false],
        ],
        'user' => [
            'katalog' => ['lihat' => true, 'buat' => false, 'ubah' => false, 'hapus' => false],
            'dashboard' => ['lihat' => true, 'buat' => false, 'ubah' => false, 'hapus' => false],
            'kategori' => ['lihat' => false, 'buat' => false, 'ubah' => false, 'hapus' => false],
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
        if (!$user) {
            return response()->json(
                ["message" => "Forbidden: Insufficient permissions"],
                Response::HTTP_FORBIDDEN,
            );
        }

        // Collect all role names on user (supports multi-role assignments)
        $userRoles = $user->roles()
            ->pluck('name')
            ->map(fn($n) => strtolower(trim((string) $n)))
            ->filter()
            ->unique()
            ->values()
            ->all();
        if (empty($userRoles)) {
            $userRoles = ['user'];
        }
        $primaryRole = $userRoles[0];

        // Static role check unless route uses dynamic RBAC matrix enforcement
        if ($roles !== 'dynamic') {
            $requiredRoles = explode("|", $roles);
            if (!$user->roles()->whereIn("name", $requiredRoles)->exists()) {
                return response()->json(
                    ["message" => "Forbidden: Insufficient permissions"],
                    Response::HTTP_FORBIDDEN,
                );
            }
        }

        // Superadmin role always retains full bypass access
        if (in_array('superadmin', $userRoles, true)) {
            return $next($request);
        }

        // Resolve target module and action from request path and method
        $module = $this->resolveModule($request);
        $action = $this->resolveAction($request);

        if ($module && $action) {
            if (!self::hasDynamicPermission($user, $primaryRole, $module, $action)) {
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
        if (str_contains($uri, 'dashboard/menu')) {
            return 'kategori';
        }
        if (str_contains($uri, 'dashboard/content')) {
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
     * Determine action key from request HTTP method (and special read-like actions).
     */
    protected function resolveAction(Request $request): ?string
    {
        if (str_contains($request->path(), 'superset/test-connection')) {
            return 'lihat';
        }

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
     * Compute the effective per-module permission matrix for a given user.
     * Priority: superadmin bypass -> user-specific override -> role matrix -> system default.
     *
     * @return array<string, array<string, bool>>
     */
    public static function getEffectivePermissions($user, ?string $explicitRole = null): array
    {
        if ($explicitRole !== null) {
            $roleNames = [strtolower(trim($explicitRole))];
        } elseif ($user) {
            $roleNames = $user->roles()
                ->pluck('name')
                ->map(fn($n) => strtolower(trim((string) $n)))
                ->filter()
                ->unique()
                ->values()
                ->all();
        } else {
            $roleNames = [];
        }

        if (empty($roleNames)) {
            $roleNames = ['user'];
        }

        if (in_array('superadmin', $roleNames, true)) {
            return self::$defaultRolePermissions['superadmin'];
        }

        // Start with all permissions denied, then union across all attached roles
        $effective = [];
        foreach (self::$defaultRolePermissions['superadmin'] as $modKey => $acts) {
            $effective[$modKey] = array_fill_keys(array_keys($acts), false);
        }

        $savedData = null;
        try {
            $pref = Preference::where('key', 'role_permissions')->first();
            if ($pref && $pref->value) {
                $decoded = is_array($pref->value) ? $pref->value : json_decode($pref->value, true);
                if (is_array($decoded)) {
                    $savedData = $decoded;
                }
            }
        } catch (\Throwable $e) {
            // Fall back to defaults on preference read failure
        }

        foreach ($roleNames as $roleName) {
            $rolePerms = self::$defaultRolePermissions[$roleName] ?? self::$defaultRolePermissions['user'];
            if (is_array($savedData) && isset($savedData['rolePermissions'][$roleName]) && is_array($savedData['rolePermissions'][$roleName])) {
                foreach ($savedData['rolePermissions'][$roleName] as $mod) {
                    $modKey = $mod['key'] ?? null;
                    if ($modKey && isset($rolePerms[$modKey])) {
                        foreach (['lihat', 'buat', 'ubah', 'hapus'] as $act) {
                            if (array_key_exists($act, $mod)) {
                                $rolePerms[$modKey][$act] = (bool) $mod[$act];
                            }
                        }
                    }
                }
            }

            foreach ($rolePerms as $modKey => $acts) {
                if (!isset($effective[$modKey])) {
                    continue;
                }
                foreach ($acts as $act => $allowed) {
                    $effective[$modKey][$act] = $effective[$modKey][$act] || (bool) $allowed;
                }
            }
        }

        // Apply per-user overrides on top of aggregated role permissions
        if ($user && is_array($savedData) && isset($savedData['userPermissions'][$user->id]) && is_array($savedData['userPermissions'][$user->id])) {
            foreach ($savedData['userPermissions'][$user->id] as $mod) {
                $modKey = $mod['key'] ?? null;
                if ($modKey && isset($effective[$modKey])) {
                    foreach (['lihat', 'buat', 'ubah', 'hapus'] as $act) {
                        if (array_key_exists($act, $mod)) {
                            $effective[$modKey][$act] = (bool) $mod[$act];
                        }
                    }
                }
            }
        }

        return $effective;
    }

    /**
     * Determine whether the caller can view unpublished ('off') catalog items.
     */
    public static function canViewDraftCatalog($user): bool
    {
        if (!$user) {
            return false;
        }

        $roleNames = $user->roles()
            ->pluck('name')
            ->map(fn($n) => strtolower(trim((string) $n)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (in_array('superadmin', $roleNames, true)) {
            return true;
        }

        $effective = self::getEffectivePermissions($user);
        $dashPerms = $effective['dashboard'] ?? [];
        $katPerms = $effective['kategori'] ?? [];

        if (in_array('admin', $roleNames, true)) {
            return !empty($dashPerms['lihat'])
                || !empty($dashPerms['buat'])
                || !empty($dashPerms['ubah'])
                || !empty($dashPerms['hapus'])
                || !empty($katPerms['lihat'])
                || !empty($katPerms['buat'])
                || !empty($katPerms['ubah'])
                || !empty($katPerms['hapus']);
        }

        return !empty($dashPerms['buat'])
            || !empty($dashPerms['ubah'])
            || !empty($dashPerms['hapus'])
            || !empty($katPerms['buat'])
            || !empty($katPerms['ubah'])
            || !empty($katPerms['hapus']);
    }

    /**
     * Verify whether the user/role possesses the given permission in the matrix.
     */
    protected static function hasDynamicPermission($user, string $userRole, string $module, string $action): bool
    {
        $effective = self::getEffectivePermissions($user);

        // Preferensi uses a single Active/Inactive toggle ('lihat') governing view and save actions
        if ($module === 'preferensi') {
            return !empty($effective['preferensi']['lihat'])
                || !empty($effective['preferensi']['ubah'])
                || !empty($effective['preferensi']['buat']);
        }

        if (isset($effective[$module][$action])) {
            return (bool) $effective[$module][$action];
        }

        return true;
    }
}
