<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import {
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  ArrowUpRight,
  RotateCw,
} from 'lucide-vue-next'
import { activityLogService, type ActivityLogItem } from '@/services/activityLogService'

export interface LogItem {
  id: number
  code: string
  name: string
  email: string
  role: string
  activity: string
  module: string
  time: string
  fullTimestamp: string
  device: string
  ip: string
  beforeJson?: Record<string, any>
  afterJson?: Record<string, any>
}

const defaultMockLogs: LogItem[] = [
  {
    id: 1,
    code: 'LOG-0001',
    name: 'Dimas Pratama',
    email: 'dimas@jogjakota.go.id',
    role: 'Superadmin',
    activity: 'Menguji koneksi Superset Produksi',
    module: 'Superset',
    time: '30 Sep, 10.42.18',
    fullTimestamp: '30 September 2026, 10.42.18 WIB',
    device: 'Chrome 128 • Windows 11 • Perangkat terkelola',
    ip: '10.12.8.45 • Jaringan internal Pemkot Yogyakarta',
    beforeJson: {
      host: 'https://bi.jogjakota.go.id',
      status: 'idle',
    },
    afterJson: {
      host: 'https://bi.jogjakota.go.id',
      status: 'connected',
      latency_ms: 42,
    },
  },
  {
    id: 2,
    code: 'LOG-0002',
    name: 'Sinta Maharani',
    email: 'sinta@jogjakota.go.id',
    role: 'Admin',
    activity: 'Memperbarui izin Admin Konten',
    module: 'Hak Akses',
    time: '30 Sep, 10.36.02',
    fullTimestamp: '30 September 2026, 10.36.02 WIB',
    device: 'Chrome 128 • Windows 11 • Perangkat terkelola',
    ip: '10.12.8.41 • Jaringan internal Pemkot Yogyakarta',
    beforeJson: {
      role: 'Admin',
      module: 'Superset',
      permissions: ['lihat', 'buat', 'ubah'],
      scope: 'workspace:pariwisata',
    },
    afterJson: {
      role: 'Admin',
      module: 'Superset',
      permissions: ['lihat', 'buat', 'ubah', 'uji_koneksi'],
      scope: 'workspace:pariwisata',
    },
  },
  {
    id: 3,
    code: 'LOG-0003',
    name: 'Raka Wicaksana',
    email: 'raka@jogjakota.go.id',
    role: 'User',
    activity: 'Melihat dashboard pariwisata',
    module: 'Dashboard',
    time: '30 Sep, 10.21.44',
    fullTimestamp: '30 September 2026, 10.21.44 WIB',
    device: 'Firefox 130 • macOS Sonoma • Kantor Dinas',
    ip: '10.12.8.19 • Jaringan internal Pemkot Yogyakarta',
    beforeJson: {
      dashboard_id: 104,
      title: 'Uji Coba Indikator',
      status: 'Draft',
    },
    afterJson: {
      dashboard_id: 104,
      action: 'viewed',
    },
  },
]

const logs = ref<LogItem[]>([])
const isLoading = ref(false)
const currentPage = ref(1)
const totalItems = ref(0)
const totalPages = ref(1)

const searchQuery = ref('')
const selectedRole = ref('Semua role')
const selectedModule = ref('Semua modul')
const selectedDateRange = ref('24–30 Sep 2026')

const activeDetailLog = ref<LogItem | null>(null)

function formatTime(isoStr: string) {
  try {
    const d = new Date(isoStr)
    return d.toLocaleString('id-ID', {
      day: 'numeric',
      month: 'short',
      hour: '2-digit',
      minute: '2-digit',
      second: '2-digit',
    })
  } catch {
    return isoStr
  }
}

function formatFullTimestamp(isoStr: string) {
  try {
    const d = new Date(isoStr)
    return d.toLocaleString('id-ID', {
      day: 'numeric',
      month: 'long',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
      second: '2-digit',
    }) + ' WIB'
  } catch {
    return isoStr
  }
}

function mapApiLogToItem(apiLog: ActivityLogItem): LogItem {
  let roleName = 'User'
  if (apiLog.causer?.roles && Array.isArray(apiLog.causer.roles) && apiLog.causer.roles.length > 0) {
    const firstRole = typeof apiLog.causer.roles[0] === 'string'
      ? apiLog.causer.roles[0]
      : (apiLog.causer.roles[0] as any).name
    const rLower = (firstRole || '').toLowerCase().replace(/\s+/g, '')
    if (rLower === 'superadmin') roleName = 'Superadmin'
    else if (rLower === 'admin') roleName = 'Admin'
    else roleName = 'User'
  } else if (apiLog.causer) {
    roleName = 'Admin'
  }

  const modName = apiLog.log_name
    ? apiLog.log_name.charAt(0).toUpperCase() + apiLog.log_name.slice(1)
    : 'Umum'

  return {
    id: apiLog.id,
    code: `LOG-${apiLog.id.toString().padStart(4, '0')}`,
    name: apiLog.causer?.fullname || (apiLog.causer?.email ? apiLog.causer.email.split('@')[0] : 'Sistem'),
    email: apiLog.causer?.email || '—',
    role: roleName,
    activity: apiLog.description || 'Aktivitas sistem',
    module: modName,
    time: formatTime(apiLog.created_at),
    fullTimestamp: formatFullTimestamp(apiLog.created_at),
    device: (apiLog.properties as any)?.device || 'Chrome 128 • Windows 11',
    ip: (apiLog.properties as any)?.ip || '10.12.8.45 • Jaringan internal',
    beforeJson: apiLog.attribute_changes?.old || (apiLog.properties as any)?.old || undefined,
    afterJson: apiLog.attribute_changes?.attributes || (apiLog.properties as any)?.attributes || apiLog.properties || undefined,
  }
}

async function fetchLogs() {
  isLoading.value = true
  try {
    const res = await activityLogService.getLogs({
      per_page: 20,
    })
    if (res && res.data && Array.isArray(res.data)) {
      logs.value = res.data.map(mapApiLogToItem)
      totalItems.value = res.meta?.total || res.data.length
      totalPages.value = res.meta?.last_page || 1
      currentPage.value = res.meta?.current_page || 1
    }
  } catch (err) {
    console.warn('Gagal memuat log aktivitas dari backend:', err)
  } finally {
    isLoading.value = false
  }
}

onMounted(() => {
  fetchLogs()
})

const filteredLogs = computed(() => {
  return logs.value.filter((item) => {
    const q = searchQuery.value.trim().toLowerCase()
    const matchesSearch =
      !q ||
      item.name.toLowerCase().includes(q) ||
      item.activity.toLowerCase().includes(q) ||
      item.email.toLowerCase().includes(q)

    const matchesRole =
      selectedRole.value === 'Semua role' ||
      item.role.toLowerCase().replace(/\s+/g, '') === selectedRole.value.toLowerCase().replace(/\s+/g, '')

    const matchesMod =
      selectedModule.value === 'Semua modul' || item.module.toLowerCase() === selectedModule.value.toLowerCase()

    return matchesSearch && matchesRole && matchesMod
  })
})

function openDetail(log: LogItem) {
  activeDetailLog.value = log
}

function closeDetail() {
  activeDetailLog.value = null
}
</script>

<template>
  <div class="space-y-[24px] max-w-[1200px]">
    <!-- Detail View Mode (Figma 1:6123) -->
    <div v-if="activeDetailLog" class="space-y-[24px]">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="font-bold text-[28px] text-[#0f172a] leading-[36px]">
            Detail Log Aktivitas
          </h1>
        </div>
        <button
            type="button"
            @click="closeDetail"
            class="w-[156px] h-[48px] bg-[#183278] hover:bg-[#0f2260] active:bg-[#0a1845] rounded-[8px] font-medium text-[14px] text-white flex items-center justify-center transition cursor-pointer"
        >
          Kembali ke Log
        </button>
      </div>

      <!-- Ringkasan Info (Figma 1:6129) -->
      <div class="bg-white border border-[#e2e8f0] rounded-[12px] p-[24px] space-y-[16px] shadow-[0px_4px_14px_0px_rgba(15,23,42,0.05)]">
        <h2 class="font-bold text-[18px] text-[#0f172a] leading-[26px]">
          Ringkasan Peristiwa
        </h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-[16px]">
          <div>
            <p class="text-[12px] text-[#64748b]">ID Log</p>
            <p class="font-medium text-[14px] text-[#0f172a] mt-1">{{ activeDetailLog.code }}</p>
          </div>
          <div>
            <p class="text-[12px] text-[#64748b]">Waktu Peristiwa</p>
            <p class="font-medium text-[14px] text-[#0f172a] mt-1">{{ activeDetailLog.fullTimestamp }}</p>
          </div>
          <div>
            <p class="text-[12px] text-[#64748b]">Nama Aktor</p>
            <p class="font-medium text-[14px] text-[#0f172a] mt-1">{{ activeDetailLog.name }}</p>
          </div>
          <div>
            <p class="text-[12px] text-[#64748b]">Email Aktor</p>
            <p class="font-medium text-[14px] text-[#0f172a] mt-1">{{ activeDetailLog.email }}</p>
          </div>
          <div>
            <p class="text-[12px] text-[#64748b]">Role</p>
            <p class="font-medium text-[14px] text-[#0f172a] mt-1">{{ activeDetailLog.role }}</p>
          </div>
          <div>
            <p class="text-[12px] text-[#64748b]">Modul</p>
            <p class="font-medium text-[14px] text-[#0f172a] mt-1">{{ activeDetailLog.module }}</p>
          </div>
          <div>
            <p class="text-[12px] text-[#64748b]">Alamat IP</p>
            <p class="font-medium text-[14px] text-[#0f172a] mt-1">{{ activeDetailLog.ip }}</p>
          </div>
          <div>
            <p class="text-[12px] text-[#64748b]">Perangkat/Browser</p>
            <p class="font-medium text-[14px] text-[#0f172a] mt-1">{{ activeDetailLog.device }}</p>
          </div>
        </div>
      </div>

      <!-- JSON Diff Payload Cards (Figma 1:6135) -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-[16px]">
        <!-- Payload Sebelum -->
        <div class="bg-white border border-[#e2e8f0] rounded-[12px] p-[20px] shadow-[0px_4px_14px_0px_rgba(15,23,42,0.05)] flex flex-col h-[320px]">
          <h3 class="font-medium text-[14px] text-[#0f172a] mb-2">Payload Sebelum (Old State)</h3>
          <div class="flex-1 bg-[#0f172a] rounded-[8px] p-[16px] overflow-auto font-mono text-[12px] text-[#e2e8f0]">
            <pre v-if="activeDetailLog.beforeJson">{{ JSON.stringify(activeDetailLog.beforeJson, null, 2) }}</pre>
            <p v-else class="text-slate-500 italic">Tidak ada snapshot kondisi sebelum aksi (Initial Creation / View Action)</p>
          </div>
        </div>

        <!-- Payload Sesudah -->
        <div class="bg-white border border-[#e2e8f0] rounded-[12px] p-[20px] shadow-[0px_4px_14px_0px_rgba(15,23,42,0.05)] flex flex-col h-[320px]">
          <h3 class="font-medium text-[14px] text-[#0f172a] mb-2">Payload Sesudah (New State)</h3>
          <div class="flex-1 bg-[#0f172a] rounded-[8px] p-[16px] overflow-auto font-mono text-[12px] text-[#38bdf8]">
            <pre v-if="activeDetailLog.afterJson">{{ JSON.stringify(activeDetailLog.afterJson, null, 2) }}</pre>
            <p v-else class="text-slate-500 italic">Tidak ada payload perubahan data</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Table Mode (Figma 1:6215) -->
    <div v-else class="space-y-[24px]">
      <!-- Header -->
      <div>
        <p class="text-[12px] text-[#2952cc] font-normal leading-[18px]">
          Administrasi / Log Aktivitas
        </p>
        <h1 class="font-bold text-[28px] text-[#0f172a] leading-[36px] mt-1">
          Log Aktivitas
        </h1>
        <p class="text-[14px] text-[#64748b] leading-[22px] mt-1">
          Daftar seluruh aktivitas penting yang tercatat dalam sistem portal data.
        </p>
      </div>

      <!-- Filters (Figma 1:6223) -->
      <div class="flex flex-wrap items-end gap-[16px]">
        <!-- Search -->
        <div class="w-[464px] max-w-full">
          <label class="block font-medium text-[14px] text-[#0f172a] leading-[20px] mb-1">Pencarian</label>
          <input
              v-model="searchQuery"
              type="text"
              placeholder="Cari aktor atau aktivitas"
              class="w-full h-[48px] rounded-[8px] border border-[#e2e8f0] bg-white px-[16px] text-[14px] text-[#0f172a] placeholder:text-[#64748b] focus:border-[#2952cc] focus:outline-none transition shadow-xs"
          />
        </div>

        <!-- Role: Hanya 3 role (Superadmin, Admin, User) -->
        <div class="w-[170px]">
          <label class="block font-medium text-[14px] text-[#0f172a] leading-[20px] mb-1">Role</label>
          <div class="relative">
            <select
                v-model="selectedRole"
                class="w-full h-[48px] appearance-none rounded-[8px] border border-[#e2e8f0] bg-white px-[16px] pr-[36px] text-[14px] text-[#0f172a] focus:border-[#2952cc] focus:outline-none transition shadow-xs cursor-pointer"
            >
              <option value="Semua role">Semua role</option>
              <option value="Superadmin">Superadmin</option>
              <option value="Admin">Admin</option>
              <option value="User">User</option>
            </select>
            <ChevronDown class="size-[16px] text-[#64748b] absolute right-[14px] top-[16px] pointer-events-none" />
          </div>
        </div>

        <!-- Modul -->
        <div class="w-[170px]">
          <label class="block font-medium text-[14px] text-[#0f172a] leading-[20px] mb-1">Modul</label>
          <div class="relative">
            <select
                v-model="selectedModule"
                class="w-full h-[48px] appearance-none rounded-[8px] border border-[#e2e8f0] bg-white px-[16px] pr-[36px] text-[14px] text-[#0f172a] focus:border-[#2952cc] focus:outline-none transition shadow-xs cursor-pointer"
            >
              <option value="Semua modul">Semua modul</option>
              <option value="Dashboard">Dashboard</option>
              <option value="Superset">Superset</option>
              <option value="Hak Akses">Hak Akses</option>
              <option value="Preferensi">Preferensi</option>
              <option value="Pengguna">Pengguna</option>
            </select>
            <ChevronDown class="size-[16px] text-[#64748b] absolute right-[14px] top-[16px] pointer-events-none" />
          </div>
        </div>

        <!-- Rentang Waktu -->
        <div class="w-[170px]">
          <label class="block font-medium text-[14px] text-[#0f172a] leading-[20px] mb-1">Rentang Waktu</label>
          <div class="relative">
            <select
                v-model="selectedDateRange"
                class="w-full h-[48px] appearance-none rounded-[8px] border border-[#e2e8f0] bg-white px-[16px] pr-[36px] text-[14px] text-[#0f172a] focus:border-[#2952cc] focus:outline-none transition shadow-xs cursor-pointer"
            >
              <option value="24–30 Sep 2026">24–30 Sep 2026</option>
              <option value="7 Hari Terakhir">7 Hari Terakhir</option>
              <option value="30 Hari Terakhir">30 Hari Terakhir</option>
              <option value="Bulan Ini">Bulan Ini</option>
            </select>
            <ChevronDown class="size-[16px] text-[#64748b] absolute right-[14px] top-[16px] pointer-events-none" />
          </div>
        </div>
      </div>

      <!-- Activity Table (Figma 1:6243) -->
      <div class="bg-white border border-[#e2e8f0] rounded-[12px] shadow-[0px_4px_14px_0px_rgba(15,23,42,0.05)] overflow-hidden">
        <div class="overflow-x-auto">
          <div class="min-w-[1050px]">
            <!-- Header -->
            <div class="bg-[#f1f5f9] border-t border-b border-[#e2e8f0] h-[44px] px-[16px] gap-[8px] flex items-center text-[12px] font-normal text-[#475569] leading-[18px]">
              <div class="w-[40px] shrink-0">ID</div>
              <div class="w-[150px] shrink-0">Nama Lengkap</div>
              <div class="w-[150px] shrink-0">Email</div>
              <div class="w-[80px] shrink-0">Role</div>
              <div class="w-[250px] shrink-0">Aktivitas</div>
              <div class="w-[110px] shrink-0">Fitur/Modul</div>
              <div class="w-[148px] shrink-0">Waktu</div>
              <div class="w-[120px] shrink-0 text-center">Aksi</div>
            </div>

            <!-- Body -->
            <div class="divide-y divide-[#e2e8f0]">
              <div v-if="isLoading" class="py-[32px] text-center text-[#64748b] text-[14px]">
                <RotateCw class="size-[16px] animate-spin inline mr-2" />
                Memuat data log aktivitas...
              </div>
              <div v-else-if="filteredLogs.length === 0" class="py-[32px] text-center text-[#64748b] text-[14px]">
                Tidak ada log aktivitas yang cocok dengan filter.
              </div>
              <div
                  v-else
                  v-for="log in filteredLogs"
                  :key="log.id"
                  class="border-b border-[#e2e8f0] h-[58px] px-[16px] gap-[8px] flex items-center hover:bg-slate-50/70 transition"
              >
                <div class="w-[40px] shrink-0 text-[12px] text-[#475569]">{{ log.code }}</div>
                <div class="w-[150px] shrink-0 text-[14px] font-medium text-[#0f172a] truncate">{{ log.name }}</div>
                <div class="w-[150px] shrink-0 text-[12px] text-[#475569] truncate">{{ log.email }}</div>
                <div class="w-[80px] shrink-0 text-[12px] text-[#475569] truncate">{{ log.role }}</div>
                <div class="w-[250px] shrink-0 text-[14px] text-[#475569] truncate">{{ log.activity }}</div>
                <div class="w-[110px] shrink-0 text-[12px] text-[#475569] truncate">{{ log.module }}</div>
                <div class="w-[148px] shrink-0 text-[12px] text-[#475569]">{{ log.time }}</div>
                <div class="w-[120px] shrink-0 flex items-center justify-center">
                  <button
                      type="button"
                      @click="openDetail(log)"
                      class="size-[34px] rounded-[8px] border border-[#e2e8f0] flex items-center justify-center text-[#475569] hover:border-[#2952cc] hover:text-[#2952cc] transition cursor-pointer"
                      title="Lihat detail log"
                  >
                    <ArrowUpRight class="size-[16px]" />
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Pagination Footer -->
        <div class="border-t border-[#e2e8f0] p-[16px] flex items-center justify-between text-[12px] text-[#64748b]">
          <span>Menampilkan 1–{{ filteredLogs.length }} dari {{ totalItems || filteredLogs.length }} entri</span>
          <div class="flex items-center gap-[4px]">
            <button
                type="button"
                :disabled="currentPage <= 1"
                @click="currentPage > 1 && currentPage--"
                class="size-[32px] rounded-[8px] border border-[#e2e8f0] bg-white flex items-center justify-center text-[#64748b] hover:bg-slate-50 disabled:opacity-40 cursor-pointer"
            >
              <ChevronLeft class="size-[16px]" />
            </button>
            <button
                type="button"
                class="size-[32px] rounded-[8px] bg-[#2952cc] border border-[#2952cc] text-white flex items-center justify-center text-[12px]"
            >
              1
            </button>
            <button
                type="button"
                :disabled="currentPage >= totalPages"
                @click="currentPage < totalPages && currentPage++"
                class="size-[32px] rounded-[8px] border border-[#e2e8f0] bg-white flex items-center justify-center text-[#475569] hover:bg-slate-50 disabled:opacity-40 cursor-pointer"
            >
              <ChevronRight class="size-[16px]" />
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
