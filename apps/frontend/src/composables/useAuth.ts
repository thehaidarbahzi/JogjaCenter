import { ref, computed } from 'vue'
import { authService, type EffectivePermissions } from '@/services/authService'

export type UserRole = 'Superadmin' | 'Admin' | 'User'
export type ModuleKey = 'katalog' | 'dashboard' | 'kategori' | 'superset' | 'user' | 'preferensi' | 'log'
export type PermissionAction = 'lihat' | 'buat' | 'ubah' | 'hapus'

export interface AuthUser {
  id?: number | string
  email?: string
  username?: string
  name: string
  initials: string
  role: UserRole
  roles?: UserRole[]
  permissions?: EffectivePermissions
}

const currentUser = ref<AuthUser | null>(null)
const token = ref<string | null>(null)
let lastPermissionsSyncAt = 0
let inFlightPermissionsSync: Promise<void> | null = null
let storageListenerAttached = false

export function getStoredToken(): string | null {
  return localStorage.getItem('token') || sessionStorage.getItem('token')
}

export function getStoredUserRaw(): string | null {
  if (localStorage.getItem('token')) {
    return localStorage.getItem('user')
  }
  if (sessionStorage.getItem('token')) {
    return sessionStorage.getItem('user')
  }
  return localStorage.getItem('user') || sessionStorage.getItem('user')
}

function getActiveStorage(): Storage {
  if (sessionStorage.getItem('token') && !localStorage.getItem('token')) {
    return sessionStorage
  }
  return localStorage
}

function ensureAuthListeners() {
  if (storageListenerAttached || typeof window === 'undefined') return
  storageListenerAttached = true
  window.addEventListener('storage', (event) => {
    if (event.key === 'token' || event.key === 'user' || event.key === null) {
      syncUserFromStorage()
    }
  })
  window.addEventListener('auth:cleared', () => {
    currentUser.value = null
    token.value = null
    lastPermissionsSyncAt = 0
  })
}

const defaultPermissionsByRole: Record<UserRole, EffectivePermissions> = {
  Superadmin: {
    katalog: { lihat: true, buat: false, ubah: false, hapus: false },
    dashboard: { lihat: true, buat: true, ubah: true, hapus: true },
    kategori: { lihat: true, buat: true, ubah: true, hapus: true },
    superset: { lihat: true, buat: true, ubah: true, hapus: true },
    user: { lihat: true, buat: true, ubah: true, hapus: true },
    preferensi: { lihat: true, buat: false, ubah: false, hapus: false },
    log: { lihat: true, buat: false, ubah: false, hapus: false },
  },
  Admin: {
    katalog: { lihat: true, buat: false, ubah: false, hapus: false },
    dashboard: { lihat: true, buat: true, ubah: true, hapus: true },
    kategori: { lihat: true, buat: true, ubah: true, hapus: true },
    superset: { lihat: true, buat: true, ubah: true, hapus: true },
    user: { lihat: true, buat: true, ubah: true, hapus: true },
    preferensi: { lihat: true, buat: false, ubah: false, hapus: false },
    log: { lihat: true, buat: false, ubah: false, hapus: false },
  },
  User: {
    katalog: { lihat: true, buat: false, ubah: false, hapus: false },
    dashboard: { lihat: true, buat: false, ubah: false, hapus: false },
    kategori: { lihat: false, buat: false, ubah: false, hapus: false },
    superset: { lihat: false, buat: false, ubah: false, hapus: false },
    user: { lihat: false, buat: false, ubah: false, hapus: false },
    preferensi: { lihat: false, buat: false, ubah: false, hapus: false },
    log: { lihat: false, buat: false, ubah: false, hapus: false },
  },
}

export function normalizeRole(raw?: string): UserRole {
  const r = (raw || '').toLowerCase().trim()
  if (r.includes('super')) return 'Superadmin'
  if (r.includes('admin')) return 'Admin'
  return 'User'
}

export function syncUserFromStorage(): AuthUser | null {
  ensureAuthListeners()
  try {
    const rawToken = getStoredToken()
    const rawUser = getStoredUserRaw()
    token.value = rawToken

    // A user is ONLY authenticated if both token and user exist in storage
    if (rawToken && rawUser) {
      const parsed = JSON.parse(rawUser)
      const parsedRoles: UserRole[] = Array.isArray(parsed.roles) && parsed.roles.length > 0
        ? parsed.roles.map((r: string) => normalizeRole(r))
        : [normalizeRole(parsed.role)]
      const role = parsedRoles.includes('Superadmin')
        ? 'Superadmin'
        : parsedRoles.includes('Admin')
          ? 'Admin'
          : normalizeRole(parsed.role)
      const name = parsed.name || parsed.fullname || 'User'
      const initials = parsed.initials || (name ? name.substring(0, 2).toUpperCase() : 'U')

      currentUser.value = {
        id: parsed.id,
        email: parsed.email,
        username: parsed.username,
        name,
        initials,
        role,
        roles: parsedRoles,
        permissions: parsed.permissions,
      }
    } else {
      currentUser.value = null
    }
  } catch {
    currentUser.value = null
  }
  return currentUser.value
}

export async function refreshAuthPermissions(force = false): Promise<void> {
  syncUserFromStorage()
  const rawToken = token.value
  if (!rawToken || !currentUser.value) {
    return
  }

  const now = Date.now()
  if (!force && now - lastPermissionsSyncAt < 5000) {
    return
  }

  if (inFlightPermissionsSync) {
    return inFlightPermissionsSync
  }

  inFlightPermissionsSync = (async () => {
    try {
      const me = await authService.me()
      if (me && currentUser.value) {
        const updatedRoles: UserRole[] = me.roles?.length
          ? me.roles.map((r: string) => normalizeRole(r))
          : currentUser.value.roles || [currentUser.value.role]
        const updatedRole: UserRole = updatedRoles.includes('Superadmin')
          ? 'Superadmin'
          : updatedRoles.includes('Admin')
            ? 'Admin'
            : updatedRoles[0] || currentUser.value.role
        const updatedName = me.fullname || currentUser.value.name
        const updatedUser: AuthUser = {
          ...currentUser.value,
          id: me.id ?? currentUser.value.id,
          email: me.email ?? currentUser.value.email,
          username: me.username ?? currentUser.value.username,
          name: updatedName,
          initials: updatedName ? updatedName.substring(0, 2).toUpperCase() : currentUser.value.initials,
          role: updatedRole,
          roles: updatedRoles,
          permissions: me.permissions ?? currentUser.value.permissions,
        }
        currentUser.value = updatedUser
        getActiveStorage().setItem('user', JSON.stringify(updatedUser))
        lastPermissionsSyncAt = Date.now()
      }
    } catch {
      // Keep cached storage state when offline or transient failure
    } finally {
      inFlightPermissionsSync = null
    }
  })()

  return inFlightPermissionsSync
}

// Initial sync on module evaluation
syncUserFromStorage()

export function useAuth() {
  // Sync on composable invocation to ensure fresh state
  syncUserFromStorage()

  const isAuthenticated = computed(() => !!token.value && !!currentUser.value)
  const userRoles = computed<UserRole[]>(() => {
    if (!isAuthenticated.value || !currentUser.value) return []
    return currentUser.value.roles?.length ? currentUser.value.roles : [currentUser.value.role]
  })
  const isSuperadmin = computed(() => userRoles.value.includes('Superadmin'))
  const isAdmin = computed(() => userRoles.value.includes('Admin'))
  const isUser = computed(() => isAuthenticated.value && !isSuperadmin.value && !isAdmin.value)

  const effectivePermissions = computed<EffectivePermissions>(() => {
    if (!isAuthenticated.value || !currentUser.value) {
      return defaultPermissionsByRole.User
    }
    if (isSuperadmin.value) {
      return defaultPermissionsByRole.Superadmin
    }

    // Aggregate defaults across all attached roles (logical OR)
    const roleDefaults: EffectivePermissions = {
      katalog: { lihat: false, buat: false, ubah: false, hapus: false },
      dashboard: { lihat: false, buat: false, ubah: false, hapus: false },
      kategori: { lihat: false, buat: false, ubah: false, hapus: false },
      superset: { lihat: false, buat: false, ubah: false, hapus: false },
      user: { lihat: false, buat: false, ubah: false, hapus: false },
      preferensi: { lihat: false, buat: false, ubah: false, hapus: false },
      log: { lihat: false, buat: false, ubah: false, hapus: false },
    }
    for (const r of userRoles.value) {
      const base = defaultPermissionsByRole[r] || defaultPermissionsByRole.User
      for (const mod of Object.keys(roleDefaults) as ModuleKey[]) {
        roleDefaults[mod].lihat = roleDefaults[mod].lihat || base[mod].lihat
        roleDefaults[mod].buat = roleDefaults[mod].buat || base[mod].buat
        roleDefaults[mod].ubah = roleDefaults[mod].ubah || base[mod].ubah
        roleDefaults[mod].hapus = roleDefaults[mod].hapus || base[mod].hapus
      }
    }

    const saved = currentUser.value.permissions
    if (!saved) {
      return roleDefaults
    }
    const merged: EffectivePermissions = { ...roleDefaults }
    for (const key of Object.keys(roleDefaults) as ModuleKey[]) {
      if (saved[key]) {
        merged[key] = { ...roleDefaults[key], ...saved[key] }
      }
    }
    return merged
  })

  function hasPermission(module: ModuleKey, action: PermissionAction = 'lihat'): boolean {
    if (!isAuthenticated.value) return false
    if (isSuperadmin.value) return true
    return Boolean(effectivePermissions.value[module]?.[action])
  }

  const hasDashboardWrite = computed(
    () => hasPermission('dashboard', 'buat') || hasPermission('dashboard', 'ubah') || hasPermission('dashboard', 'hapus')
  )
  const hasKategoriWrite = computed(
    () => hasPermission('kategori', 'buat') || hasPermission('kategori', 'ubah') || hasPermission('kategori', 'hapus')
  )

  // Dynamic module permissions backed by role_permissions matrix
  const canManageUsers = computed(() => hasPermission('user', 'lihat'))
  const canManageRoles = computed(() => isSuperadmin.value)
  const canManagePreferences = computed(() => hasPermission('preferensi', 'lihat'))

  // Category admin views: governed by 'kategori' module permissions
  const canViewParents = computed(() =>
    isSuperadmin.value || isAdmin.value ? hasPermission('kategori', 'lihat') : hasKategoriWrite.value
  )
  const canCreateParent = computed(() => hasPermission('kategori', 'buat'))
  const canEditParent = computed(() => hasPermission('kategori', 'ubah'))
  const canDeleteParent = computed(() => hasPermission('kategori', 'hapus'))
  const canManageDashboards = computed(() =>
    isSuperadmin.value || isAdmin.value ? hasPermission('dashboard', 'lihat') : hasDashboardWrite.value
  )
  const canViewLogs = computed(() => hasPermission('log', 'lihat'))
  const canManageSuperset = computed(() => hasPermission('superset', 'lihat'))

  // Dashboard catalog visibility (unauthenticated guests can view public catalog; logged-in users follow 'katalog.lihat')
  const canViewDashboardCatalog = computed(() =>
    !isAuthenticated.value ? true : hasPermission('katalog', 'lihat')
  )

  // Administration section in sidebar: visible whenever user has access to at least one admin module
  const canViewAdministration = computed(
    () =>
      isAuthenticated.value &&
      (canManageUsers.value ||
        canViewParents.value ||
        canManageDashboards.value ||
        canManageSuperset.value ||
        canManagePreferences.value ||
        canManageRoles.value ||
        canViewLogs.value)
  )

  function setCurrentUser(user: AuthUser | null, userToken?: string | null, remember = true) {
    currentUser.value = user
    token.value = userToken || null
    localStorage.removeItem('token')
    localStorage.removeItem('user')
    sessionStorage.removeItem('token')
    sessionStorage.removeItem('user')
    if (user && userToken) {
      const targetStorage = remember ? localStorage : sessionStorage
      targetStorage.setItem('token', userToken)
      targetStorage.setItem('user', JSON.stringify(user))
    }
  }

  function clearAuth() {
    currentUser.value = null
    token.value = null
    lastPermissionsSyncAt = 0
    localStorage.removeItem('token')
    localStorage.removeItem('user')
    sessionStorage.removeItem('token')
    sessionStorage.removeItem('user')
  }

  return {
    currentUser,
    isAuthenticated,
    isSuperadmin,
    isAdmin,
    isUser,
    effectivePermissions,
    hasPermission,
    canManageUsers,
    canManageRoles,
    canManagePreferences,
    canViewParents,
    canCreateParent,
    canEditParent,
    canDeleteParent,
    canManageDashboards,
    canViewLogs,
    canManageSuperset,
    canViewDashboardCatalog,
    canViewAdministration,
    syncUserFromStorage,
    refreshAuthPermissions,
    setCurrentUser,
    clearAuth,
  }
}
