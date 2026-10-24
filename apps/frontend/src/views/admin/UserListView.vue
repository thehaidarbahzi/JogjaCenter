<script setup lang="ts">
import { ref, computed } from 'vue'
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

// 3 Roles: Superadmin, Admin, User
const users = ref<UserAdminItem[]>([
  {
    id: 1,
    idLabel: '—',
    name: 'Ayu Prameswari',
    username: '—',
    email: 'ayu.prameswari@jogjakota.go.id',
    role: 'Super Admin',
    statusInvite: 'Aktif',
  },
  {
    id: 2,
    idLabel: '—',
    name: 'Bima Saputra',
    username: '—',
    email: 'bima.saputra@jogjakota.go.id',
    role: 'Admin',
    statusInvite: 'Aktif',
  },
  {
    id: 3,
    idLabel: '—',
    name: 'Citra Ningrum',
    username: '—',
    email: 'citra.ningrum@jogjakota.go.id',
    role: 'Editor',
    statusInvite: 'Belum Aktif',
  },
  {
    id: 4,
    idLabel: '—',
    name: 'Dimas Prabowo',
    username: '—',
    email: 'dimas.prabowo@jogjakota.go.id',
    role: 'Admin',
    statusInvite: 'Aktif',
  },
  {
    id: 5,
    idLabel: '—',
    name: 'Eka Lestari',
    username: '—',
    email: 'eka.lestari@jogjakota.go.id',
    role: 'Viewer',
    statusInvite: 'Belum Aktif',
  },
  {
    id: 6,
    idLabel: '—',
    name: 'Contoh undangan expired',
    username: '—',
    email: '—',
    role: '—',
    statusInvite: 'Expired',
    isExample: true,
  },
])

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

function handleDeleteUser(id: number) {
  users.value = users.value.filter((u) => u.id !== id)
}

function handleResendInvite(email: string) {
  alert(`Undangan aktivasi telah dikirim ulang ke: ${email}`)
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

    <!-- 3 Metrik Stat Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-[16px]">
      <!-- Card 1: Total Pengguna -->
      <div class="bg-white border border-[#c9971c] rounded-[12px] p-[16px] h-[88px] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] flex items-center gap-[12px]">
        <div class="bg-[#fbf3dc] rounded-[8px] size-[40px] flex items-center justify-center shrink-0 text-[#7a5600]">
          <Users class="size-[20px]" />
        </div>
        <div class="flex flex-col gap-[2px]">
          <p class="text-[12px] text-[#64748b] leading-[18px]">Total pengguna</p>
          <p class="text-[22px] font-bold text-[#0f172a] leading-[28px]">28</p>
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
            <span class="text-[22px] font-bold text-[#0f172a] leading-[28px]">24</span>
            <span class="text-[12px] text-[#64748b] leading-[18px]">86% dari seluruh akun</span>
          </div>
        </div>
      </div>

      <!-- Card 3: Undangan Tertunda -->
      <div class="bg-white border border-[#e2e8f0] rounded-[12px] p-[16px] h-[88px] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] flex items-center gap-[12px]">
        <div class="bg-[#eaf0ff] rounded-[8px] size-[40px] flex items-center justify-center shrink-0 text-[#2952cc]">
          <Mail class="size-[20px]" />
        </div>
        <div class="flex flex-col gap-[2px]">
          <p class="text-[12px] text-[#64748b] leading-[18px]">Undangan tertunda</p>
          <div class="flex items-baseline gap-[6px]">
            <span class="text-[22px] font-bold text-[#0f172a] leading-[28px]">4</span>
            <span class="text-[12px] text-[#64748b] leading-[18px]">Perlu aktivasi email</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Filter Toolbar -->
    <div class="flex flex-col sm:flex-row items-end gap-[12px]">
      <!-- Pencarian -->
      <div class="flex-1 w-full">
        <label class="block font-medium text-[14px] text-[#0f172a] leading-[20px] mb-1">Pencarian</label>
        <input
            v-model="searchQuery"
            type="text"
            placeholder="Cari nama atau email pengguna"
            class="w-full h-[48px] rounded-[8px] border border-[#e2e8f0] bg-white px-[16px] text-[14px] text-[#0f172a] placeholder:text-[#64748b] focus:border-[#2952cc] focus:outline-none transition shadow-xs"
        />
      </div>

      <!-- Filter Role -->
      <div class="w-full sm:w-[176px]">
        <label class="block font-medium text-[14px] text-[#0f172a] leading-[20px] mb-1">Role</label>
        <div class="relative">
          <select
              v-model="selectedRole"
              class="w-full h-[48px] appearance-none rounded-[8px] border border-[#e2e8f0] bg-white px-[16px] pr-[36px] text-[14px] text-[#475569] focus:border-[#2952cc] focus:outline-none transition shadow-xs cursor-pointer"
          >
            <option value="Semua role">Semua role</option>
            <option value="Super Admin">Super Admin</option>
            <option value="Admin">Admin</option>
            <option value="Editor">Editor</option>
            <option value="Viewer">Viewer</option>
          </select>
          <ChevronDown class="absolute right-[16px] top-[16px] size-[16px] text-[#64748b] pointer-events-none" />
        </div>
      </div>

      <!-- Tombol Invite User -->
      <button
          type="button"
          @click="handleGoToInvite"
          class="w-full sm:w-[152px] h-[48px] rounded-[8px] bg-[#2952cc] hover:bg-[#1d449e] active:bg-[#183884] font-medium text-[14px] text-white transition cursor-pointer shrink-0 flex items-center justify-center shadow-xs"
      >
        Invite User
      </button>
    </div>

    <!-- Tabel Pengguna -->
    <div class="bg-white border border-[#e2e8f0] rounded-[12px] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] overflow-hidden">
      <div class="overflow-x-auto">
        <div class="min-w-[1100px]">
          <!-- Table Header -->
          <div class="bg-[#f1f5f9] h-[44px] px-[16px] flex items-center text-[12px] font-normal text-[#475569] leading-[18px]">
            <div class="w-[40px] shrink-0">ID</div>
            <div class="w-[210px] shrink-0">NAMA LENGKAP</div>
            <div class="w-[120px] shrink-0">USERNAME</div>
            <div class="w-[280px] shrink-0">EMAIL</div>
            <div class="w-[120px] shrink-0">ROLE</div>
            <div class="w-[130px] shrink-0">STATUS INVITE</div>
            <div class="w-[204px] shrink-0 text-center">AKSI</div>
          </div>

          <!-- Table Body Rows -->
          <div class="divide-y divide-[#e2e8f0]">
            <div
                v-for="user in filteredUsers"
                :key="user.id"
                class="border-t border-[#e2e8f0] h-[64px] px-[16px] flex items-center hover:bg-slate-50/70 transition"
            >
              <!-- ID -->
              <div class="w-[40px] shrink-0 text-[14px] font-medium text-[#64748b]">
                {{ user.idLabel }}
              </div>

              <!-- NAMA LENGKAP -->
              <div class="w-[210px] shrink-0 flex flex-col justify-center">
                <span class="text-[14px] font-medium text-[#0f172a]">
                  {{ user.name }}
                </span>
                <span v-if="user.isExample" class="text-[12px] font-normal text-[#64748b]">
                  (demonstrasi)
                </span>
              </div>

              <!-- USERNAME -->
              <div class="w-[120px] shrink-0 text-[12px] font-normal text-[#64748b]">
                {{ user.username }}
              </div>

              <!-- EMAIL -->
              <div class="w-[280px] shrink-0 text-[14px] font-normal text-[#475569] truncate pr-2">
                {{ user.email }}
              </div>

              <!-- ROLE -->
              <div class="w-[120px] shrink-0 text-[14px] font-normal text-[#475569]">
                {{ user.role }}
              </div>

              <!-- STATUS INVITE -->
              <div class="w-[130px] shrink-0 flex items-center">
                <span
                    :class="[
                    'px-[8px] py-[4px] rounded-full text-[12px] font-normal inline-block',
                    user.statusInvite === 'Aktif'
                      ? 'bg-[#d6e9fd] text-[#0775c5]'
                      : user.statusInvite === 'Belum Aktif'
                      ? 'bg-[#f1f5f9] text-[#475569]'
                      : 'bg-[#ffece9] text-[#d33027]'
                  ]"
                >
                  {{ user.statusInvite }}
                </span>
              </div>

              <!-- AKSI -->
              <div class="w-[204px] shrink-0 flex items-center justify-center gap-[8px]">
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
        <span>Menampilkan 1–5 dari 28 pengguna · 1 baris contoh</span>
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
              class="size-[32px] rounded-[8px] border border-[#e2e8f0] bg-white text-[#475569] font-normal flex items-center justify-center text-[12px] hover:bg-slate-50 cursor-pointer"
          >
            2
          </button>
          <button
              type="button"
              class="size-[32px] rounded-[8px] border border-[#e2e8f0] bg-white flex items-center justify-center text-[#475569] hover:bg-slate-50 cursor-pointer"
          >
            <ChevronRight class="size-[16px]" />
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
