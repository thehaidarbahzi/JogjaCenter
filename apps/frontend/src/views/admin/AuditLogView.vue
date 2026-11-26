<script setup lang="ts">
import { ref, watch, onMounted } from 'vue'
import {
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  ArrowUpRight,
  RotateCw,
} from 'lucide-vue-next'
import { activityLogService, type ActivityLogFilter, type ActivityLogItem } from '@/services/activityLogService'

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

const logs = ref<LogItem[]>([])
const isLoading = ref(false)
const fetchError = ref('')
const currentPage = ref(1)
const perPage = 20
const totalItems = ref(0)
const totalPages = ref(1)

const searchQuery = ref('')
const selectedRole = ref('Semua role')
const selectedModule = ref('Semua modul')
const selectedDateRange = ref('Semua tanggal')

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
  let roleName = '—'
  if (apiLog.causer?.roles && Array.isArray(apiLog.causer.roles) && apiLog.causer.roles.length > 0) {
    const roleStrings = apiLog.causer.roles
      .map((r: any) => (typeof r === 'string' ? r : r.name))
      .filter(Boolean)
    const lowerRoles = roleStrings.map((r: string) => r.toLowerCase().replace(/\s+/g, ''))
    if (lowerRoles.includes('superadmin')) roleName = 'Superadmin'
    else if (lowerRoles.includes('admin')) roleName = 'Admin'
    else if (lowerRoles.includes('user')) roleName = 'User'
    else if (roleStrings[0]) roleName = roleStrings[0]
  } else if (!apiLog.causer) {
    roleName = 'Sistem'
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
    device: (apiLog.properties as any)?.device || '—',
    ip: (apiLog.properties as any)?.ip || '—',
    beforeJson: apiLog.attribute_changes?.old || (apiLog.properties as any)?.old || undefined,
    afterJson: apiLog.attribute_changes?.attributes || (apiLog.properties as any)?.attributes || apiLog.properties || undefined,
  }
}

function formatDateYmd(d: Date): string {
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `${y}-${m}-${day}`
}

function resolveDateRangeParams(): { from?: string; to?: string } {
  const now = new Date()
  const to = formatDateYmd(now)

  if (selectedDateRange.value === 'Hari Ini') {
    return { from: to, to }
  }
  if (selectedDateRange.value === '7 Hari Terakhir') {
    const start = new Date(now)
    start.setDate(now.getDate() - 6)
    return { from: formatDateYmd(start), to }
  }
  if (selectedDateRange.value === '30 Hari Terakhir') {
    const start = new Date(now)
    start.setDate(now.getDate() - 29)
    return { from: formatDateYmd(start), to }
  }
  if (selectedDateRange.value === 'Bulan Ini') {
    const start = new Date(now.getFullYear(), now.getMonth(), 1)
    return { from: formatDateYmd(start), to }
  }
  return {}
}

async function fetchLogs() {
  isLoading.value = true
  fetchError.value = ''
  try {
    const params: ActivityLogFilter = {
      per_page: perPage,
      page: currentPage.value,
    }
    if (searchQuery.value.trim()) {
      params.search = searchQuery.value.trim()
    }
    if (selectedRole.value !== 'Semua role') {
      params.role = selectedRole.value
    }
    if (selectedModule.value !== 'Semua modul') {
      params.log_name = selectedModule.value.toLowerCase()
    }
    const { from, to } = resolveDateRangeParams()
    if (from) params.from = from
    if (to) params.to = to

    const res = await activityLogService.getLogs(params)
    if (res && Array.isArray(res.data)) {
      logs.value = res.data.map(mapApiLogToItem)
      totalItems.value = res.meta?.total ?? res.data.length
      totalPages.value = Math.max(1, res.meta?.last_page ?? 1)
      currentPage.value = res.meta?.current_page ?? currentPage.value
    } else {
      logs.value = []
      totalItems.value = 0
      totalPages.value = 1
    }
  } catch (err: any) {
    console.warn('Gagal memuat log aktivitas dari backend:', err)
    logs.value = []
    fetchError.value = err?.response?.data?.message || 'Gagal memuat data log aktivitas dari server.'
  } finally {
    isLoading.value = false
  }
}

let searchDebounceTimer: ReturnType<typeof setTimeout> | null = null
watch([selectedRole, selectedModule, selectedDateRange], () => {
  currentPage.value = 1
  fetchLogs()
})

watch(searchQuery, () => {
  if (searchDebounceTimer) clearTimeout(searchDebounceTimer)
  searchDebounceTimer = setTimeout(() => {
    currentPage.value = 1
    fetchLogs()
  }, 300)
})

function goToPage(page: number) {
  if (page < 1 || page > totalPages.value || page === currentPage.value) return
  currentPage.value = page
  fetchLogs()
}

onMounted(() => {
  fetchLogs()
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
    <!-- Detail View Mode (Figma 353:51911) -->
    <div v-if="activeDetailLog" class="space-y-[24px]">
      <div class="flex items-center justify-between gap-4">
        <div>
          <h1 class="font-bold text-[28px] text-[#0f172a] leading-[36px]">
            Detail Log Aktivitas
          </h1>
        </div>
        <button
            type="button"
            @click="closeDetail"
            class="w-[156px] h-[48px] bg-[#183278] hover:bg-[#0f2260] active:bg-[#0a1845] rounded-[8px] font-medium text-[14px] text-white flex items-center justify-center transition cursor-pointer shrink-0"
        >
          ← Kembali
        </button>
      </div>

      <!-- JSON Diff Card (Figma 353:51951) -->
      <div class="bg-white border border-[#e2e8f0] rounded-[12px] p-[24px] space-y-[16px] shadow-[0px_4px_14px_0px_rgba(15,23,42,0.05)]">
        <h2 class="font-semibold text-[16px] text-[#0f172a] leading-[24px]">
          Perubahan sebelum dan sesudah
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-[16px]">
          <!-- Panel Sebelum -->
          <div class="bg-[#101828] rounded-[8px] overflow-hidden flex flex-col min-h-[290px]">
            <div class="bg-[#475569] px-[16px] py-[12px] flex items-center justify-between text-white shrink-0">
              <span class="font-medium text-[14px] leading-[20px]">Sebelum</span>
              <span class="font-normal text-[12px] leading-[18px]">JSON</span>
            </div>
            <div class="flex-1 p-[16px] overflow-auto font-mono text-[12px] leading-[18px] text-[#e2e8f0]">
              <div v-if="activeDetailLog.beforeJson" class="space-y-[8px]">
                <div
                  v-for="(line, idx) in JSON.stringify(activeDetailLog.beforeJson, null, 2).split('\n')"
                  :key="`before-${idx}`"
                  class="flex items-start gap-[12px]"
                >
                  <span class="w-[4px] self-stretch min-h-[18px] bg-[#64748b] rounded-[2px] shrink-0"></span>
                  <span class="whitespace-pre-wrap break-words flex-1 min-w-0">{{ line }}</span>
                </div>
              </div>
              <p v-else class="text-slate-400 italic">Tidak ada snapshot kondisi sebelum aksi (Initial Creation / View Action)</p>
            </div>
          </div>

          <!-- Panel Sesudah -->
          <div class="bg-[#101828] rounded-[8px] overflow-hidden flex flex-col min-h-[290px]">
            <div class="bg-[#15803d] px-[16px] py-[12px] flex items-center justify-between text-white shrink-0">
              <span class="font-medium text-[14px] leading-[20px]">Sesudah</span>
              <span class="font-normal text-[12px] leading-[18px]">JSON</span>
            </div>
            <div class="flex-1 p-[16px] overflow-auto font-mono text-[12px] leading-[18px] text-[#e2e8f0]">
              <div v-if="activeDetailLog.afterJson" class="space-y-[8px]">
                <div
                  v-for="(line, idx) in JSON.stringify(activeDetailLog.afterJson, null, 2).split('\n')"
                  :key="`after-${idx}`"
                  class="flex items-start gap-[12px]"
                >
                  <span class="w-[4px] self-stretch min-h-[18px] bg-[#15803d] rounded-[2px] shrink-0"></span>
                  <span class="whitespace-pre-wrap break-words flex-1 min-w-0">{{ line }}</span>
                </div>
              </div>
              <p v-else class="text-slate-400 italic">Tidak ada payload perubahan data</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Table Mode (Figma 353:52002) -->
    <div v-else class="space-y-[24px]">
      <!-- Header -->
      <div>
        <h1 class="font-bold text-[28px] text-[#0f172a] leading-[36px]">
          Log Aktivitas
        </h1>
        <p class="text-[14px] text-[#64748b] leading-[22px] mt-1">
          Audit perubahan, akses, dan kejadian keamanan di seluruh modul Jogja Center.
        </p>
      </div>

      <!-- Filters (Figma 353:52011) -->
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

        <!-- Rentang tanggal -->
        <div class="w-[282px] max-w-full">
          <label class="block font-medium text-[14px] text-[#0f172a] leading-[20px] mb-1">Rentang tanggal</label>
          <div class="relative">
            <select
                v-model="selectedDateRange"
                class="w-full h-[48px] appearance-none rounded-[8px] border border-[#e2e8f0] bg-white px-[16px] pr-[36px] text-[14px] text-[#0f172a] focus:border-[#2952cc] focus:outline-none transition shadow-xs cursor-pointer"
            >
              <option value="Semua tanggal">Semua tanggal</option>
              <option value="Hari Ini">Hari Ini</option>
              <option value="7 Hari Terakhir">7 Hari Terakhir</option>
              <option value="30 Hari Terakhir">30 Hari Terakhir</option>
              <option value="Bulan Ini">Bulan Ini</option>
            </select>
            <ChevronDown class="size-[16px] text-[#64748b] absolute right-[14px] top-[16px] pointer-events-none" />
          </div>
        </div>
      </div>

      <!-- Error Alert -->
      <div
        v-if="fetchError"
        class="p-3.5 rounded-[8px] bg-rose-50 border border-rose-200 text-rose-800 text-[13px] font-medium flex items-center justify-between"
      >
        <span>{{ fetchError }}</span>
        <button type="button" @click="fetchLogs" class="text-[#2952cc] hover:underline font-semibold cursor-pointer">
          Coba lagi
        </button>
      </div>

      <!-- Activity Table (Figma 353:52031) -->
      <div class="bg-white border border-[#e2e8f0] rounded-[12px] shadow-[0px_4px_14px_0px_rgba(15,23,42,0.05)] overflow-hidden">
        <div class="overflow-x-auto">
          <div class="min-w-[1050px]">
            <!-- Header -->
            <div class="bg-[#f1f5f9] border-b border-[#e2e8f0] h-[44px] px-[16px] gap-[8px] flex items-center text-[12px] font-normal text-[#475569] leading-[18px]">
              <div class="w-[72px] shrink-0">ID</div>
              <div class="w-[140px] shrink-0">Nama Lengkap</div>
              <div class="w-[150px] shrink-0">Email</div>
              <div class="w-[80px] shrink-0">Role</div>
              <div class="w-[240px] shrink-0">Aktivitas</div>
              <div class="w-[110px] shrink-0">Fitur/Modul</div>
              <div class="w-[148px] shrink-0">Waktu</div>
              <div class="w-[100px] shrink-0">Aksi</div>
            </div>

            <!-- Body -->
            <div class="divide-y divide-[#e2e8f0]">
              <div v-if="isLoading" class="py-[32px] text-center text-[#64748b] text-[14px]">
                <RotateCw class="size-[16px] animate-spin inline mr-2" />
                Memuat data log aktivitas...
              </div>
              <div v-else-if="logs.length === 0" class="py-[32px] text-center text-[#64748b] text-[14px]">
                Tidak ada log aktivitas yang cocok dengan filter.
              </div>
              <div
                  v-else
                  v-for="log in logs"
                  :key="log.id"
                  class="h-[58px] px-[16px] gap-[8px] flex items-center hover:bg-slate-50/70 transition"
              >
                <div class="w-[72px] shrink-0 text-[12px] text-[#475569] truncate">{{ log.code }}</div>
                <div class="w-[140px] shrink-0 text-[14px] font-medium text-[#0f172a] truncate">{{ log.name }}</div>
                <div class="w-[150px] shrink-0 text-[12px] text-[#475569] truncate">{{ log.email }}</div>
                <div class="w-[80px] shrink-0 text-[12px] text-[#475569] truncate">{{ log.role }}</div>
                <div class="w-[240px] shrink-0 text-[14px] text-[#475569] truncate">{{ log.activity }}</div>
                <div class="w-[110px] shrink-0 text-[12px] text-[#475569] truncate">{{ log.module }}</div>
                <div class="w-[148px] shrink-0 text-[12px] text-[#475569]">{{ log.time }}</div>
                <div class="w-[100px] shrink-0 flex items-center">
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
        <div class="border-t border-[#e2e8f0] px-[16px] py-[12px] flex items-center justify-between text-[12px] text-[#64748b]">
          <span>Menampilkan {{ logs.length ? `${(currentPage - 1) * perPage + 1}–${(currentPage - 1) * perPage + logs.length}` : '0' }} dari {{ totalItems }} aktivitas</span>
          <div class="flex items-center gap-[8px]">
            <button
                type="button"
                :disabled="currentPage <= 1"
                @click="goToPage(currentPage - 1)"
                class="size-[32px] rounded-[8px] border border-[#e2e8f0] bg-white flex items-center justify-center text-[#64748b] hover:bg-slate-50 disabled:opacity-40 cursor-pointer disabled:cursor-not-allowed"
            >
              <ChevronLeft class="size-[16px]" />
            </button>
            <button
                v-for="page in totalPages"
                :key="page"
                type="button"
                @click="goToPage(page)"
                :class="[
                  'size-[32px] rounded-[8px] border flex items-center justify-center text-[12px] cursor-pointer transition',
                  page === currentPage
                    ? 'bg-[#2952cc] border-[#2952cc] text-white'
                    : 'bg-white border-[#e2e8f0] text-[#475569] hover:bg-slate-50',
                ]"
            >
              {{ page }}
            </button>
            <button
                type="button"
                :disabled="currentPage >= totalPages"
                @click="goToPage(currentPage + 1)"
                class="size-[32px] rounded-[8px] border border-[#e2e8f0] bg-white flex items-center justify-center text-[#475569] hover:bg-slate-50 disabled:opacity-40 cursor-pointer disabled:cursor-not-allowed"
            >
              <ChevronRight class="size-[16px]" />
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
