<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import {
  LayoutDashboard,
  Globe2,
  CalendarClock,
  Pencil,
  Trash2,
  ChevronLeft,
  ChevronRight,
  Info,
} from 'lucide-vue-next'
import { dashboardContentService } from '@/services/dashboardContentService'
import { menuService } from '@/services/menuService'
import ConfirmDeleteModal from '@/components/common/ConfirmDeleteModal.vue'
import BaseSelect from '@/components/common/BaseSelect.vue'
import { useAuth } from '@/composables/useAuth'

const router = useRouter()
const { hasPermission } = useAuth()

export interface DashboardAdminItem {
  id: number
  title: string
  kategori: string
  sumberData: string
  publikasi: 'Public' | 'Private' | 'Draft'
  createdAt: string
  updatedAt: string
}

const dashboards = ref<DashboardAdminItem[]>([])
const totalCategoriesCount = ref(0)
const isLoading = ref(false)

// Delete confirmation modal & feedback state
const isDeleteModalOpen = ref(false)
const dashboardToDelete = ref<{ id: number; title: string } | null>(null)
const isDeleting = ref(false)
const actionFeedback = ref('')
const actionStatus = ref<'success' | 'error'>('error')

onMounted(async () => {
  await loadDashboards()
})

async function loadDashboards() {
  isLoading.value = true
  try {
    const [contents, menus] = await Promise.all([
      dashboardContentService.getAll(),
      menuService.getAll(),
    ])

    const menuMap = new Map<number, string>()
    menus.forEach((m) => menuMap.set(m.id, m.name))
    totalCategoriesCount.value = menus.length

    if (Array.isArray(contents)) {
      dashboards.value = contents.map((c) => ({
        id: c.id,
        title: c.name,
        kategori: c.menu_id && menuMap.has(c.menu_id) ? (menuMap.get(c.menu_id) as string) : '—',
        sumberData: c.superset_connection?.host
          ? `${c.superset_connection.host} (${c.superset_id})`
          : c.superset_id || '—',
        publikasi: c.visibility === 'public' ? 'Public' : c.visibility === 'private' ? 'Private' : 'Draft',
        createdAt: c.created_at ? new Date(c.created_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '—',
        updatedAt: c.updated_at ? new Date(c.updated_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '—',
      }))
    }
  } catch (err: any) {
    console.warn('Gagal memuat dashboard dari backend:', err)
    actionStatus.value = 'error'
    actionFeedback.value = err?.response?.data?.message || 'Gagal memuat data dashboard dari server.'
  } finally {
    isLoading.value = false
  }
}

// Summary Metrics (dynamic reactive calculations)
const totalDashboard = computed(() => dashboards.value.length)
const totalTerbit = computed(() => dashboards.value.filter((d) => d.publikasi !== 'Draft').length)
const totalDraft = computed(() => dashboards.value.filter((d) => d.publikasi === 'Draft').length)

// Search, Filter & Pagination
const searchQuery = ref('')
const selectedPublikasi = ref('Semua publikasi')
const currentPage = ref(1)
const perPage = 10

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

const totalPages = computed(() => Math.max(1, Math.ceil(filteredDashboards.value.length / perPage)))
const paginatedDashboards = computed(() => {
  const start = (currentPage.value - 1) * perPage
  return filteredDashboards.value.slice(start, start + perPage)
})

watch([searchQuery, selectedPublikasi], () => {
  currentPage.value = 1
})

watch(totalPages, (pages) => {
  if (currentPage.value > pages) {
    currentPage.value = pages
  }
})

function handleGoToCreate() {
  router.push('/admin/dashboards/create')
}

function handleGoToEdit(id: number) {
  router.push(`/admin/dashboards/${id}/edit`)
}

function handleDeleteDashboard(id: number, title: string) {
  dashboardToDelete.value = { id, title }
  isDeleteModalOpen.value = true
}

async function confirmDeleteDashboard() {
  if (!dashboardToDelete.value) return
  isDeleting.value = true
  actionFeedback.value = ''
  const id = dashboardToDelete.value.id
  try {
    await dashboardContentService.delete(id)
    dashboards.value = dashboards.value.filter((d) => d.id !== id)
    actionStatus.value = 'success'
    actionFeedback.value = 'Dashboard berhasil dihapus.'
    setTimeout(() => { actionFeedback.value = '' }, 3500)
  } catch (err: any) {
    console.warn('Backend delete failed:', err)
    actionStatus.value = 'error'
    actionFeedback.value = err?.response?.data?.message || 'Gagal menghapus dashboard di server.'
    setTimeout(() => { actionFeedback.value = '' }, 4500)
  } finally {
    isDeleting.value = false
    isDeleteModalOpen.value = false
    dashboardToDelete.value = null
  }
}
</script>

<template>
  <div class="flex flex-col gap-[24px] w-full max-w-[1200px] font-sans">
    <!-- Page Header (Figma 353:52438) -->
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

    <!-- Action Feedback Banner -->
    <div
      v-if="actionFeedback"
      :class="[
        'p-3.5 rounded-[8px] text-[13px] font-medium flex items-center justify-between shadow-xs',
        actionStatus === 'success'
          ? 'bg-emerald-50 border border-emerald-200 text-emerald-800'
          : 'bg-rose-50 border border-rose-200 text-rose-800',
      ]"
    >
      <span>{{ actionFeedback }}</span>
      <button
        type="button"
        @click="actionFeedback = ''"
        class="cursor-pointer font-bold ml-2 text-base leading-none hover:opacity-75"
      >
        ×
      </button>
    </div>

    <!-- Summary Metrics (3 Cards - Figma 353:52438) -->
    <div class="flex flex-col sm:flex-row gap-[16px] items-start w-full">
      <!-- Card 1: Total Dashboard (Primary Gold border) -->
      <div class="bg-white border border-[#c9971c] rounded-[12px] drop-shadow-[0px_4px_8px_rgba(15,23,42,0.04)] flex flex-1 gap-[12px] h-[88px] items-center p-[16px] w-full">
        <div class="bg-[#fbf3dc] flex items-center justify-center rounded-[8px] shrink-0 size-[40px]">
          <LayoutDashboard class="size-[20px] text-[#c9971c]" />
        </div>
        <div class="flex flex-1 flex-col gap-[2px] items-start">
          <p class="font-normal text-[12px] leading-[18px] text-[#64748b]">Total dashboard</p>
          <p class="font-bold text-[22px] leading-[28px] text-[#0f172a]">{{ totalDashboard }}</p>
          <p class="font-normal text-[12px] leading-[18px] text-[#64748b]">{{ totalCategoriesCount }} kategori layanan</p>
        </div>
      </div>

      <!-- Card 2: Sudah Terbit -->
      <div class="bg-white border border-[#e2e8f0] rounded-[12px] drop-shadow-[0px_4px_8px_rgba(15,23,42,0.04)] flex flex-1 gap-[12px] h-[88px] items-center p-[16px] w-full">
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
      <div class="bg-white border border-[#e2e8f0] rounded-[12px] drop-shadow-[0px_4px_8px_rgba(15,23,42,0.04)] flex flex-1 gap-[12px] h-[88px] items-center p-[16px] w-full">
        <div class="bg-[#eaf0ff] flex items-center justify-center rounded-[8px] shrink-0 size-[40px]">
          <CalendarClock class="size-[20px] text-[#2952cc]" />
        </div>
        <div class="flex flex-1 flex-col gap-[2px] items-start">
          <p class="font-normal text-[12px] leading-[18px] text-[#64748b]">Draft</p>
          <p class="font-bold text-[22px] leading-[28px] text-[#0f172a]">{{ totalDraft }}</p>
          <p class="font-normal text-[12px] leading-[18px] text-[#64748b]">Perlu peninjauan</p>
        </div>
      </div>
    </div>

    <!-- Search and Filters Toolbar (Figma 1:6641) -->
    <div class="flex flex-col sm:flex-row gap-[12px] items-end w-full">
      <!-- Search Input -->
      <div class="flex flex-1 flex-col gap-[4px] items-start w-full">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">Pencarian</label>
        <div class="bg-white border border-[#e2e8f0] flex h-[48px] items-center px-[16px] rounded-[8px] w-full">
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Cari dashboard, kategori, sumber data"
            class="w-full bg-transparent text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#64748b] focus:outline-none"
          />
        </div>
      </div>

      <!-- Publikasi Filter -->
      <div class="flex flex-col gap-[4px] items-start w-full sm:w-[176px]">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">Publikasi</label>
        <BaseSelect
          v-model="selectedPublikasi"
          aria-label="Filter Publikasi"
          :options="['Semua publikasi', 'Public', 'Private', 'Draft']"
        />
      </div>

      <!-- Add Action Button (Figma 353:52438: Primary Button) -->
      <button
        v-if="hasPermission('dashboard', 'buat')"
        type="button"
        @click="handleGoToCreate"
        class="bg-[#2952cc] hover:bg-blue-700 active:bg-blue-800 flex h-[48px] items-center justify-center rounded-[8px] w-full sm:w-[132px] font-medium text-[14px] leading-[20px] text-white transition cursor-pointer shrink-0"
      >
        Tambah
      </button>
    </div>

    <!-- Dashboards Table Card (Figma 1:6649) -->
    <div class="bg-white border border-[#e2e8f0] flex flex-col items-start overflow-hidden rounded-[12px] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] w-full">
      <div class="w-full overflow-x-auto">
        <div class="min-w-[1040px]">
          <!-- Table Heading (h-[44px], bg-[#f1f5f9]) -->
          <div class="bg-[#f1f5f9] flex font-normal h-[44px] items-center leading-[18px] px-[16px] text-[12px] text-[#475569] uppercase tracking-wider w-full select-none">
            <span class="w-[40px] shrink-0">ID</span>
            <span class="w-[270px] shrink-0">DASHBOARD</span>
            <span class="w-[130px] shrink-0">KATEGORI</span>
            <span class="w-[140px] shrink-0">SUMBER DATA</span>
            <span class="w-[110px] shrink-0">PUBLIKASI</span>
            <span class="w-[110px] shrink-0">CREATED AT</span>
            <span class="w-[110px] shrink-0">UPDATED AT</span>
            <span class="w-[88px] text-center shrink-0">AKSI</span>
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
              v-for="dash in paginatedDashboards"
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
              <span class="w-[140px] font-normal text-[12px] leading-[18px] text-[#2952cc] shrink-0 truncate pr-2" :title="dash.sumberData">
                {{ dash.sumberData }}
              </span>

              <!-- PUBLIKASI (Badges with dot) -->
              <div class="w-[110px] shrink-0">
                <!-- Public Badge -->
                <div
                  v-if="dash.publikasi === 'Public'"
                  class="bg-[#dcfce7] inline-flex gap-[6px] h-[28px] items-center px-[10px] rounded-full"
                >
                  <span class="size-[6px] rounded-full bg-[#15803d]"></span>
                  <span class="font-normal text-[12px] leading-[18px] text-[#15803d]">Public</span>
                </div>
                <!-- Private Badge -->
                <div
                  v-else-if="dash.publikasi === 'Private'"
                  class="bg-[#eaf0ff] inline-flex gap-[6px] h-[28px] items-center px-[10px] rounded-full"
                >
                  <span class="size-[6px] rounded-full bg-[#2952cc]"></span>
                  <span class="font-normal text-[12px] leading-[18px] text-[#2952cc]">Private</span>
                </div>
                <!-- Draft Badge -->
                <div
                  v-else
                  class="bg-[#fef3c7] inline-flex gap-[6px] h-[28px] items-center px-[10px] rounded-full"
                >
                  <span class="size-[6px] rounded-full bg-[#a16207]"></span>
                  <span class="font-normal text-[12px] leading-[18px] text-[#a16207]">Draft</span>
                </div>
              </div>

              <!-- CREATED AT -->
              <span class="w-[110px] font-normal text-[12px] leading-[18px] text-[#64748b] shrink-0">
                {{ dash.createdAt }}
              </span>

              <!-- UPDATED AT -->
              <span class="w-[110px] font-normal text-[12px] leading-[18px] text-[#64748b] shrink-0">
                {{ dash.updatedAt }}
              </span>

              <!-- AKSI (34px buttons with Pencil and Trash2) -->
              <div class="w-[88px] flex items-center justify-center gap-[8px] shrink-0">
                <button
                  v-if="hasPermission('dashboard', 'ubah')"
                  type="button"
                  @click="handleGoToEdit(dash.id)"
                  class="border border-[#e2e8f0] flex items-center justify-center rounded-[8px] size-[34px] hover:bg-slate-50 text-slate-600 transition cursor-pointer"
                  title="Edit"
                >
                  <Pencil class="size-[16px]" />
                </button>
                <button
                  v-if="hasPermission('dashboard', 'hapus')"
                  type="button"
                  @click="handleDeleteDashboard(dash.id, dash.title)"
                  class="border border-[#e2e8f0] flex items-center justify-center rounded-[8px] size-[34px] text-[#d33027] hover:bg-[#ffece9] hover:border-[#f5c2bc] transition cursor-pointer"
                  title="Delete"
                >
                  <Trash2 class="size-[16px]" />
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Table Footer (Pagination - Figma 1:6702) -->
      <div class="border-t border-[#e2e8f0] flex items-center justify-between p-[16px] w-full text-[12px] leading-[18px] text-[#64748b]">
        <span>Menampilkan {{ filteredDashboards.length ? `${(currentPage - 1) * perPage + 1}–${Math.min(currentPage * perPage, filteredDashboards.length)}` : '0' }} dari {{ filteredDashboards.length }} dashboard</span>
        <div class="flex gap-[4px] items-center">
          <button
            type="button"
            @click="currentPage > 1 && currentPage--"
            :disabled="currentPage <= 1"
            class="border border-[#e2e8f0] flex items-center justify-center rounded-[8px] size-[32px] bg-white text-[#64748b] hover:bg-slate-50 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
          >
            <ChevronLeft class="size-[16px]" />
          </button>
          <button
            v-for="page in totalPages"
            :key="page"
            type="button"
            @click="currentPage = page"
            :class="[
              'flex items-center justify-center rounded-[8px] size-[32px] font-normal text-[12px] cursor-pointer transition border',
              page === currentPage
                ? 'bg-[#2952cc] border-[#2952cc] text-white'
                : 'bg-white border-[#e2e8f0] text-[#475569] hover:bg-slate-50',
            ]"
          >
            {{ page }}
          </button>
          <button
            type="button"
            @click="currentPage < totalPages && currentPage++"
            :disabled="currentPage >= totalPages"
            class="border border-[#e2e8f0] flex items-center justify-center rounded-[8px] size-[32px] bg-white text-[#475569] hover:bg-slate-50 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
          >
            <ChevronRight class="size-[16px]" />
          </button>
        </div>
      </div>
    </div>

    <!-- Draft Note Banner (Figma 353:52438) -->
    <div class="bg-[#fbf3dc] flex gap-[10px] items-center p-[12px] rounded-[8px] w-full text-[12px] leading-[18px] text-[#7a5600]">
      <Info class="size-[18px] shrink-0 text-[#7a5600]" />
      <span class="flex-1">
        Dashboard berstatus Draft tidak akan muncul pada katalog public/private hingga diterbitkan.
      </span>
    </div>

    <!-- Modal Konfirmasi Hapus (Figma Node 159:50134) -->
    <ConfirmDeleteModal
      :is-open="isDeleteModalOpen"
      :is-loading="isDeleting"
      title="Hapus Dashboard?"
      message="Apakah Anda yakin ingin menghapus dashboard ini?"
      @confirm="confirmDeleteDashboard"
      @cancel="isDeleteModalOpen = false"
    />
  </div>
</template>
