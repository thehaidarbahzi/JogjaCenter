<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import {
  LayoutDashboard,
  Globe2,
  CalendarClock,
  ChevronDown,
  Pencil,
  Trash2,
  ChevronLeft,
  ChevronRight,
} from 'lucide-vue-next'
import { dashboardContentService } from '@/services/dashboardContentService'
import { menuService } from '@/services/menuService'

const router = useRouter()

export interface DashboardAdminItem {
  id: number
  title: string
  kategori: string
  sumberData: string
  publikasi: 'Public' | 'Private' | 'Draft'
  createdAt: string
  updatedAt: string
}

// Default mock dashboards matching Figma Node 1:6649
const dashboards = ref<DashboardAdminItem[]>([
  {
    id: 1,
    title: 'Kunjungan Wisatawan Bulanan',
    kategori: 'Pariwisata',
    sumberData: 'bi.jogjakota.go.id',
    publikasi: 'Public',
    createdAt: '28 Jul 2026',
    updatedAt: 'Hari ini, 08:30',
  },
  {
    id: 2,
    title: 'Sebaran Fasilitas Kesehatan',
    kategori: 'Kesehatan',
    sumberData: 'bi.dinkes.jogjakota.go.id',
    publikasi: 'Public',
    createdAt: '12 Agu 2026',
    updatedAt: '25 Sep 2026',
  },
  {
    id: 3,
    title: 'Indikator Pendidikan Dasar',
    kategori: 'Pendidikan',
    sumberData: 'superset.bappeda.go.id',
    publikasi: 'Private',
    createdAt: '01 Agu 2026',
    updatedAt: '10 Okt 2026',
  },
  {
    id: 4,
    title: 'Pendapatan Retribusi Wisata',
    kategori: 'Pariwisata',
    sumberData: 'data.pariwisata.jogjakota.go.id',
    publikasi: 'Draft',
    createdAt: '20 Agu 2026',
    updatedAt: '02 Okt 2026',
  },
  {
    id: 5,
    title: 'Monitoring Kualitas Udara',
    kategori: 'Lingkungan',
    sumberData: 'bi.jogjakota.go.id',
    publikasi: 'Public',
    createdAt: '05 Sep 2026',
    updatedAt: '09 Okt 2026',
  },
])

const isLoading = ref(false)

onMounted(async () => {
  await loadDashboards()
})

async function loadDashboards() {
  isLoading.value = true
  try {
    const [contents, menus] = await Promise.all([
      dashboardContentService.getAll().catch(() => []),
      menuService.getAll().catch(() => []),
    ])

    const menuMap = new Map<number, string>()
    menus.forEach((m) => menuMap.set(m.id, m.name))

    if (contents && contents.length > 0) {
      dashboards.value = contents.map((c) => ({
        id: c.id,
        title: c.name,
        kategori: c.menu_id && menuMap.has(c.menu_id) ? (menuMap.get(c.menu_id) as string) : 'Pariwisata',
        sumberData: 'bi.jogjakota.go.id',
        publikasi: c.visibility === 'public' ? 'Public' : c.visibility === 'private' ? 'Private' : 'Draft',
        createdAt: c.created_at ? new Date(c.created_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '—',
        updatedAt: c.updated_at ? new Date(c.updated_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : 'Hari ini',
      }))
    }
  } catch (err) {
    console.warn('Gagal memuat dashboard dari backend, menggunakan data contoh:', err)
  } finally {
    isLoading.value = false
  }
}

// Summary Metrics (dynamic reactive calculations)
const totalDashboard = computed(() => dashboards.value.length)
const totalTerbit = computed(() => dashboards.value.filter((d) => d.publikasi === 'Public').length)
const totalDraft = computed(() => dashboards.value.filter((d) => d.publikasi === 'Draft').length)

// Search & Filter
const searchQuery = ref('')
const selectedPublikasi = ref('Semua publikasi')

const filteredDashboards = computed(() => {
  return dashboards.value.filter((d) => {
    const q = searchQuery.value.trim().toLowerCase()
    const matchesSearch =
      !q ||
      d.title.toLowerCase().includes(q) ||
      d.kategori.toLowerCase().includes(q) ||
      d.sumberData.toLowerCase().includes(q)

    let matchesPub = true
    if (selectedPublikasi.value === 'Public') {
      matchesPub = d.publikasi === 'Public'
    } else if (selectedPublikasi.value === 'Private') {
      matchesPub = d.publikasi === 'Private'
    } else if (selectedPublikasi.value === 'Draft') {
      matchesPub = d.publikasi === 'Draft'
    }

    return matchesSearch && matchesPub
  })
})

function handleGoToCreate() {
  router.push('/admin/dashboards/create')
}

function handleGoToEdit(id: number) {
  router.push(`/admin/dashboards/${id}/edit`)
}

async function handleDelete(id: number, title: string) {
  if (confirm(`Apakah Anda yakin ingin menghapus dashboard "${title}"?`)) {
    try {
      await dashboardContentService.delete(id)
    } catch (e) {
      console.warn('Backend delete failed, removing locally:', e)
    }
    dashboards.value = dashboards.value.filter((d) => d.id !== id)
  }
}
</script>

<template>
  <div class="flex flex-col gap-[24px] w-full max-w-[1200px] font-sans">
    <!-- Page Header (Figma 1:6653) -->
    <div class="flex flex-col gap-[4px] items-start min-h-[72px] w-full">
      <p class="font-normal text-[12px] leading-[18px] text-[#2952cc] w-full">
        Administrasi / Dashboard
      </p>
      <h1 class="font-bold text-[28px] leading-[36px] text-[#0f172a] w-full">
        Kelola Dashboard
      </h1>
      <p class="font-normal text-[14px] leading-[22px] text-[#64748b] w-full">
        Kelola katalog, pemilik, dan status publikasi dashboard pemerintah kota.
      </p>
    </div>

    <!-- Dashboard Summary (3 Cards - Figma 1:6658) -->
    <div class="flex flex-col sm:flex-row gap-[16px] items-start w-full">
      <!-- Card 1: Total Dashboard (Gold Border) -->
      <div class="bg-white border border-[#c9971c] rounded-[12px] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] flex flex-1 gap-[12px] h-[88px] items-center p-[16px] w-full">
        <div class="bg-[#fbf3dc] flex items-center justify-center rounded-[8px] shrink-0 size-[40px]">
          <LayoutDashboard class="size-[20px] text-[#c9971c]" />
        </div>
        <div class="flex flex-1 flex-col gap-[2px] items-start">
          <p class="font-normal text-[12px] leading-[18px] text-[#64748b]">Total dashboard</p>
          <p class="font-bold text-[22px] leading-[28px] text-[#0f172a]">{{ totalDashboard }}</p>
          <p class="font-normal text-[12px] leading-[18px] text-[#64748b]">Koleksi dashboard aktif</p>
        </div>
      </div>

      <!-- Card 2: Sudah Terbit -->
      <div class="bg-white border border-[#e2e8f0] rounded-[12px] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] flex flex-1 gap-[12px] h-[88px] items-center p-[16px] w-full">
        <div class="bg-[#eaf0ff] flex items-center justify-center rounded-[8px] shrink-0 size-[40px]">
          <Globe2 class="size-[20px] text-[#2952cc]" />
        </div>
        <div class="flex flex-1 flex-col gap-[2px] items-start">
          <p class="font-normal text-[12px] leading-[18px] text-[#64748b]">Sudah terbit</p>
          <p class="font-bold text-[22px] leading-[28px] text-[#0f172a]">{{ totalTerbit }}</p>
          <p class="font-normal text-[12px] leading-[18px] text-[#64748b]">Dapat diakses public/private</p>
        </div>
      </div>

      <!-- Card 3: Draft -->
      <div class="bg-white border border-[#e2e8f0] rounded-[12px] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] flex flex-1 gap-[12px] h-[88px] items-center p-[16px] w-full">
        <div class="bg-[#eaf0ff] flex items-center justify-center rounded-[8px] shrink-0 size-[40px]">
          <CalendarClock class="size-[20px] text-[#2952cc]" />
        </div>
        <div class="flex flex-1 flex-col gap-[2px] items-start">
          <p class="font-normal text-[12px] leading-[18px] text-[#64748b]">Draft</p>
          <p class="font-bold text-[22px] leading-[28px] text-[#0f172a]">{{ totalDraft }}</p>
          <p class="font-normal text-[12px] leading-[18px] text-[#64748b]">Tidak dapat diakses public/private</p>
        </div>
      </div>
    </div>

    <!-- Search and Filters (Figma 1:6683) -->
    <div class="flex flex-col sm:flex-row gap-[12px] items-end w-full">
      <!-- Search Input -->
      <div class="flex flex-1 flex-col gap-[4px] items-start w-full">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">Pencarian</label>
        <div class="bg-white border border-[#e2e8f0] flex h-[48px] items-center px-[16px] rounded-[8px] w-full">
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Cari judul dashboard"
            class="w-full bg-transparent text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#64748b] focus:outline-none"
          />
        </div>
      </div>

      <!-- Publikasi Dropdown Filter -->
      <div class="flex flex-col gap-[4px] items-start w-full sm:w-[176px]">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">Publikasi</label>
        <div class="relative bg-white border border-[#e2e8f0] flex h-[48px] items-center px-[16px] rounded-[8px] w-full">
          <select
            v-model="selectedPublikasi"
            class="w-full bg-transparent font-normal text-[14px] leading-[22px] text-[#475569] focus:outline-none appearance-none cursor-pointer pr-6"
          >
            <option>Semua publikasi</option>
            <option>Public</option>
            <option>Private</option>
            <option>Draft</option>
          </select>
          <ChevronDown class="size-[16px] text-slate-400 absolute right-4 pointer-events-none" />
        </div>
      </div>

      <!-- Toolbar Action Button -->
      <button
        type="button"
        @click="handleGoToCreate"
        class="bg-[#2952cc] hover:bg-blue-700 active:bg-blue-800 flex h-[48px] items-center justify-center rounded-[8px] w-full sm:w-[132px] font-medium text-[14px] leading-[20px] text-white transition cursor-pointer shrink-0"
      >
        Tambah
      </button>
    </div>

    <!-- Dashboard Table Card (Figma 1:6692) -->
    <div class="bg-white border border-[#e2e8f0] flex flex-col items-start overflow-hidden rounded-[12px] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] w-full">
      <!-- Table Heading (h-[44px], bg-[#f1f5f9]) -->
      <div class="bg-[#f1f5f9] flex font-normal h-[44px] items-center leading-[18px] px-[16px] text-[12px] text-[#475569] uppercase tracking-wider w-full select-none">
        <span class="w-[40px] shrink-0">ID</span>
        <span class="w-[270px] shrink-0">DASHBOARD</span>
        <span class="w-[130px] shrink-0">KATEGORI</span>
        <span class="w-[140px] shrink-0">SUMBER DATA</span>
        <span class="w-[110px] shrink-0">PUBLIKASI</span>
        <span class="w-[130px] shrink-0">CREATED AT</span>
        <span class="w-[134px] shrink-0">UPDATED AT</span>
        <span class="w-[150px] text-center shrink-0">AKSI</span>
      </div>

      <!-- Table Body -->
      <div class="w-full divide-y divide-[#e2e8f0]">
        <div v-if="isLoading" class="h-[64px] flex items-center justify-center text-slate-500 text-xs w-full">
          Memuat data dashboard...
        </div>
        <div v-else-if="filteredDashboards.length === 0" class="h-[64px] flex items-center justify-center text-slate-500 text-xs w-full">
          Tidak ada dashboard yang cocok dengan pencarian.
        </div>
        <div
          v-else
          v-for="dash in filteredDashboards"
          :key="dash.id"
          class="flex h-[64px] items-center px-[16px] w-full hover:bg-slate-50/70 transition"
        >
          <!-- ID -->
          <span class="w-[40px] font-medium text-[14px] leading-[20px] text-[#0f172a] shrink-0">
            {{ dash.id }}
          </span>

          <!-- DASHBOARD -->
          <span class="w-[270px] font-medium text-[14px] leading-[20px] text-[#0f172a] shrink-0 truncate pr-3">
            {{ dash.title }}
          </span>

          <!-- KATEGORI -->
          <span class="w-[130px] font-normal text-[14px] leading-[22px] text-[#475569] shrink-0 truncate pr-2">
            {{ dash.kategori }}
          </span>

          <!-- SUMBER DATA -->
          <span class="w-[140px] font-normal text-[12px] leading-[18px] text-[#2952cc] shrink-0 truncate pr-2">
            {{ dash.sumberData }}
          </span>

          <!-- PUBLIKASI -->
          <div class="w-[110px] shrink-0">
            <div
              v-if="dash.publikasi === 'Public'"
              class="bg-[#dcfce7] inline-flex gap-[6px] h-[28px] items-center px-[10px] rounded-full"
            >
              <span class="size-[6px] rounded-full bg-[#15803d]"></span>
              <span class="font-normal text-[12px] leading-[18px] text-[#15803d]">Public</span>
            </div>
            <div
              v-else-if="dash.publikasi === 'Private'"
              class="bg-[#eaf0ff] inline-flex gap-[6px] h-[28px] items-center px-[10px] rounded-full"
            >
              <span class="size-[6px] rounded-full bg-[#2952cc]"></span>
              <span class="font-normal text-[12px] leading-[18px] text-[#2952cc]">Private</span>
            </div>
            <div
              v-else
              class="bg-[#fef3c7] inline-flex gap-[6px] h-[28px] items-center px-[10px] rounded-full"
            >
              <span class="size-[6px] rounded-full bg-[#a16207]"></span>
              <span class="font-normal text-[12px] leading-[18px] text-[#a16207]">Draft</span>
            </div>
          </div>

          <!-- CREATED AT -->
          <span class="w-[130px] font-normal text-[12px] leading-[18px] text-[#64748b] shrink-0">
            {{ dash.createdAt }}
          </span>

          <!-- UPDATED AT -->
          <span class="w-[134px] font-normal text-[12px] leading-[18px] text-[#64748b] shrink-0">
            {{ dash.updatedAt }}
          </span>

          <!-- AKSI (34px buttons with Pencil and Trash2) -->
          <div class="w-[150px] flex items-center justify-center gap-[8px] shrink-0">
            <button
              type="button"
              @click="handleGoToEdit(dash.id)"
              class="border border-[#e2e8f0] flex items-center justify-center rounded-[8px] size-[34px] hover:bg-slate-50 text-slate-600 transition cursor-pointer"
              title="Edit"
            >
              <Pencil class="size-[16px]" />
            </button>
            <button
              type="button"
              @click="handleDelete(dash.id, dash.title)"
              class="border border-[#e2e8f0] flex items-center justify-center rounded-[8px] size-[34px] hover:bg-rose-50 text-slate-600 hover:text-rose-600 transition cursor-pointer"
              title="Delete"
            >
              <Trash2 class="size-[16px]" />
            </button>
          </div>
        </div>
      </div>

      <!-- Table Footer (Pagination) -->
      <div class="border-t border-[#e2e8f0] flex items-center justify-between p-[16px] w-full text-[12px] leading-[18px] text-[#64748b]">
        <span>Menampilkan 1–{{ filteredDashboards.length }} dari {{ filteredDashboards.length }} dashboard</span>
        <div class="flex gap-[4px] items-center">
          <button
            type="button"
            disabled
            class="border border-[#e2e8f0] flex items-center justify-center opacity-50 rounded-[8px] size-[32px] cursor-not-allowed"
          >
            <ChevronLeft class="size-[16px]" />
          </button>
          <div class="bg-[#2952cc] flex items-center justify-center rounded-[8px] size-[32px] text-white font-normal text-[12px]">
            1
          </div>
          <button
            type="button"
            disabled
            class="border border-[#e2e8f0] flex items-center justify-center opacity-50 rounded-[8px] size-[32px] cursor-not-allowed"
          >
            <ChevronRight class="size-[16px]" />
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
