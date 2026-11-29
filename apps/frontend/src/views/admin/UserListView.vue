<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import {
  Users,
  UserCheck,
  Mail,
  Pencil,
  Trash2,
  ChevronLeft,
  ChevronRight,
} from 'lucide-vue-next'
import { userService } from '@/services/userServices'
import { useAuth } from '@/composables/useAuth'
import ConfirmDeleteModal from '@/components/common/ConfirmDeleteModal.vue'
import BaseSelect from '@/components/common/BaseSelect.vue'

const router = useRouter()
const { hasPermission, currentUser } = useAuth()

export interface UserAdminItem {
  rowKey: string
  id: number | null
  invitationId?: string
  isInvitation?: boolean
  idLabel: string
  name: string
  username: string
  email: string
  role: string
  rawRole: string
  statusInvite: 'Aktif' | 'Belum Aktif' | 'Expired'
  isExample?: boolean
}

const users = ref<UserAdminItem[]>([])
const isLoading = ref(true)
const resendFeedback = ref('')
const resendStatus = ref<'success' | 'error'>('success')

// Delete confirmation modal state
const isDeleteModalOpen = ref(false)
const userToDelete = ref<UserAdminItem | null>(null)
const isDeleting = ref(false)

async function loadUsers() {
  isLoading.value = true
  try {
    const list = await userService.getUsers()
    if (list && Array.isArray(list)) {
      users.value = list.map((item) => {
        const normRole = (item.role || '').toLowerCase()
        const displayRole = normRole.includes('super')
          ? 'Super Admin'
          : normRole.includes('admin')
            ? 'Admin'
            : 'User'
        const rawRole = normRole.includes('super')
          ? 'Superadmin'
          : normRole.includes('admin')
            ? 'Admin'
            : 'User'
        return {
          rowKey: item.isInvitation ? `inv-${item.invitationId}` : `usr-${item.id}`,
          id: item.id,
          invitationId: item.invitationId,
          isInvitation: item.isInvitation,
          idLabel: item.isInvitation || item.id === null ? '—' : String(item.id),
          name: item.name,
          username: item.username || '—',
          email: item.email,
          role: displayRole,
          rawRole,
          statusInvite: item.statusInvite || 'Aktif',
        }
      })
    } else {
      users.value = []
    }
  } catch (err: any) {
    console.warn('Gagal memuat pengguna dari server:', err)
    users.value = []
    resendStatus.value = 'error'
    resendFeedback.value = err?.response?.data?.message || 'Gagal memuat data pengguna dari server.'
  } finally {
    isLoading.value = false
  }
}

onMounted(async () => {
  await loadUsers()
})

// Filter, Pencarian & Pagination
const searchQuery = ref('')
const selectedRole = ref('Semua role')
const currentPage = ref(1)
const perPage = 10

const filteredUsers = computed(() => {
  return users.value.filter((user) => {
    const q = searchQuery.value.trim().toLowerCase()
    const matchesSearch =
      !q ||
      user.name.toLowerCase().includes(q) ||
      user.username.toLowerCase().includes(q) ||
      user.email.toLowerCase().includes(q)

    const matchesRole =
      selectedRole.value === 'Semua role' || user.role === selectedRole.value

    return matchesSearch && matchesRole
  })
})

const totalPages = computed(() => Math.max(1, Math.ceil(filteredUsers.value.length / perPage)))
const paginatedUsers = computed(() => {
  const start = (currentPage.value - 1) * perPage
  return filteredUsers.value.slice(start, start + perPage)
})

watch([searchQuery, selectedRole], () => {
  currentPage.value = 1
})

watch(totalPages, (pages) => {
  if (currentPage.value > pages) {
    currentPage.value = pages
  }
})

const activePercentage = computed(() => {
  if (users.value.length === 0) return 0
  const active = users.value.filter((u) => u.statusInvite === 'Aktif').length
  return Math.round((active / users.value.length) * 100)
})

function handleGoToInvite() {
  router.push('/admin/users/invite')
}

function handleGoToEdit(id: number | null) {
  if (id === null) return
  router.push(`/admin/users/${id}/edit`)
}

function isSelfUser(user: UserAdminItem): boolean {
  if (user.isInvitation || !currentUser.value) return false
  if (
    currentUser.value.id !== undefined &&
    currentUser.value.id !== null &&
    user.id !== null &&
    String(user.id) === String(currentUser.value.id)
  ) {
    return true
  }
  const meEmail = currentUser.value.email?.trim().toLowerCase()
  return Boolean(meEmail && user.email?.trim().toLowerCase() === meEmail)
}

function handleDeleteUser(user: UserAdminItem) {
  if (isSelfUser(user)) return
  userToDelete.value = user
  isDeleteModalOpen.value = true
}

async function confirmDeleteUser() {
  if (!userToDelete.value) return
  isDeleting.value = true
  const target = userToDelete.value
  try {
    if (target.isInvitation && target.invitationId) {
      await userService.deleteInvitation(target.invitationId)
    } else if (target.id !== null) {
      await userService.deleteUser(target.id)
    }
    users.value = users.value.filter((u) => u.rowKey !== target.rowKey)
    resendStatus.value = 'success'
    resendFeedback.value = `Akun "${target.email}" berhasil dihapus.`
    setTimeout(() => { resendFeedback.value = '' }, 3500)
  } catch (err: any) {
    resendStatus.value = 'error'
    resendFeedback.value = err?.response?.data?.message || 'Gagal menghapus akun pengguna di server.'
    setTimeout(() => { resendFeedback.value = '' }, 4000)
  } finally {
    isDeleting.value = false
    isDeleteModalOpen.value = false
    userToDelete.value = null
  }
}

async function handleResendInvite(email: string, roleName?: string) {
  if (!email || email === '—') {
    resendStatus.value = 'error'
    resendFeedback.value = 'Alamat email tidak valid untuk pengiriman ulang undangan.'
    setTimeout(() => { resendFeedback.value = '' }, 3500)
    return
  }

  try {
    await userService.inviteUser({
      email: email.trim(),
      role: roleName || 'User',
    })
    resendStatus.value = 'success'
    resendFeedback.value = `Undangan aktivasi telah berhasil dikirim ulang ke: ${email}`
    await loadUsers()
  } catch (err: any) {
    resendStatus.value = 'error'
    resendFeedback.value =
      err.response?.data?.message || `Gagal mengirim ulang undangan ke: ${email}`
  } finally {
    setTimeout(() => {
      resendFeedback.value = ''
    }, 4000)
  }
}
</script>

<template>
  <div class="space-y-[24px] max-w-[1200px]">
    <!-- Header & Breadcrumb (Figma 353:50675) -->
    <div>
      <p class="font-normal text-[12px] text-[#2952cc] leading-[18px] mb-1">
        Administrasi / Pengguna
      </p>
      <h1 class="font-bold text-[28px] text-[#0f172a] leading-[36px]">
        Kelola Pengguna
      </h1>
      <p class="font-normal text-[14px] text-[#64748b] leading-[22px] mt-1">
        Atur akses, peran, dan status pengguna pada portal Jogja Center.
      </p>
    </div>

    <!-- Notification Toast for Actions -->
    <transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0 -translate-y-1"
      enter-to-class="opacity-100 translate-y-0"
    >
      <div
        v-if="resendFeedback"
        :class="[
          'p-3.5 rounded-[8px] text-[13px] font-medium flex items-center justify-between shadow-xs',
          resendStatus === 'success'
            ? 'bg-emerald-50 border border-emerald-200 text-emerald-800'
            : 'bg-rose-50 border border-rose-200 text-rose-800',
        ]"
      >
        <span>{{ resendFeedback }}</span>
        <button
          type="button"
          @click="resendFeedback = ''"
          class="cursor-pointer font-bold ml-2 text-base leading-none hover:opacity-75"
        >
          ×
        </button>
      </div>
    </transition>

    <!-- 3 Metrik Stat Cards (Figma 353:50680) -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-[16px]">
      <!-- Card 1: Total Pengguna -->
      <div class="bg-white border border-[#c9971c] rounded-[12px] p-[16px] h-[88px] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] flex items-center gap-[12px]">
        <div class="bg-[#fbf3dc] rounded-[8px] size-[40px] flex items-center justify-center shrink-0 text-[#7a5600]">
          <Users class="size-[20px]" />
        </div>
        <div class="flex flex-col gap-[2px]">
          <p class="text-[12px] text-[#64748b] leading-[18px]">Total pengguna</p>
          <p class="text-[22px] font-bold text-[#0f172a] leading-[28px]">{{ users.length }}</p>
        </div>
      </div>

      <!-- Card 2: Pengguna Aktif -->
      <div class="bg-white border border-[#e2e8f0] rounded-[12px] p-[16px] h-[88px] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] flex items-center gap-[12px]">
        <div class="bg-[#eaf0ff] rounded-[8px] size-[40px] flex items-center justify-center shrink-0 text-[#2952cc]">
          <UserCheck class="size-[20px]" />
        </div>
        <div class="flex flex-col gap-[2px]">
          <p class="text-[12px] text-[#64748b] leading-[18px]">Pengguna aktif</p>
          <p class="text-[22px] font-bold text-[#0f172a] leading-[28px]">{{ users.filter(u => u.statusInvite === 'Aktif').length }}</p>
          <p class="text-[12px] text-[#64748b] leading-[18px]">{{ activePercentage }}% dari seluruh akun</p>
        </div>
      </div>

      <!-- Card 3: Undangan Tertunda -->
      <div class="bg-white border border-[#e2e8f0] rounded-[12px] p-[16px] h-[88px] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] flex items-center gap-[12px]">
        <div class="bg-[#eaf0ff] rounded-[8px] size-[40px] flex items-center justify-center shrink-0 text-[#2952cc]">
          <Mail class="size-[20px]" />
        </div>
        <div class="flex flex-col gap-[2px]">
          <p class="text-[12px] text-[#64748b] leading-[18px]">Undangan tertunda</p>
          <p class="text-[22px] font-bold text-[#0f172a] leading-[28px]">{{ users.filter(u => u.statusInvite !== 'Aktif').length }}</p>
          <p class="text-[12px] text-[#64748b] leading-[18px]">Perlu aktivasi email</p>
        </div>
      </div>
    </div>

    <!-- Search & Filter Toolbar (Figma 353:50704 - Above Table Card) -->
    <div class="flex flex-col sm:flex-row items-stretch sm:items-end gap-[12px] w-full">
      <!-- Pencarian -->
      <div class="flex flex-1 flex-col gap-[4px] items-start w-full">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">Pencarian</label>
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Cari nama atau email pengguna"
          class="w-full h-[48px] rounded-[8px] border border-[#e2e8f0] bg-white px-[16px] text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#64748b] focus:border-[#2952cc] focus:outline-none transition shadow-xs"
        />
      </div>

      <!-- Role Filter Dropdown -->
      <div class="flex flex-col gap-[4px] items-start w-full sm:w-[176px]">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">Role</label>
        <BaseSelect
          v-model="selectedRole"
          aria-label="Filter Role"
          :options="['Semua role', 'Super Admin', 'Admin', 'User']"
        />
      </div>

      <!-- Invite User Button -->
      <button
        v-if="hasPermission('user', 'buat')"
        type="button"
        @click="handleGoToInvite"
        class="h-[48px] w-full sm:w-[152px] rounded-[8px] bg-[#2952cc] hover:bg-[#1f3f96] text-white text-[14px] font-medium leading-[20px] transition cursor-pointer flex items-center justify-center shrink-0 shadow-xs"
      >
        Invite User
      </button>
    </div>

    <!-- Users Table Card (Figma 353:50713) -->
    <div class="bg-white border border-[#e2e8f0] rounded-[12px] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] overflow-hidden">
      <div class="overflow-x-auto">
        <div class="min-w-[1000px]">
          <!-- Table Header -->
          <div class="bg-[#f1f5f9] h-[44px] flex items-center text-[12px] font-normal text-[#475569] leading-[18px] px-[16px] select-none">
            <div class="w-[40px] shrink-0">ID</div>
            <div class="w-[210px] shrink-0">NAMA LENGKAP</div>
            <div class="w-[120px] shrink-0">USERNAME</div>
            <div class="flex-1 min-w-[240px]">EMAIL</div>
            <div class="w-[120px] shrink-0">ROLE</div>
            <div class="w-[130px] shrink-0">STATUS INVITE</div>
            <div class="w-[150px] shrink-0 text-center">AKSI</div>
          </div>

          <!-- Loading State -->
          <div
            v-if="isLoading"
            class="p-[32px] text-center text-[#64748b] text-[13px] border-t border-[#e2e8f0]"
          >
            Memuat data pengguna...
          </div>

          <!-- Empty State -->
          <div
            v-else-if="filteredUsers.length === 0"
            class="p-[32px] text-center text-[#64748b] text-[13px] border-t border-[#e2e8f0]"
          >
            Belum ada data pengguna yang sesuai.
          </div>

          <!-- Table Rows -->
          <div
            v-else
            v-for="user in paginatedUsers"
            :key="user.rowKey"
            class="border-t border-[#e2e8f0] h-[64px] flex items-center px-[16px] hover:bg-[#f8fafc] transition text-[14px] text-[#0f172a]"
          >
            <!-- ID -->
            <div class="w-[40px] shrink-0 text-[#64748b] font-medium text-[14px] leading-[20px]">
              {{ user.idLabel }}
            </div>

            <!-- NAMA LENGKAP -->
            <div class="w-[210px] shrink-0 font-medium text-[14px] leading-[20px] text-[#0f172a] truncate pr-3">
              {{ user.name }}
            </div>

            <!-- USERNAME -->
            <div class="w-[120px] shrink-0 text-[12px] leading-[18px] text-[#64748b] truncate pr-2">
              {{ user.username }}
            </div>

            <!-- EMAIL -->
            <div class="flex-1 min-w-[240px] text-[14px] leading-[22px] text-[#475569] truncate pr-3">
              {{ user.email }}
            </div>

            <!-- ROLE -->
            <div class="w-[120px] shrink-0 text-[14px] font-normal leading-[22px] text-[#475569] truncate pr-2">
              {{ user.role }}
            </div>

            <!-- STATUS INVITE -->
            <div class="w-[130px] shrink-0">
              <span
                :class="[
                  user.statusInvite === 'Aktif'
                    ? 'bg-[#d6e9fd] text-[#0775c5]'
                    : user.statusInvite === 'Belum Aktif'
                    ? 'bg-[#f1f5f9] text-[#475569]'
                    : 'bg-[#ffece9] text-[#d33027]',
                  'text-[12px] leading-[18px] font-normal px-[8px] py-[4px] rounded-full inline-block whitespace-nowrap'
                ]"
              >
                {{ user.statusInvite }}
              </span>
            </div>

            <!-- AKSI -->
            <div class="w-[150px] shrink-0 flex items-center justify-center gap-[8px]">
              <!-- Edit button -->
              <button
                v-if="hasPermission('user', 'ubah') && !user.isInvitation && user.id !== null"
                type="button"
                @click="handleGoToEdit(user.id)"
                class="size-[34px] rounded-[8px] border border-[#e2e8f0] flex items-center justify-center text-[#475569] hover:border-[#2952cc] hover:text-[#2952cc] transition cursor-pointer"
                title="Edit User"
              >
                <Pencil class="size-[16px]" />
              </button>

              <!-- Delete button -->
              <button
                v-if="hasPermission('user', 'hapus')"
                type="button"
                :disabled="isSelfUser(user)"
                @click="handleDeleteUser(user)"
                :class="[
                  'size-[34px] rounded-[8px] border border-[#e2e8f0] flex items-center justify-center transition',
                  isSelfUser(user)
                    ? 'text-[#cbd5e1] bg-[#f8fafc] cursor-not-allowed'
                    : 'text-[#d33027] hover:bg-[#ffece9] hover:border-[#f5c2bc] cursor-pointer',
                ]"
                :title="isSelfUser(user) ? 'Tidak dapat menghapus akun sendiri' : 'Hapus User'"
              >
                <Trash2 class="size-[16px]" />
              </button>

              <!-- Resend Mail button -->
              <button
                v-if="(user.statusInvite === 'Expired' || user.statusInvite === 'Belum Aktif') && hasPermission('user', 'buat')"
                type="button"
                @click="handleResendInvite(user.email, user.rawRole)"
                class="size-[34px] rounded-[8px] border border-[#e2e8f0] flex items-center justify-center text-[#475569] hover:border-[#2952cc] hover:text-[#2952cc] transition cursor-pointer"
                title="Kirim ulang undangan email"
              >
                <Mail class="size-[16px]" />
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Table Footer / Pagination -->
      <div class="border-t border-[#e2e8f0] p-[16px] flex items-center justify-between text-[12px] text-[#64748b]">
        <span>Menampilkan {{ filteredUsers.length ? `${(currentPage - 1) * perPage + 1}–${Math.min(currentPage * perPage, filteredUsers.length)}` : '0' }} dari {{ filteredUsers.length }} pengguna</span>
        <div class="flex items-center gap-[4px]">
          <button
            type="button"
            @click="currentPage > 1 && currentPage--"
            :disabled="currentPage <= 1"
            class="size-[32px] rounded-[8px] border border-[#e2e8f0] bg-white flex items-center justify-center text-[#64748b] hover:bg-slate-50 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
          >
            <ChevronLeft class="size-[16px]" />
          </button>
          <button
            v-for="page in totalPages"
            :key="page"
            type="button"
            @click="currentPage = page"
            :class="[
              'size-[32px] rounded-[8px] border font-normal flex items-center justify-center text-[12px] cursor-pointer transition',
              page === currentPage
                ? 'bg-[#2952cc] border-[#2952cc] text-white'
                : 'border-[#e2e8f0] bg-white text-[#475569] hover:bg-slate-50',
            ]"
          >
            {{ page }}
          </button>
          <button
            type="button"
            @click="currentPage < totalPages && currentPage++"
            :disabled="currentPage >= totalPages"
            class="size-[32px] rounded-[8px] border border-[#e2e8f0] bg-white flex items-center justify-center text-[#475569] hover:bg-slate-50 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
          >
            <ChevronRight class="size-[16px]" />
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Konfirmasi Hapus -->
    <ConfirmDeleteModal
      :is-open="isDeleteModalOpen"
      :is-loading="isDeleting"
      title="Hapus Pengguna?"
      :message="userToDelete?.isInvitation ? `Apakah Anda yakin ingin membatalkan undangan untuk ${userToDelete?.email}?` : `Apakah Anda yakin ingin menghapus akun ${userToDelete?.name || ''}?`"
      @confirm="confirmDeleteUser"
      @cancel="isDeleteModalOpen = false"
    />
  </div>
</template>
