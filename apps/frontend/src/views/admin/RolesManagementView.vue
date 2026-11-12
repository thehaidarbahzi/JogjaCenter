<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import {
  ShieldAlert,
  Info,
  ChevronDown,
  Check,
} from 'lucide-vue-next'
import { userService } from '@/services/userServices'
import { preferenceService } from '@/services/preferenceService'

type SettingBasis = 'role' | 'user'

const basis = ref<SettingBasis>('role')

// Predefined Roles
const roles = [
  { id: 'admin', name: 'Admin' },
  { id: 'superadmin', name: 'Superadmin' },
  { id: 'user', name: 'User' },
]

export interface RoleUserItem {
  id: number
  name: string
  email: string
  roleId: string
}

// Predefined Users with fallback
const users = ref<RoleUserItem[]>([
  { id: 1, name: 'Ayu Prameswari', email: 'ayu@jogjakota.go.id', roleId: 'superadmin' },
  { id: 2, name: 'Bima Saputra', email: 'bima@jogjakota.go.id', roleId: 'admin' },
  { id: 3, name: 'Citra Ningrum', email: 'citra@jogjakota.go.id', roleId: 'user' },
  { id: 4, name: 'Dimas Prabowo', email: 'dimas@jogjakota.go.id', roleId: 'admin' },
])

const selectedRoleId = ref('admin')
const selectedUserId = ref<number | null>(null)
const isSaving = ref(false)
const isResetting = ref(false)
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
    { key: 'dashboard', name: 'Dashboard', note: 'Dashboard publik dan internal', lihat: true, buat: true, ubah: true, hapus: true },
    { key: 'superset', name: 'Superset', note: 'Koneksi, sinkronisasi, workspace', lihat: true, buat: true, ubah: true, hapus: true },
    { key: 'user', name: 'User/Admin', note: 'Akun pengguna dan undangan', lihat: true, buat: true, ubah: true, hapus: true },
    { key: 'preferensi', name: 'Preferensi', note: 'Identitas, warna, banner, footer', lihat: true, buat: true, ubah: true, hapus: true },
    { key: 'log', name: 'Log Aktivitas', note: 'Audit event dan ekspor log', lihat: true, buat: false, ubah: false, hapus: false, hasBuat: false, hasUbah: false, hasHapus: false },
  ],
  superadmin: [
    { key: 'dashboard', name: 'Dashboard', note: 'Dashboard publik dan internal', lihat: true, buat: true, ubah: true, hapus: true },
    { key: 'superset', name: 'Superset', note: 'Koneksi, sinkronisasi, workspace', lihat: true, buat: true, ubah: true, hapus: true },
    { key: 'user', name: 'User/Admin', note: 'Akun pengguna dan undangan', lihat: true, buat: true, ubah: true, hapus: true },
    { key: 'preferensi', name: 'Preferensi', note: 'Identitas, warna, banner, footer', lihat: true, buat: true, ubah: true, hapus: true },
    { key: 'log', name: 'Log Aktivitas', note: 'Audit event dan ekspor log', lihat: true, buat: false, ubah: false, hapus: false, hasBuat: false, hasUbah: false, hasHapus: false },
  ],
  user: [
    { key: 'dashboard', name: 'Dashboard', note: 'Dashboard publik dan internal', lihat: true, buat: false, ubah: false, hapus: false },
    { key: 'superset', name: 'Superset', note: 'Koneksi, sinkronisasi, workspace', lihat: false, buat: false, ubah: false, hapus: false },
    { key: 'user', name: 'User/Admin', note: 'Akun pengguna dan undangan', lihat: false, buat: false, ubah: false, hapus: false },
    { key: 'preferensi', name: 'Preferensi', note: 'Identitas, warna, banner, footer', lihat: false, buat: false, ubah: false, hapus: false },
    { key: 'log', name: 'Log Aktivitas', note: 'Audit event dan ekspor log', lihat: false, buat: false, ubah: false, hapus: false, hasBuat: false, hasUbah: false, hasHapus: false },
  ],
}

// Initial permissions per role
const rolePermissions = ref<Record<string, ModulePermission[]>>({
  admin: JSON.parse(JSON.stringify(defaultRolePermissionsTemplate.admin)),
  superadmin: JSON.parse(JSON.stringify(defaultRolePermissionsTemplate.superadmin)),
  user: JSON.parse(JSON.stringify(defaultRolePermissionsTemplate.user)),
})

// Unchecked / default blank permissions for when no user is selected
const blankPermissions: ModulePermission[] = [
  { key: 'dashboard', name: 'Dashboard', note: 'Dashboard publik dan internal', lihat: false, buat: false, ubah: false, hapus: false },
  { key: 'superset', name: 'Superset', note: 'Koneksi, sinkronisasi, workspace', lihat: false, buat: false, ubah: false, hapus: false },
  { key: 'user', name: 'User/Admin', note: 'Akun pengguna dan undangan', lihat: false, buat: false, ubah: false, hapus: false },
  { key: 'preferensi', name: 'Preferensi', note: 'Identitas, warna, banner, footer', lihat: false, buat: false, ubah: false, hapus: false },
  { key: 'log', name: 'Log Aktivitas', note: 'Audit event dan ekspor log', lihat: false, buat: false, ubah: false, hapus: false, hasBuat: false, hasUbah: false, hasHapus: false },
]

// Current user custom permissions
const userPermissions = ref<Record<number, ModulePermission[]>>({
  1: JSON.parse(JSON.stringify(rolePermissions.value.superadmin)),
  2: JSON.parse(JSON.stringify(rolePermissions.value.admin)),
  3: JSON.parse(JSON.stringify(rolePermissions.value.user)),
  4: JSON.parse(JSON.stringify(rolePermissions.value.admin)),
})

onMounted(async () => {
  // Load actual users from backend API
  try {
    const list = await userService.getUsers()
    if (list && list.length > 0) {
      users.value = list.map((u) => {
        const normRole = (u.role || '').toLowerCase().includes('super')
          ? 'superadmin'
          : (u.role || '').toLowerCase().includes('admin')
          ? 'admin'
          : 'user'
        return {
          id: u.id,
          name: u.name,
          email: u.email,
          roleId: normRole,
        }
      })

      // Initialize userPermissions for each user if not present
      users.value.forEach((u) => {
        if (!userPermissions.value[u.id]) {
          const baseRole = rolePermissions.value[u.roleId] || rolePermissions.value.user
          userPermissions.value[u.id] = JSON.parse(JSON.stringify(baseRole))
        }
      })
    }
  } catch (err) {
    console.warn('Gagal memuat pengguna di RolesManagementView, menggunakan cadangan:', err)
  }

  // Load persisted permission overrides from preferences store if available
  try {
    const prefs = await preferenceService.getAll().catch(() => [])
    const saved = prefs.find((p) => p.key === 'role_permissions')
    if (saved && saved.value) {
      const parsed = typeof saved.value === 'string' ? JSON.parse(saved.value) : saved.value
      if (parsed.rolePermissions) {
        rolePermissions.value = { ...rolePermissions.value, ...parsed.rolePermissions }
      }
      if (parsed.userPermissions) {
        userPermissions.value = { ...userPermissions.value, ...parsed.userPermissions }
      }
    }
  } catch (err) {
    console.warn('Gagal memuat pengaturan izin dari preferensi:', err)
  }
})

const selectedRole = computed(() => roles.find((r) => r.id === selectedRoleId.value))
const selectedUser = computed(() => users.value.find((u) => u.id === selectedUserId.value))

const currentMatrix = computed(() => {
  if (basis.value === 'role') {
    return rolePermissions.value[selectedRoleId.value] || rolePermissions.value.admin
  } else {
    if (!selectedUserId.value) return blankPermissions
    return userPermissions.value[selectedUserId.value] || blankPermissions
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
      const targetUser = users.value.find((u) => u.id === selectedUserId.value)
      const rId = targetUser?.roleId || 'user'
      const def = defaultRolePermissionsTemplate[rId] || defaultRolePermissionsTemplate.user
      userPermissions.value[selectedUserId.value] = JSON.parse(JSON.stringify(def))
    }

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
    // If saving in user mode, also synchronize role assignment if applicable
    if (basis.value === 'user' && selectedUserId.value) {
      const targetUser = users.value.find((u) => u.id === selectedUserId.value)
      if (targetUser) {
        const roleIdNum = targetUser.roleId === 'superadmin' ? 1 : targetUser.roleId === 'admin' ? 2 : 3
        await userService.updateUser(targetUser.id, {
          fullname: targetUser.name,
          email: targetUser.email,
          role_id: roleIdNum,
        }).catch(() => {})
      }
    }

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
  item[field] = !item[field]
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
        <div class="w-full h-[104px] p-4 bg-white border border-[#e2e8f0] rounded-[12px] flex items-center">
          <!-- Role selection (By Role) -->
          <div v-if="basis === 'role'" class="w-[280px] flex flex-col gap-[4px]">
            <label class="text-[14px] font-medium leading-[20px] text-[#0f172a]">
              Pilih role
            </label>
            <div class="relative w-[280px]">
              <select
                v-model="selectedRoleId"
                class="w-full h-[48px] appearance-none rounded-[8px] border border-[#e2e8f0] bg-white px-4 pr-10 text-[14px] leading-[22px] text-[#0f172a] focus:border-[#2952cc] focus:outline-none transition cursor-pointer"
              >
                <option v-for="r in roles" :key="r.id" :value="r.id">
                  {{ r.name }}
                </option>
              </select>
              <ChevronDown class="size-4 text-[#64748b] absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none" />
            </div>
          </div>

          <!-- User selection (By User) -->
          <div v-else class="w-[280px] flex flex-col gap-[4px]">
            <label class="text-[14px] font-medium leading-[20px] text-[#0f172a]">
              Pilih user
            </label>
            <div class="relative w-[280px]">
              <select
                v-model="selectedUserId"
                class="w-full h-[48px] appearance-none rounded-[8px] border border-[#e2e8f0] bg-white px-4 pr-10 text-[14px] leading-[22px] focus:border-[#2952cc] focus:outline-none transition cursor-pointer"
                :class="selectedUserId ? 'text-[#0f172a]' : 'text-[#64748b]'"
              >
                <option :value="null">Pilih user</option>
                <option v-for="u in users" :key="u.id" :value="u.id">
                  {{ u.name }}
                </option>
              </select>
              <ChevronDown class="size-4 text-[#64748b] absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none" />
            </div>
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
            @click="handleReset"
            :disabled="isSaveDisabled || isSaving || isResetting"
            class="h-[48px] px-5 rounded-[8px] font-medium text-[14px] leading-[20px] border border-[#e2e8f0] bg-white text-[#475569] hover:bg-slate-50 hover:text-[#0f172a] active:bg-slate-100 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer shrink-0 transition"
          >
            <span v-if="!isResetting">Reset Default</span>
            <span v-else>Mereset...</span>
          </button>

          <button
            type="button"
            @click="handleSave"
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
            {{ matrixDescription }}
          </p>
        </div>

        <span class="text-[12px] font-normal leading-[18px] text-[#64748b] shrink-0">
          Perubahan otomatis dicatat di Log Aktivitas
        </span>
      </div>

      <!-- Matrix header -->
      <div class="h-[44px] px-4 bg-[#f1f5f9] border-y border-[#e2e8f0] flex items-center gap-2 text-[12px] font-normal text-[#475569]">
        <div class="w-[290px] shrink-0">
          MODUL
        </div>
        <div class="flex-1 sm:w-[196px] text-center">
          LIHAT
        </div>
        <div class="flex-1 sm:w-[196px] text-center">
          BUAT
        </div>
        <div class="flex-1 sm:w-[196px] text-center">
          UBAH
        </div>
        <div class="flex-1 sm:w-[196px] text-center">
          HAPUS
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
          <div class="flex-1 sm:w-[196px] flex items-center justify-center">
            <button
              type="button"
              @click="togglePermission(item, 'lihat')"
              class="inline-flex items-center gap-2 cursor-pointer select-none group"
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
          <div class="flex-1 sm:w-[196px] flex items-center justify-center">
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
          <div class="flex-1 sm:w-[196px] flex items-center justify-center">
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
          <div class="flex-1 sm:w-[196px] flex items-center justify-center">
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
  </div>
</template>
