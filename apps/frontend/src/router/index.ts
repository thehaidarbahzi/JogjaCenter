import { createRouter, createWebHistory } from 'vue-router'
import PublicLayout from '@/layouts/PublicLayout.vue'
import AdminLayout from '@/layouts/AdminLayout.vue'
import { normalizeRole, useAuth, refreshAuthPermissions, getStoredToken, getStoredUserRaw } from '@/composables/useAuth'

const routes = [
    // Public
    {
        path: '/',
        component: PublicLayout,
        children: [
            {
                path: '',
                name: 'home',
                component: () => import('@/views/Homeview.vue'),
            },
        ],
    },

    // Auth & Activation
    {
        path: '/login',
        name: 'login',
        component: () => import('@/views/auth/LoginView.vue'),
    },
    {
        path: '/auth/login',
        redirect: '/login',
    },
    {
        path: '/forgot-password',
        name: 'forgot-password',
        component: () => import('@/views/auth/ForgotPasswordView.vue'),
    },
    {
        path: '/verify-code',
        name: 'verify-code',
        component: () => import('@/views/auth/VerifyCodeView.vue'),
    },
    {
        path: '/reset-password',
        name: 'reset-password',
        component: () => import('@/views/auth/ResetPasswordView.vue'),
    },
    {
        path: '/activate/:id?',
        name: 'activate',
        component: () => import('@/views/auth/ActivateAccountView.vue'),
    },

    // Back-office Admin Layout Shell
    {
        path: '/',
        component: AdminLayout,
        children: [
            {
                path: 'dashboard',
                name: 'dashboard-catalog',
                component: () => import('@/views/DashboardView.vue'),
            },
            {
                path: 'dashboard/:topic',
                name: 'topic-detail',
                component: () => import('@/views/TopicDetailView.vue'),
            },
            {
                path: 'dashboard/:topic/:dashboardId',
                name: 'dashboard-detail',
                component: () => import('@/views/DashboardDetailView.vue'),
            },
            {
                path: 'dashboard/view/:dashboardId',
                name: 'dashboard-view-direct',
                component: () => import('@/views/DashboardDetailView.vue'),
            },

            // Modul Kelola User Admin (Superadmin only)
            {
                path: 'admin/users',
                name: 'admin-users',
                component: () => import('@/views/admin/UserListView.vue'),
            },
            {
                path: 'admin/users/invite',
                name: 'admin-users-invite',
                component: () => import('@/views/admin/UserInviteView.vue'),
            },
            {
                path: 'admin/users/:id/edit',
                name: 'admin-users-edit',
                component: () => import('@/views/admin/UserEditView.vue'),
            },

            // Modul Kelola Parent (Kategori Sektor)
            // Superadmin & Admin: Create, Update, Delete, View (sesuai SRS)
            {
                path: 'admin/parents',
                name: 'admin-parents',
                component: () => import('@/views/admin/ParentListView.vue'),
            },
            {
                path: 'admin/parents/create',
                name: 'admin-parents-create',
                component: () => import('@/views/admin/ParentCreateView.vue'),
            },
            {
                path: 'admin/parents/:id/edit',
                name: 'admin-parents-edit',
                component: () => import('@/views/admin/ParentEditView.vue'),
            },

            // Modul Kelola Dashboard (Superadmin & Admin)
            {
                path: 'admin/dashboards',
                name: 'admin-dashboards',
                component: () => import('@/views/admin/DashboardListView.vue'),
            },
            {
                path: 'admin/dashboards/create',
                name: 'admin-dashboards-create',
                component: () => import('@/views/admin/DashboardCreateView.vue'),
            },
            {
                path: 'admin/dashboards/:id/edit',
                name: 'admin-dashboards-edit',
                component: () => import('@/views/admin/DashboardEditView.vue'),
            },

            // Modul Konfigurasi Superset (Superadmin & Admin)
            {
                path: 'admin/superset',
                name: 'admin-superset',
                component: () => import('@/views/admin/SupersetConfigView.vue'),
            },
            {
                path: 'admin/superset/create',
                name: 'admin-superset-create',
                component: () => import('@/views/admin/SupersetCreateView.vue'),
            },
            {
                path: 'admin/superset/:id/edit',
                name: 'admin-superset-edit',
                component: () => import('@/views/admin/SupersetEditView.vue'),
            },

            // Modul Preferensi Akun (Superadmin only)
            {
                path: 'admin/preferences',
                name: 'admin-preferences',
                component: () => import('@/views/admin/PreferencesView.vue'),
            },

            // Modul Hak Akses & Peran (Superadmin only)
            {
                path: 'admin/roles',
                name: 'admin-roles',
                component: () => import('@/views/admin/RolesManagementView.vue'),
            },

            // Modul Log Aktivitas & Audit Trail (Superadmin & Admin)
            {
                path: 'admin/logs',
                name: 'admin-logs',
                component: () => import('@/views/admin/AuditLogView.vue'),
            },
        ],
    },

    {
        path: '/:pathMatch(.*)*',
        redirect: '/dashboard',
    },
]

export const router = createRouter({
    history: createWebHistory(),
    routes,
})

// Route Authorization Guard
router.beforeEach(async (to, _from, next) => {
    const token = getStoredToken()
    const userRaw = getStoredUserRaw()
    let role = 'User'

    if (userRaw) {
        try {
            const parsed = JSON.parse(userRaw)
            role = normalizeRole(parsed.role)
        } catch {
            // fallback to User
        }
    }

    // 0. Guard multi-step password reset routes against direct/stale access
    if (to.path === '/verify-code') {
        const resetId = sessionStorage.getItem('reset_id')
        const resetEmail = sessionStorage.getItem('reset_email')
        if (!resetId || !resetEmail) {
            return next('/forgot-password')
        }
    }

    if (to.path === '/reset-password') {
        const resetId = sessionStorage.getItem('reset_id')
        const resetToken = sessionStorage.getItem('reset_token')
        const resetVerified = sessionStorage.getItem('reset_code_verified')
        if (!resetId || !resetToken || resetVerified !== 'true') {
            return next('/forgot-password')
        }
    }

    const isAdminRoute = to.path.startsWith('/admin')

    // 1. Unauthenticated users cannot access any /admin/* route
    if (isAdminRoute && !token) {
        return next({ path: '/login', query: { redirect: to.fullPath } })
    }

    // 2. Unauthenticated users cannot access private dashboards
    const privateDashboardSlugs = [
        'okupansi-hotel',
        'retribusi-wisata',
        'audit-pajak-wisata',
        'kerjasama-swasta',
        'internal-dinas',
        'farmasi-obat',
        'anggaran',
    ]
    const pathLower = to.path.toLowerCase()
    const isPrivateDashboardRoute =
        to.path.startsWith('/dashboard') &&
        privateDashboardSlugs.some((slug) => pathLower.includes(slug))

    if (isPrivateDashboardRoute && !token) {
        return next({ path: '/login', query: { redirect: to.fullPath } })
    }

    // 3. Superadmin always has full access; all other roles follow dynamic RBAC permissions
    if (token && to.path.startsWith('/dashboard')) {
        await refreshAuthPermissions()
        const { canViewDashboardCatalog } = useAuth()
        if (!canViewDashboardCatalog.value) {
            return next('/')
        }
    }

    if (isAdminRoute) {
        await refreshAuthPermissions()
        const { isSuperadmin, canViewAdministration, canManageRoles, hasPermission } = useAuth()

        if (isSuperadmin.value) {
            return next()
        }

        if (!canViewAdministration.value) {
            return next('/dashboard')
        }

        if (to.path.startsWith('/admin/roles') && !canManageRoles.value) {
            return next('/dashboard')
        }

        if (to.path.startsWith('/admin/users')) {
            const action = to.path.includes('/invite')
                ? 'buat'
                : to.path.includes('/edit')
                    ? 'ubah'
                    : 'lihat'
            if (!hasPermission('user', action)) {
                return next('/dashboard')
            }
        } else if (to.path.startsWith('/admin/preferences')) {
            if (!hasPermission('preferensi', 'lihat')) {
                return next('/dashboard')
            }
        } else if (to.path.startsWith('/admin/parents')) {
            const action = to.path.includes('/create')
                ? 'buat'
                : to.path.includes('/edit')
                    ? 'ubah'
                    : 'lihat'
            if (!hasPermission('kategori', action)) {
                return next('/dashboard')
            }
        } else if (to.path.startsWith('/admin/dashboards')) {
            const action = to.path.includes('/create')
                ? 'buat'
                : to.path.includes('/edit')
                    ? 'ubah'
                    : 'lihat'
            if (!hasPermission('dashboard', action)) {
                return next('/dashboard')
            }
        } else if (to.path.startsWith('/admin/superset')) {
            const action = to.path.includes('/create')
                ? 'buat'
                : to.path.includes('/edit')
                    ? 'ubah'
                    : 'lihat'
            if (!hasPermission('superset', action)) {
                return next('/dashboard')
            }
        } else if (to.path.startsWith('/admin/logs')) {
            if (!hasPermission('log', 'lihat')) {
                return next('/dashboard')
            }
        } else {
            return next('/dashboard')
        }
    }

    next()
})

export default router
