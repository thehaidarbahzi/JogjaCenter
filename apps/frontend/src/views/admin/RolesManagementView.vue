<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { onBeforeRouteLeave, useRouter } from 'vue-router'
import {
  ShieldAlert,
  Info,
  Check,
} from 'lucide-vue-next'
import BaseSelect from '@/components/common/BaseSelect.vue'
import ConfirmDeleteModal from '@/components/common/ConfirmDeleteModal.vue'
import { userService } from '@/services/userServices'
import { preferenceService } from '@/services/preferenceService'
import { refreshAuthPermissions } from '@/composables/useAuth'

type SettingBasis = 'role' | 'user'

const basis = ref<SettingBasis>('role')

// Roles fetched dynamically from backend (Superadmin excluded: always retains full access)
const roles = ref<Array<{ id: string; name: string }>>([
  { id: 'admin', name: 'Admin' },
  { id: 'user', name: 'User' },
])

export interface RoleUserItem {
  id: number
  name: string
  email: string
  roleId: string
  roles: string[]
}

const users = ref<RoleUserItem[]>([])

const selectedRoleId = ref('admin')
const selectedUserId = ref<number | null>(null)
const router = useRouter()
const isSaving = ref(false)
const isResetting = ref(false)
const isResetModalOpen = ref(false)
const isSaveModalOpen = ref(false)
const isLeaveModalOpen = ref(false)
const isDirty = ref(false)
const pendingLeaveRoute = ref<string | null>(null)
const saveSuccess = ref(false)
const saveError = ref('')
const successMessage = ref('Perubahan hak akses berhasil disimpan.')

// Module permission interface
export interface ModulePermission {
  key: string
  name: string
  note: string
  lihat: boolean
  buat: boolean
  ubah: boolean
  hapus: boolean
  hasBuat?: boolean
  hasUbah?: boolean
  hasHapus?: boolean
}

// System factory default permissions per role (SRS compliant)
const defaultRolePermissionsTemplate: Record<string, ModulePermission[]> = {
  admin: [
    { key: 'katalog', name: 'Dashboard', note: 'Akses melihat katalog dashboard', lihat: true, buat: false, ubah: false, hapus: false, hasBuat: false, hasUbah: false, hasHapus: false },
    { key: 'user', name: 'Kelola Pengguna', note: 'Akun pengguna dan undangan', lihat: true, buat: true, ubah: true, hapus: true },
    { key: 'kategori', name: 'Kelola Kategori', note: 'Kategori dan pengelompokan dashboard', lihat: true, buat: true, ubah: true, hapus: true },
    { key: 'dashboard', name: 'Kelola Dashboard', note: 'Dashboard publik dan internal', lihat: true, buat: true, ubah: true, hapus: true },
    { key: 'superset', name: 'Superset', note: 'Koneksi, sinkronisasi, workspace', lihat: true, buat: true, ubah: true, hapus: true },
    { key: 'preferensi', name: 'Preferensi', note: 'Identitas, warna, banner, footer', lihat: false, buat: false, ubah: false, hapus: false, hasBuat: false, hasUbah: true, hasHapus: true },
    { key: 'log', name: 'Log Aktivitas', note: 'Audit event dan monitoring log', lihat: true, buat: false, ubah: false, hapus: false, hasBuat: false, hasUbah: false, hasHapus: false },
  ],
  user: [
    { key: 'katalog', name: 'Dashboard', note: 'Akses melihat katalog dashboard', lihat: true, buat: false, ubah: false, hapus: false, hasBuat: false, hasUbah: false, hasHapus: false },
    { key: 'user', name: 'Kelola Pengguna', note: 'Akun pengguna dan undangan', lihat: false, buat: false, ubah: false, hapus: false },
    { key: 'kategori', name: 'Kelola Kategori', note: 'Kategori dan pengelompokan dashboard', lihat: false, buat: false, ubah: false, hapus: false },
    { key: 'dashboard', name: 'Kelola Dashboard', note: 'Dashboard publik dan internal', lihat: false, buat: false, ubah: false, hapus: false },
    { key: 'superset', name: 'Superset', note: 'Koneksi, sinkronisasi, workspace', lihat: false, buat: false, ubah: false, hapus: false },
    { key: 'preferensi', name: 'Preferensi', note: 'Identitas, warna, banner, footer', lihat: false, buat: false, ubah: false, hapus: false, hasBuat: false, hasUbah: true, hasHapus: true },
    { key: 'log', name: 'Log Aktivitas', note: 'Audit event dan monitoring log', lihat: false, buat: false, ubah: false, hapus: false, hasBuat: false, hasUbah: false, hasHapus: false },
  ],
}

// Initial permissions per role
const rolePermissions = ref<Record<string, ModulePermission[]>>({
  admin: JSON.parse(JSON.stringify(defaultRolePermissionsTemplate.admin)),
  user: JSON.parse(JSON.stringify(defaultRolePermissionsTemplate.user)),
})

// Unchecked / default blank permissions for when no user is selected
const blankPermissions: ModulePermission[] = [
  { key: 'katalog', name: 'Dashboard', note: 'Akses melihat katalog dashboard', lihat: false, buat: false, ubah: false, hapus: false, hasBuat: false, hasUbah: false, hasHapus: false },
  { key: 'user', name: 'Kelola Pengguna', note: 'Akun pengguna dan undangan', lihat: false, buat: false, ubah: false, hapus: false },
  { key: 'kategori', name: 'Kelola Kategori', note: 'Kategori dan pengelompokan dashboard', lihat: false, buat: false, ubah: false, hapus: false },
  { key: 'dashboard', name: 'Kelola Dashboard', note: 'Dashboard publik dan internal', lihat: false, buat: false, ubah: false, hapus: false },
  { key: 'superset', name: 'Superset', note: 'Koneksi, sinkronisasi, workspace', lihat: false, buat: false, ubah: false, hapus: false },
  { key: 'preferensi', name: 'Preferensi', note: 'Identitas, warna, banner, footer', lihat: false, buat: false, ubah: false, hapus: false, hasBuat: false, hasUbah: true, hasHapus: true },
  { key: 'log', name: 'Log Aktivitas', note: 'Audit event dan monitoring log', lihat: false, buat: false, ubah: false, hapus: false, hasBuat: false, hasUbah: false, hasHapus: false },
]

// Explicit per-user permission overrides (only populated for customized users)
const userPermissions = ref<Record<number, ModulePermission[]>>({})
const activeUserMatrix = ref<ModulePermission[]>(JSON.parse(JSON.stringify(blankPermissions)))

function normalizeRoleKey(raw?: string): 'superadmin' | 'admin' | 'user' {
  const r = (raw || '').toLowerCase()
  if (r.includes('super')) return 'superadmin'
  if (r.includes('admin')) return 'admin'
  return 'user'
}

function getInheritedRoleMatrix(user: RoleUserItem): ModulePermission[] {
  const roleKeys = user.roles?.length ? user.roles : [user.roleId || 'user']
  const baseTemplate = defaultRolePermissionsTemplate.user
  const merged: ModulePermission[] = baseTemplate.map((m) => ({
    ...m,
    lihat: false,
    buat: false,
    ubah: false,
    hapus: false,
  }))

  for (const rKey of roleKeys) {
    const src = rolePermissions.value[rKey] || defaultRolePermissionsTemplate[rKey] || defaultRolePermissionsTemplate.user
    merged.forEach((mod, idx) => {
      const found = src.find((s) => s.key === mod.key)
      if (found) {
        merged[idx].lihat = merged[idx].lihat || Boolean(found.lihat)
        merged[idx].buat = merged[idx].buat || Boolean(found.buat)
        merged[idx].ubah = merged[idx].ubah || Boolean(found.ubah)
        merged[idx].hapus = merged[idx].hapus || Boolean(found.hapus)
      }
    })
  }

  return merged
}

function matricesEqual(a: ModulePermission[], b: ModulePermission[]): boolean {
  if (a.length !== b.length) return false
  return a.every((modA) => {
    const modB = b.find((m) => m.key === modA.key)
    if (!modB) return false
    return (
      Boolean(modA.lihat) === Boolean(modB.lihat) &&
      Boolean(modA.buat) === Boolean(modB.buat) &&
      Boolean(modA.ubah) === Boolean(modB.ubah) &&
      Boolean(modA.hapus) === Boolean(modB.hapus)
    )
  })
}

function syncActiveUserMatrix() {
  if (!selectedUserId.value || !selectedUser.value) {
    activeUserMatrix.value = JSON.parse(JSON.stringify(blankPermissions))
    return
  }
  const existingOverride = userPermissions.value[selectedUserId.value]
  if (existingOverride) {
    activeUserMatrix.value = JSON.parse(JSON.stringify(existingOverride))
  } else {
    activeUserMatrix.value = getInheritedRoleMatrix(selectedUser.value)
  }
}

watch([selectedUserId, basis], () => {
  syncActiveUserMatrix()
})

function mergeWithTemplate(savedList: ModulePermission[] | undefined, template: ModulePermission[]): ModulePermission[] {
  if (!Array.isArray(savedList)) {
    return JSON.parse(JSON.stringify(template))
  }
  return template.map((tpl) => {
    const found = savedList.find((item) => item.key === tpl.key)
    if (!found) return { ...tpl }
    return {
      ...found,
      ...tpl,
      lihat: Boolean(found.lihat),
      buat: tpl.hasBuat === false ? false : Boolean(found.buat),
      ubah: tpl.hasUbah === false ? false : Boolean(found.ubah),
      hapus: tpl.hasHapus === false ? false : Boolean(found.hapus),
    }
  })
}

onMounted(async () => {
  // 1. Load dynamic roles from backend (excluding superadmin)
  try {
    const backendRoles = await userService.getRoles().catch(() => [])
    const filteredRoles = backendRoles
      .map((r) => ({
        id: String(r.name || '').toLowerCase().trim(),
        name: String(r.name || '').trim(),
      }))
      .filter((r) => r.id && !r.id.includes('super'))
      .map((r) => ({
        id: r.id,
        name: r.name.charAt(0).toUpperCase() + r.name.slice(1),
      }))
    if (filteredRoles.length > 0) {
      roles.value = filteredRoles
      if (!roles.value.some((r) => r.id === selectedRoleId.value)) {
        selectedRoleId.value = roles.value[0].id
      }
    }
  } catch {
    // keep default roles fallback
  }

  // 2. Load persisted permission matrices FIRST before initializing user UI state
  try {
    const prefs = await preferenceService.getAll().catch(() => [])
    const saved = prefs.find((p) => p.key === 'role_permissions')
    if (saved && saved.value) {
      const parsed = typeof saved.value === 'string' ? JSON.parse(saved.value) : saved.value
      if (parsed.rolePermissions) {
        const nextRolePerms: Record<string, ModulePermission[]> = {}
        for (const roleItem of roles.value) {
          const tpl = defaultRolePermissionsTemplate[roleItem.id] || defaultRolePermissionsTemplate.user
          nextRolePerms[roleItem.id] = mergeWithTemplate(parsed.rolePermissions[roleItem.id], tpl)
        }
        rolePermissions.value = nextRolePerms
      }
      if (parsed.userPermissions && typeof parsed.userPermissions === 'object') {
        const mergedUsers: Record<number, ModulePermission[]> = {}
        for (const [uid, list] of Object.entries(parsed.userPermissions)) {
          if (Array.isArray(list)) {
            mergedUsers[Number(uid)] = mergeWithTemplate(list as ModulePermission[], blankPermissions)
          }
        }
        userPermissions.value = mergedUsers
      }
    }
  } catch (err) {
    console.warn('Gagal memuat pengaturan izin dari preferensi:', err)
  }

  // 3. Load real registered users from backend API (exclude unactivated invitations & superadmins)
  try {
    const list = await userService.getUsers()
    if (Array.isArray(list)) {
      users.value = list
        .filter((u: any) => !u.isInvitation && typeof u.id === 'number')
        .map((u: any) => {
          const rolesList = Array.isArray(u.roles) && u.roles.length > 0
            ? u.roles.map((r: string) => normalizeRoleKey(r))
            : [normalizeRoleKey(u.role)]
          const primaryRole = rolesList.includes('superadmin')
            ? 'superadmin'
            : rolesList.includes('admin')
              ? 'admin'
              : 'user'
          return {
            id: u.id,
            name: u.name,
            email: u.email,
            roleId: primaryRole,
            roles: rolesList,
          }
        })
        .filter((u) => !u.roles.includes('superadmin'))
    }
  } catch (err) {
    console.warn('Gagal memuat pengguna di RolesManagementView:', err)
    users.value = []
  }

  syncActiveUserMatrix()
})

const selectedRole = computed(() => roles.value.find((r) => r.id === selectedRoleId.value))
const selectedUser = computed(() => users.value.find((u) => u.id === selectedUserId.value))

const currentMatrix = computed(() => {
  if (basis.value === 'role') {
    return rolePermissions.value[selectedRoleId.value] || rolePermissions.value.admin
  } else {
    if (!selectedUserId.value) return blankPermissions
    return activeUserMatrix.value
  }
})

const matrixTitle = computed(() => {
  if (basis.value === 'role') {
    return `Matriks izin • ${selectedRole.value?.name || 'Admin'}`
  } else {
    if (!selectedUser.value) return 'Matriks izin • Belum dipilih'
    return `Matriks izin • ${selectedUser.value.name}`
  }
})

const matrixDescription = computed(() => {
  if (basis.value === 'user' && !selectedUser.value) {
    return 'Pilih user terlebih dahulu untuk menampilkan dan mengatur izin.'
  }
  return 'Tentukan aksi yang diizinkan untuk setiap modul sistem.'
})

const isSaveDisabled = computed(() => {
  return basis.value === 'user' && !selectedUserId.value
})

function pruneUnchangedUserOverrides() {
  for (const key of Object.keys(userPermissions.value)) {
    const uid = Number(key)
    const targetUser = users.value.find((u) => u.id === uid)
    if (!targetUser) continue
    const inherited = getInheritedRoleMatrix(targetUser)
    if (matricesEqual(userPermissions.value[uid], inherited)) {
      delete userPermissions.value[uid]
    }
  }
}

async function handleReset() {
  if (isSaveDisabled.value || isSaving.value || isResetting.value) return
  isResetting.value = true
  saveError.value = ''
  saveSuccess.value = false

  try {
    if (basis.value === 'role') {
      const def = defaultRolePermissionsTemplate[selectedRoleId.value]
      if (def) {
        rolePermissions.value[selectedRoleId.value] = JSON.parse(JSON.stringify(def))
      }
    } else if (basis.value === 'user' && selectedUserId.value) {
      // Clear per-user override so user inherits from rolePermissions again
      delete userPermissions.value[selectedUserId.value]
      syncActiveUserMatrix()
    }

    pruneUnchangedUserOverrides()

    // Persist full permission matrices to backend preferences store
    const allPrefs = await preferenceService.getAll().catch(() => [])
    await preferenceService.upsert(
      'role_permissions',
      {
        rolePermissions: rolePermissions.value,
        userPermissions: userPermissions.value,
        updatedAt: new Date().toISOString(),
      },
      allPrefs,
    )
    await refreshAuthPermissions(true)
    isDirty.value = false

    successMessage.value = 'Hak akses berhasil dikembalikan ke pengaturan awal.'
    saveSuccess.value = true
    setTimeout(() => {
      saveSuccess.value = false
      successMessage.value = 'Perubahan hak akses berhasil disimpan.'
    }, 3500)
  } catch (err: any) {
    console.error('Gagal mereset hak akses:', err)
    saveError.value = err.response?.data?.message || 'Gagal mengembalikan hak akses ke bawaan.'
    setTimeout(() => {
      saveError.value = ''
    }, 4000)
  } finally {
    isResetting.value = false
  }
}

async function handleSave() {
  if (isSaveDisabled.value || isSaving.value || isResetting.value) return
  isSaving.value = true
  saveError.value = ''
  saveSuccess.value = false

  try {
    pruneUnchangedUserOverrides()

    // Persist full permission matrices in backend preferences store
    const allPrefs = await preferenceService.getAll().catch(() => [])
    await preferenceService.upsert(
      'role_permissions',
      {
        rolePermissions: rolePermissions.value,
        userPermissions: userPermissions.value,
        updatedAt: new Date().toISOString(),
      },
      allPrefs,
    )
    await refreshAuthPermissions(true)
    isDirty.value = false

    successMessage.value = 'Perubahan hak akses berhasil disimpan.'
    saveSuccess.value = true
    setTimeout(() => {
      saveSuccess.value = false
    }, 3000)
  } catch (err: any) {
    console.error('Gagal menyimpan hak akses:', err)
    saveError.value = err.response?.data?.message || 'Gagal menyimpan konfigurasi hak akses.'
    setTimeout(() => {
      saveError.value = ''
    }, 4000)
  } finally {
    isSaving.value = false
  }
}

function togglePermission(item: ModulePermission, field: 'lihat' | 'buat' | 'ubah' | 'hapus') {
  if (basis.value === 'user' && !selectedUserId.value) return
  if (field === 'buat' && item.hasBuat === false) return
  if (field === 'ubah' && item.hasUbah === false) return
  if (field === 'hapus' && item.hasHapus === false) return

  // Cannot turn off View (lihat) while Create, Update, or Delete/Reset is still active
  if (field === 'lihat' && item.lihat && (item.buat || item.ubah || item.hapus)) {
    return
  }

  const nextVal = !item[field]
  item[field] = nextVal

  // Enabling Create, Update, or Delete/Reset also enables View (lihat)
  if (field !== 'lihat' && nextVal) {
    item.lihat = true
  }
  isDirty.value = true

  if (basis.value === 'user' && selectedUser.value) {
    const uid = selectedUser.value.id
    const inherited = getInheritedRoleMatrix(selectedUser.value)
    if (matricesEqual(activeUserMatrix.value, inherited)) {
      delete userPermissions.value[uid]
    } else {
      userPermissions.value[uid] = JSON.parse(JSON.stringify(activeUserMatrix.value))
    }
  }
}

onBeforeRouteLeave((to) => {
  if (isDirty.value && !isSaving.value && !isResetting.value) {
    pendingLeaveRoute.value = to.fullPath
    isLeaveModalOpen.value = true
    return false
  }
})

function confirmLeavePage() {
  isDirty.value = false
  isLeaveModalOpen.value = false
  if (pendingLeaveRoute.value) {
    const target = pendingLeaveRoute.value
    pendingLeaveRoute.value = null
    router.push(target)
  }
}
</script>

<template>
  <div class="flex flex-col gap-[16px] w-full max-w-[1200px] font-sans">
    <!-- Page header -->
    <div class="flex flex-col gap-[8px] w-full">
      <!-- Title group -->
      <div class="flex flex-col gap-[4px] w-full">
        <h1 class="text-[28px] font-bold leading-[36px] text-[#0f172a]">
          Kelola Hak Akses
        </h1>
        <p class="text-[14px] font-normal leading-[22px] text-[#475569]">
          Pilih role atau user, lalu atur matriks izin untuk modul yang diizinkan.
        </p>
      </div>

      <!-- Notification Toast for Roles View -->
      <transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0 -translate-y-1"
        enter-to-class="opacity-100 translate-y-0"
      >
        <div
          v-if="saveSuccess || saveError"
          :class="[
            'p-3.5 rounded-[8px] text-[13px] font-medium flex items-center justify-between shadow-xs',
            saveSuccess
              ? 'bg-emerald-50 border border-emerald-200 text-emerald-800'
              : 'bg-rose-50 border border-rose-200 text-rose-800',
          ]"
        >
          <span>{{ saveSuccess ? successMessage : saveError }}</span>
          <button
            type="button"
            @click="saveSuccess = false; saveError = ''"
            class="cursor-pointer font-bold ml-2 text-base leading-none hover:opacity-75"
          >
            ×
          </button>
        </div>
      </transition>

      <!-- Basis selection -->
      <div class="flex flex-col gap-[8px] w-full">
        <span class="text-[14px] font-medium leading-[20px] text-[#0f172a]">
          Basis pengaturan
        </span>
        <div class="flex items-center gap-[8px]">
          <button
            type="button"
            @click="basis = 'role'"
            :class="[
              'h-[40px] px-4 py-2.5 rounded-[8px] text-[14px] font-medium leading-[20px] transition cursor-pointer flex items-center justify-center',
              basis === 'role'
                ? 'bg-[#2952cc] text-white'
                : 'bg-white border border-[#e2e8f0] text-[#475569] hover:text-[#0f172a]',
            ]"
          >
            By Role
          </button>
          <button
            type="button"
            @click="basis = 'user'"
            :class="[
              'h-[40px] px-4 py-2.5 rounded-[8px] text-[14px] font-medium leading-[20px] transition cursor-pointer flex items-center justify-center',
              basis === 'user'
                ? 'bg-[#2952cc] text-white'
                : 'bg-white border border-[#e2e8f0] text-[#475569] hover:text-[#0f172a]',
            ]"
          >
            By User
          </button>
        </div>
      </div>

      <!-- Subject selection -->
      <div class="flex flex-col gap-[8px] w-full">
        <!-- Selection card container -->
        <div class="w-full min-h-[104px] p-4 bg-white border border-[#e2e8f0] rounded-[12px] flex items-center">
          <!-- Role selection (By Role) -->
          <div v-if="basis === 'role'" class="w-full max-w-[280px] flex flex-col gap-[4px]">
            <label class="text-[14px] font-medium leading-[20px] text-[#0f172a]">
              Pilih role
            </label>
            <BaseSelect
              v-model="selectedRoleId"
              aria-label="Pilih role"
              :options="roles.map((r) => ({ label: r.name, value: r.id }))"
            />
          </div>

          <!-- User selection (By User) -->
          <div v-else class="w-full max-w-[280px] flex flex-col gap-[4px]">
            <label class="text-[14px] font-medium leading-[20px] text-[#0f172a]">
              Pilih user
            </label>
            <BaseSelect
              v-model="selectedUserId"
              aria-label="Pilih user"
              placeholder="Pilih user"
              :options="[
                { label: 'Pilih user', value: null },
                ...users.map((u) => ({ label: u.name, value: u.id })),
              ]"
            />
          </div>
        </div>

        <!-- Helper row -->
        <div class="flex items-center gap-[8px] w-full h-[24px]">
          <div class="size-6 rounded-full bg-[#f1f5f9] flex items-center justify-center shrink-0">
            <Info class="size-3.5 text-[#64748b]" />
          </div>
          <span class="text-[12px] font-normal leading-[18px] text-[#475569]">
            Subjek harus dipilih terlebih dahulu sebelum mengisi matriks izin per modul.
          </span>
        </div>
      </div>

      <!-- Action row -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 w-full h-auto sm:h-[48px] py-1">
        <div class="flex flex-col gap-[2px]">
          <span class="text-[14px] font-medium leading-[20px] text-[#0f172a]">
            Langkah pengaturan
          </span>
          <span class="text-[12px] font-normal leading-[18px] text-[#475569]">
            1. Pilih basis pengaturan, 2. pilih subjek, 3. isi matriks izin, lalu simpan perubahan.
          </span>
        </div>

        <div class="flex items-center gap-3">
          <button
            type="button"
            @click="isResetModalOpen = true"
            :disabled="isSaveDisabled || isSaving || isResetting"
            class="h-[48px] w-[126px] rounded-[8px] font-medium text-[14px] leading-[20px] bg-[#d33027] hover:bg-red-700 active:bg-red-800 text-white disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer shrink-0 flex items-center justify-center transition"
          >
            <span v-if="!isResetting">Reset</span>
            <span v-else>Mereset...</span>
          </button>

          <button
            type="button"
            @click="isSaveModalOpen = true"
            :disabled="isSaveDisabled || isSaving || isResetting"
            :class="[
              'h-[48px] px-6 rounded-[8px] font-medium text-[14px] leading-[20px] flex items-center justify-center shrink-0 transition',
              isSaveDisabled || isSaving || isResetting
                ? 'bg-[#e2e8f0] text-[#64748b] cursor-not-allowed'
                : 'bg-[#2952cc] hover:bg-blue-700 active:bg-blue-800 text-white cursor-pointer',
            ]"
          >
            <span v-if="!isSaving">Simpan Perubahan</span>
            <span v-else>Menyimpan...</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Permission matrix -->
    <div class="w-full bg-white rounded-[12px] border border-[#e2e8f0] overflow-hidden">
      <!-- Matrix heading -->
      <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex flex-col gap-[2px]">
          <h2 class="text-[16px] font-semibold leading-[24px] text-[#0f172a]">
            {{ matrixTitle }}
          </h2>
          <p class="text-[12px] font-normal leading-[18px] text-[#64748b]">
            {{ basis === 'user' && !selectedUser ? matrixDescription : 'Centang izin yang diperlukan untuk setiap modul.' }}
          </p>
        </div>

        <span class="text-[12px] font-normal leading-[18px] text-[#64748b] shrink-0">
          Perubahan otomatis dicatat di Log Aktivitas
        </span>
      </div>

      <div class="w-full overflow-x-auto">
        <div class="min-w-[820px]">
          <!-- Matrix header -->
          <div class="h-[44px] px-4 bg-[#f1f5f9] border-y border-[#e2e8f0] flex items-center gap-2 text-[12px] font-normal text-[#475569]">
            <div class="w-[290px] shrink-0">
              MODUL
            </div>
            <div class="flex-1 min-w-[120px] sm:w-[196px]">
              LIHAT
            </div>
            <div class="flex-1 min-w-[120px] sm:w-[196px]">
              BUAT
            </div>
            <div class="flex-1 min-w-[120px] sm:w-[196px]">
              UBAH
            </div>
            <div class="flex-1 min-w-[120px] sm:w-[196px]">
              HAPUS/RESET
            </div>
          </div>

          <!-- Permission rows -->
          <div class="divide-y divide-[#e2e8f0]">
            <div
              v-for="item in currentMatrix"
              :key="item.key"
              class="h-[60px] px-4 flex items-center gap-2 hover:bg-[#f8fafc]/50 transition"
            >
              <!-- Module name and note -->
              <div class="w-[290px] shrink-0 flex flex-col justify-center gap-0.5">
                <span class="text-[14px] font-medium leading-[20px] text-[#0f172a]">
                  {{ item.name }}
                </span>
                <span class="text-[12px] font-normal leading-[18px] text-[#64748b]">
                  {{ item.note }}
                </span>
              </div>

              <!-- LIHAT -->
              <div class="flex-1 min-w-[120px] sm:w-[196px] flex items-center justify-start">
                <button
                  type="button"
                  @click="togglePermission(item, 'lihat')"
                  :disabled="item.lihat && (item.buat || item.ubah || item.hapus)"
                  :title="item.lihat && (item.buat || item.ubah || item.hapus) ? 'Nonaktifkan Buat, Ubah, atau Hapus/Reset terlebih dahulu' : undefined"
                  :class="[
                    'inline-flex items-center gap-2 select-none group',
                    item.lihat && (item.buat || item.ubah || item.hapus) ? 'cursor-not-allowed opacity-80' : 'cursor-pointer',
                  ]"
                >
                  <div
                    :class="[
                      'size-5 rounded-[4px] flex items-center justify-center transition border',
                      item.lihat
                        ? 'bg-[#2952cc] border-[#2952cc] text-white'
                        : 'bg-white border-[#e2e8f0] group-hover:border-slate-400',
                    ]"
                  >
                    <Check v-if="item.lihat" class="size-3.5 stroke-[2.5]" />
                  </div>
                  <span class="text-[14px] leading-[22px] text-[#0f172a]">Aktif</span>
                </button>
              </div>

              <!-- BUAT -->
              <div class="flex-1 min-w-[120px] sm:w-[196px] flex items-center justify-start">
                <button
                  v-if="item.hasBuat !== false"
                  type="button"
                  @click="togglePermission(item, 'buat')"
                  class="inline-flex items-center gap-2 cursor-pointer select-none group"
                >
                  <div
                    :class="[
                      'size-5 rounded-[4px] flex items-center justify-center transition border',
                      item.buat
                        ? 'bg-[#2952cc] border-[#2952cc] text-white'
                        : 'bg-white border-[#e2e8f0] group-hover:border-slate-400',
                    ]"
                  >
                    <Check v-if="item.buat" class="size-3.5 stroke-[2.5]" />
                  </div>
                  <span class="text-[14px] leading-[22px] text-[#0f172a]">Aktif</span>
                </button>
              </div>

              <!-- UBAH -->
              <div class="flex-1 min-w-[120px] sm:w-[196px] flex items-center justify-start">
                <button
                  v-if="item.hasUbah !== false"
                  type="button"
                  @click="togglePermission(item, 'ubah')"
                  class="inline-flex items-center gap-2 cursor-pointer select-none group"
                >
                  <div
                    :class="[
                      'size-5 rounded-[4px] flex items-center justify-center transition border',
                      item.ubah
                        ? 'bg-[#2952cc] border-[#2952cc] text-white'
                        : 'bg-white border-[#e2e8f0] group-hover:border-slate-400',
                    ]"
                  >
                    <Check v-if="item.ubah" class="size-3.5 stroke-[2.5]" />
                  </div>
                  <span class="text-[14px] leading-[22px] text-[#0f172a]">Aktif</span>
                </button>
              </div>

              <!-- HAPUS -->
              <div class="flex-1 min-w-[120px] sm:w-[196px] flex items-center justify-start">
                <button
                  v-if="item.hasHapus !== false"
                  type="button"
                  @click="togglePermission(item, 'hapus')"
                  class="inline-flex items-center gap-2 cursor-pointer select-none group"
                >
                  <div
                    :class="[
                      'size-5 rounded-[4px] flex items-center justify-center transition border',
                      item.hapus
                        ? 'bg-[#2952cc] border-[#2952cc] text-white'
                        : 'bg-white border-[#e2e8f0] group-hover:border-slate-400',
                    ]"
                  >
                    <Check v-if="item.hapus" class="size-3.5 stroke-[2.5]" />
                  </div>
                  <span class="text-[14px] leading-[22px] text-[#0f172a]">Aktif</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Security note -->
    <div class="w-full min-h-[72px] p-4 bg-[#fef3c7] rounded-[8px] flex items-start sm:items-center gap-3">
      <ShieldAlert class="size-[22px] text-[#b45309] shrink-0 mt-0.5 sm:mt-0" />
      <div class="flex flex-col gap-0.5">
        <span class="text-[14px] font-medium leading-[20px] text-[#b45309]">
          Catatan keamanan
        </span>
        <span class="text-[12px] font-normal leading-[18px] text-[#475569]">
          Tinjau izin Lihat, Buat, Ubah, dan Hapus untuk setiap modul sebelum menyimpan perubahan.
        </span>
      </div>
    </div>

    <!-- Reset Confirmation Modal -->
    <ConfirmDeleteModal
      :is-open="isResetModalOpen"
      title="Reset Hak Akses?"
      :message="`Hak akses untuk ${basis === 'role' ? `peran ${selectedRoleId.toUpperCase()}` : 'pengguna terpilih'} akan dikembalikan ke pengaturan awal sistem.`"
      confirm-text="Reset"
      cancel-text="Batal"
      :is-loading="isResetting"
      @confirm="isResetModalOpen = false; handleReset()"
      @cancel="isResetModalOpen = false"
    />

    <!-- Save Confirmation Modal -->
    <ConfirmDeleteModal
      :is-open="isSaveModalOpen"
      title="Simpan Perubahan?"
      :message="`Terapkan perubahan matriks hak akses untuk ${basis === 'role' ? `peran ${selectedRoleId.toUpperCase()}` : 'pengguna terpilih'} sekarang?`"
      confirm-text="Simpan"
      cancel-text="Batal"
      confirm-variant="primary"
      :is-loading="isSaving"
      @confirm="isSaveModalOpen = false; handleSave()"
      @cancel="isSaveModalOpen = false"
    />

    <!-- Unsaved Changes Modal -->
    <ConfirmDeleteModal
      :is-open="isLeaveModalOpen"
      title="Buang Perubahan?"
      message="Perubahan hak akses belum disimpan. Apakah Anda yakin ingin meninggalkan halaman ini?"
      confirm-text="Tinggalkan"
      cancel-text="Batal"
      @confirm="confirmLeavePage"
      @cancel="isLeaveModalOpen = false; pendingLeaveRoute = null"
    />
  </div>
</template>
