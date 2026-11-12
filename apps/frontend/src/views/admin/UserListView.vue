<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import {
  Users,
  UserCheck,
  Mail,
  Pencil,
  Trash2,
  ChevronLeft,
  ChevronRight,
  ChevronDown,
} from 'lucide-vue-next'
import { userService } from '@/services/userServices'

const router = useRouter()

export interface UserAdminItem {
  id: number
  idLabel: string
  name: string
  username: string
  email: string
  role: string
  statusInvite: 'Aktif' | 'Belum Aktif' | 'Expired'
  isExample?: boolean
}

const users = ref<UserAdminItem[]>([])
const isLoading = ref(true)
const resendFeedback = ref('')
const resendStatus = ref<'success' | 'error'>('success')

onMounted(async () => {
  isLoading.value = true
  try {
    const list = await userService.getUsers()
    if (list && Array.isArray(list)) {
      users.value = list.map((item) => ({
        id: item.id,
        idLabel: String(item.id),
        name: item.name,
        username: item.name ? item.name.toLowerCase().replace(/\s+/g, '.') : '—',
        email: item.email,
        role: item.role === 'Superadmin' ? 'Super Admin' : item.role,
        statusInvite: 'Aktif',
      }))
    } else {
      users.value = []
    }
  } catch (err) {
    console.warn('Gagal memuat pengguna dari server:', err)
    users.value = []
  } finally {
    isLoading.value = false
  }
})

// Filter & Pencarian
const searchQuery = ref('')
const selectedRole = ref('Semua role')

const filteredUsers = computed(() => {
  return users.value.filter((user) => {
    const q = searchQuery.value.trim().toLowerCase()
    const matchesSearch =
        !q ||
        user.name.toLowerCase().includes(q) ||
        user.email.toLowerCase().includes(q)

    const matchesRole =
        selectedRole.value === 'Semua role' || user.role === selectedRole.value

    return matchesSearch && matchesRole
  })
})

function handleGoToInvite() {
  router.push('/admin/users/invite')
}

function handleGoToEdit(id: number) {
  router.push(`/admin/users/${id}/edit`)
}

async function handleDeleteUser(id: number) {
  if (confirm('Apakah Anda yakin ingin menghapus akun pengguna ini?')) {
    try {
      await userService.deleteUser(id)
    } catch (e) {
      console.warn('Gagal menghapus user di server:', e)
    }
    users.value = users.value.filter((u) => u.id !== id)
  }
}

async function handleResendInvite(email: string) {
  if (!email || email === '—') {
    resendStatus.value = 'error'
    resendFeedback.value = 'Alamat email tidak valid untuk pengiriman ulang undangan.'
    setTimeout(() => { resendFeedback.value = '' }, 3500)
    return
  }

  try {
    await userService.inviteUser({
      email: email.trim(),
      role: 'User',
    })
    resendStatus.value = 'success'
    resendFeedback.value = `Undangan aktivasi telah berhasil dikirim ulang ke: ${email}`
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
    <!-- Header & Breadcrumb -->
    <div>
      <p class="font-normal text-[12px] text-[#2952cc] leading-[18px] mb-1">
        Administrasi / User Admin
      </p>
      <h1 class="font-bold text-[28px] text-[#0f172a] leading-[36px]">
        Kelola User Admin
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

    <!-- 3 Metrik Stat Cards -->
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
          <div class="flex items-baseline gap-[6px]">
            <span class="text-[22px] font-bold text-[#0f172a] leading-[28px]">{{ users.filter(u => u.statusInvite === 'Aktif').length }}</span>
            <span class="text-[12px] text-[#64748b] leading-[18px]">terdaftar di sistem</span>
          </div>
        </div>
      </div>

      <!-- Card 3: Undangan Tertunda -->
      <div class="bg-white border border-[#e2e8f0] rounded-[12px] p-[16px] h-[88px] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] flex items-center gap-[12px]">
        <div class="bg-[#f1f5f9] rounded-[8px] size-[40px] flex items-center justify-center shrink-0 text-[#475569]">
          <Mail class="size-[20px]" />
        </div>
        <div class="flex flex-col gap-[2px]">
          <p class="text-[12px] text-[#64748b] leading-[18px]">Undangan email</p>
          <div class="flex items-baseline gap-[6px]">
            <span class="text-[22px] font-bold text-[#0f172a] leading-[28px]">{{ users.filter(u => u.statusInvite !== 'Aktif').length }}</span>
            <span class="text-[12px] text-[#64748b] leading-[18px]">tertunda</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Container -->
    <div class="bg-white border border-[#e2e8f0] rounded-[12px] p-[24px] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] space-y-[20px]">
      <!-- Actions Toolbar -->
      <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-[16px]">
        <!-- Search & Filter Controls -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-[12px] flex-1">
          <!-- Search Input -->
          <div class="relative flex-1 max-w-[320px]">
            <input
                v-model="searchQuery"
                type="text"
                placeholder="Cari nama atau email..."
                class="w-full h-[40px] rounded-[8px] border border-[#e2e8f0] bg-white px-[16px] text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#64748b] focus:border-[#2952cc] focus:outline-none transition shadow-xs"
            />
          </div>

          <!-- Role Filter Dropdown -->
          <div class="relative w-full sm:w-[160px]">
            <select
                v-model="selectedRole"
                class="w-full h-[40px] appearance-none rounded-[8px] border border-[#e2e8f0] bg-white px-[14px] pr-[36px] text-[14px] leading-[20px] text-[#0f172a] focus:border-[#2952cc] focus:outline-none transition shadow-xs cursor-pointer"
            >
              <option value="Semua role">Semua role</option>
              <option value="Super Admin">Super Admin</option>
              <option value="Admin">Admin</option>
              <option value="User">User</option>
            </select>
            <ChevronDown class="size-[16px] text-[#64748b] absolute right-[12px] top-1/2 -translate-y-1/2 pointer-events-none" />
          </div>
        </div>

        <!-- Invite User Button -->
        <button
            type="button"
            @click="handleGoToInvite"
            class="h-[40px] px-[20px] rounded-[8px] bg-[#2952cc] hover:bg-[#1f3f96] text-white text-[14px] font-medium leading-[20px] transition cursor-pointer flex items-center justify-center shrink-0 shadow-xs"
        >
          + Invite User
        </button>
      </div>

      <!-- Users Table -->
      <div class="border border-[#e2e8f0] rounded-[8px] overflow-hidden">
        <div class="overflow-x-auto">
          <div class="min-w-[700px]">
            <!-- Table Header -->
            <div class="bg-[#f8fafc] border-b border-[#e2e8f0] grid grid-cols-12 text-[12px] font-semibold text-[#64748b] uppercase tracking-[0.48px] px-[20px] py-[12px]">
              <div class="col-span-1">ID</div>
              <div class="col-span-3">Nama</div>
              <div class="col-span-3">Email</div>
              <div class="col-span-2">Role</div>
              <div class="col-span-1">Status</div>
              <div class="col-span-2 text-right">Aksi</div>
            </div>

            <!-- Loading State -->
            <div
              v-if="isLoading"
              class="p-[32px] text-center text-[#64748b] text-[13px]"
            >
              Memuat data pengguna...
            </div>

            <!-- Empty State -->
            <div
              v-else-if="filteredUsers.length === 0"
              class="p-[32px] text-center text-[#64748b] text-[13px]"
            >
              Belum ada data pengguna yang sesuai.
            </div>

            <!-- Table Rows -->
            <div
                v-else
                v-for="user in filteredUsers"
                :key="user.id"
                class="border-b border-[#e2e8f0] last:border-b-0 grid grid-cols-12 items-center px-[20px] py-[14px] hover:bg-[#f8fafc] transition text-[14px] text-[#0f172a]"
            >
              <!-- ID -->
              <div class="col-span-1 text-[#64748b] font-mono text-[13px]">
                {{ user.id }}
              </div>

              <!-- Nama -->
              <div class="col-span-3 font-medium flex items-center gap-[8px]">
                <div class="size-[32px] rounded-full bg-[#f1f5f9] flex items-center justify-center text-[12px] font-bold text-[#475569] shrink-0">
                  {{ user.name.slice(0, 2).toUpperCase() }}
                </div>
                <span class="truncate">{{ user.name }}</span>
              </div>

              <!-- Email -->
              <div class="col-span-3 text-[#475569] truncate pr-2">
                {{ user.email }}
              </div>

              <!-- Role -->
              <div class="col-span-2">
                <span
                    :class="[
                    user.role === 'Super Admin'
                      ? 'bg-[#d6e9fd] text-[#0775c5]'
                      : user.role === 'Admin'
                      ? 'bg-[#eaf0ff] text-[#2952cc]'
                      : 'bg-[#f1f5f9] text-[#475569]',
                    'text-[12px] font-normal px-[8px] py-[2px] rounded-full inline-block whitespace-nowrap'
                  ]"
                >
                  {{ user.role }}
                </span>
              </div>

              <!-- Status -->
              <div class="col-span-1">
                <span
                    :class="[
                    user.statusInvite === 'Aktif'
                      ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                      : user.statusInvite === 'Belum Aktif'
                      ? 'bg-amber-50 text-amber-700 border border-amber-200'
                      : 'bg-rose-50 text-rose-700 border border-rose-200',
                    'text-[11px] font-medium px-[6px] py-[2px] rounded-md inline-block whitespace-nowrap'
                  ]"
                >
                  {{ user.statusInvite }}
                </span>
              </div>

              <!-- Aksi -->
              <div class="col-span-2 flex items-center justify-end gap-[8px]">
                <!-- Edit button -->
                <button
                    type="button"
                    @click="handleGoToEdit(user.id)"
                    class="size-[34px] rounded-[8px] border border-[#e2e8f0] flex items-center justify-center text-[#475569] hover:border-[#2952cc] hover:text-[#2952cc] transition cursor-pointer"
                    title="Edit User"
                >
                  <Pencil class="size-[16px]" />
                </button>

                <!-- Delete button -->
                <button
                    type="button"
                    @click="handleDeleteUser(user.id)"
                    class="size-[34px] rounded-[8px] border border-[#e2e8f0] flex items-center justify-center text-[#475569] hover:border-rose-400 hover:text-rose-600 transition cursor-pointer"
                    title="Hapus User"
                >
                  <Trash2 class="size-[16px]" />
                </button>

                <!-- Resend Mail button (for expired or demonstration) -->
                <button
                    v-if="user.statusInvite === 'Expired'"
                    type="button"
                    @click="handleResendInvite(user.email)"
                    class="size-[34px] rounded-[8px] border border-[#e2e8f0] flex items-center justify-center text-[#475569] hover:border-[#2952cc] hover:text-[#2952cc] transition cursor-pointer"
                    title="Kirim ulang undangan email"
                >
                  <Mail class="size-[16px]" />
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Table Footer / Pagination -->
      <div class="border-t border-[#e2e8f0] p-[16px] flex items-center justify-between text-[12px] text-[#64748b]">
        <span>Menampilkan {{ filteredUsers.length }} dari {{ users.length }} pengguna</span>
        <div class="flex items-center gap-[4px]">
          <button
              type="button"
              class="size-[32px] rounded-[8px] border border-[#e2e8f0] bg-white flex items-center justify-center text-[#64748b] hover:bg-slate-50 cursor-pointer disabled:opacity-40"
              disabled
          >
            <ChevronLeft class="size-[16px]" />
          </button>
          <button
              type="button"
              class="size-[32px] rounded-[8px] bg-[#2952cc] border border-[#2952cc] text-white font-normal flex items-center justify-center text-[12px]"
          >
            1
          </button>
          <button
              type="button"
              class="size-[32px] rounded-[8px] border border-[#e2e8f0] bg-white flex items-center justify-center text-[#475569] hover:bg-slate-50 cursor-pointer"
              disabled
          >
            <ChevronRight class="size-[16px]" />
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
