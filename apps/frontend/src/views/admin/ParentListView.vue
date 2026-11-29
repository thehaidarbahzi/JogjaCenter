<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuth } from '@/composables/useAuth'
import { menuService, type MenuItem } from '@/services/menuService'
import ConfirmDeleteModal from '@/components/common/ConfirmDeleteModal.vue'
import BaseSelect from '@/components/common/BaseSelect.vue'
import {
  FolderTree,
  Globe2,
  CalendarClock,
  Pencil,
  Trash2,
  ChevronLeft,
  ChevronRight,
  Info,
} from 'lucide-vue-next'

const router = useRouter()
const { canCreateParent, canEditParent, canDeleteParent } = useAuth()

export interface CategoryItem {
  id: number
  idLabel: string
  name: string
  description: string
  publication: 'Public' | 'Private' | 'Draft'
  dashboardCount: number
  createdAt: string
  updatedAt: string
}

const categories = ref<CategoryItem[]>([])
const isLoading = ref(false)

// Delete confirmation modal & feedback state
const isDeleteModalOpen = ref(false)
const categoryToDelete = ref<{ id: number; name: string; dashboardCount: number } | null>(null)
const isDeleting = ref(false)
const actionFeedback = ref('')
const actionStatus = ref<'success' | 'error'>('error')

function formatDate(isoStr?: string) {
  if (!isoStr) return '—'
  try {
    const d = new Date(isoStr)
    return d.toLocaleDateString('id-ID', {
      day: 'numeric',
      month: 'short',
      year: 'numeric',
    })
  } catch {
    return isoStr
  }
}

function mapApiToCategory(item: MenuItem): CategoryItem {
  return {
    id: item.id,
    idLabel: String(item.id),
    name: item.name,
    description: item.description,
    publication: item.visibility === 'public' ? 'Public' : item.visibility === 'private' ? 'Private' : 'Draft',
    dashboardCount: Array.isArray(item.contents) ? item.contents.length : 0,
    createdAt: formatDate(item.created_at),
    updatedAt: formatDate(item.updated_at),
  }
}

async function fetchCategories() {
  isLoading.value = true
  try {
    const items = await menuService.getAll()
    if (Array.isArray(items)) {
      categories.value = items.map(mapApiToCategory)
    }
  } catch (err: any) {
    console.warn('Gagal mengambil data kategori dari backend:', err)
    actionStatus.value = 'error'
    actionFeedback.value = err?.response?.data?.message || 'Gagal memuat data kategori dari server.'
  } finally {
    isLoading.value = false
  }
}

onMounted(() => {
  fetchCategories()
})

const searchQuery = ref('')
const selectedStatus = ref('Semua status')
const currentPage = ref(1)
const perPage = 10

const totalKategori = computed(() => categories.value.length)
const totalPublic = computed(() => categories.value.filter((c) => c.publication === 'Public').length)
const totalPrivate = computed(() => categories.value.filter((c) => c.publication === 'Private').length)
const totalTerbit = computed(() => categories.value.filter((c) => c.publication !== 'Draft').length)
const totalDraft = computed(() => categories.value.filter((c) => c.publication === 'Draft').length)

const filteredCategories = computed(() => {
  return categories.value.filter((item) => {
    const q = searchQuery.value.trim().toLowerCase()
    const matchesSearch =
      !q ||
      item.name.toLowerCase().includes(q) ||
      item.description.toLowerCase().includes(q)

    const matchesStatus =
      selectedStatus.value === 'Semua status' ||
      item.publication === selectedStatus.value

    return matchesSearch && matchesStatus
  })
})

const totalPages = computed(() => Math.max(1, Math.ceil(filteredCategories.value.length / perPage)))
const paginatedCategories = computed(() => {
  const start = (currentPage.value - 1) * perPage
  return filteredCategories.value.slice(start, start + perPage)
})

watch([searchQuery, selectedStatus], () => {
  currentPage.value = 1
})

watch(totalPages, (pages) => {
  if (currentPage.value > pages) {
    currentPage.value = pages
  }
})

function handleGoToCreate() {
  router.push('/admin/parents/create')
}

function handleGoToEdit(id: number) {
  router.push(`/admin/parents/${id}/edit`)
}

function handleDeleteCategory(id: number, name: string, dashboardCount = 0) {
  categoryToDelete.value = { id, name, dashboardCount }
  isDeleteModalOpen.value = true
}

async function confirmDeleteCategory() {
  if (!categoryToDelete.value) return
  isDeleting.value = true
  actionFeedback.value = ''
  const { id, dashboardCount } = categoryToDelete.value
  const shouldForce = dashboardCount > 0
  let keepModalOpen = false
  try {
    await menuService.delete(id, shouldForce)
    categories.value = categories.value.filter((p) => p.id !== id)
    actionStatus.value = 'success'
    actionFeedback.value = shouldForce
      ? `Kategori beserta ${dashboardCount} dashboard terkait berhasil dihapus.`
      : 'Kategori berhasil dihapus.'
    setTimeout(() => { actionFeedback.value = '' }, 3500)
  } catch (err: any) {
    const resData = err?.response?.data
    if (resData?.requires_confirmation && typeof resData.dashboard_count === 'number') {
      categoryToDelete.value = {
        ...categoryToDelete.value,
        dashboardCount: resData.dashboard_count,
      }
      keepModalOpen = true
      return
    }
    console.warn('Backend delete failed:', err)
    actionStatus.value = 'error'
    actionFeedback.value =
      resData?.message || 'Gagal menghapus kategori.'
    setTimeout(() => { actionFeedback.value = '' }, 4500)
  } finally {
    isDeleting.value = false
    if (!keepModalOpen) {
      isDeleteModalOpen.value = false
      categoryToDelete.value = null
    }
  }
}
</script>

<template>
  <div class="flex flex-col gap-[24px] w-full max-w-[1200px] font-sans">
    <!-- Page Header (Figma 1:7462) -->
    <div class="flex flex-col gap-[4px] items-start min-h-[72px] w-full">
      <p class="font-normal text-[12px] leading-[18px] text-[#2952cc] w-full">
        Administrasi / Kategori
      </p>
      <h1 class="font-bold text-[28px] leading-[36px] text-[#0f172a] w-full">
        Kelola Kategori
      </h1>
      <p class="font-normal text-[14px] leading-[22px] text-[#64748b] w-full">
        Kelola nama, deskripsi, dan status kategori untuk pengelompokan dashboard pemerintah kota.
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

    <!-- Parent Summary (3 Cards - Figma 1:7466) -->
    <div class="flex flex-col sm:flex-row gap-[16px] items-start w-full">
      <!-- Card 1: Total Kategori (Gold border) -->
      <div class="bg-white border border-[#c9971c] rounded-[12px] drop-shadow-[0px_4px_8px_rgba(15,23,42,0.04)] flex flex-1 gap-[12px] h-[88px] items-center p-[16px] w-full">
        <div class="bg-[#fbf3dc] flex items-center justify-center rounded-[8px] shrink-0 size-[40px]">
          <FolderTree class="size-[20px] text-[#c9971c]" />
        </div>
        <div class="flex flex-1 flex-col gap-[2px] items-start">
          <p class="font-normal text-[12px] leading-[18px] text-[#64748b]">Total kategori</p>
          <p class="font-bold text-[22px] leading-[28px] text-[#0f172a]">{{ totalKategori }}</p>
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
          <p class="font-normal text-[12px] leading-[18px] text-[#64748b]">
            {{ totalPublic }} public · {{ totalPrivate }} private
          </p>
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
          <p class="font-normal text-[12px] leading-[18px] text-[#64748b]">Belum diterbitkan</p>
        </div>
      </div>
    </div>

    <!-- Search and Filters Toolbar (Figma 1:7490) -->
    <div class="flex flex-col sm:flex-row gap-[12px] items-end w-full">
      <!-- Search Input -->
      <div class="flex flex-1 flex-col gap-[4px] items-start w-full">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">Pencarian</label>
        <div class="bg-white border border-[#e2e8f0] flex h-[48px] items-center px-[16px] rounded-[8px] w-full">
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Cari nama kategori"
            class="w-full bg-transparent text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#64748b] focus:outline-none"
          />
        </div>
      </div>

      <!-- Status Filter -->
      <div class="flex flex-col gap-[4px] items-start w-full sm:w-[176px]">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">Status</label>
        <BaseSelect
          v-model="selectedStatus"
          aria-label="Filter Status"
          :options="['Semua status', 'Public', 'Private', 'Draft']"
        />
      </div>

      <!-- Add Action Button (Superadmin only as per Figma) -->
      <button
        v-if="canCreateParent"
        type="button"
        @click="handleGoToCreate"
        class="bg-[#2952cc] hover:bg-blue-700 active:bg-blue-800 flex h-[48px] items-center justify-center rounded-[8px] w-full sm:w-[160px] font-medium text-[14px] leading-[20px] text-white transition cursor-pointer shrink-0"
      >
        Tambah Kategori
      </button>
    </div>

    <!-- Parent Table Card (Figma 1:7496) -->
    <div class="bg-white border border-[#e2e8f0] flex flex-col items-start overflow-hidden rounded-[12px] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] w-full">
      <div class="w-full overflow-x-auto">
        <div class="min-w-[1040px]">
          <!-- Table Heading (h-[44px], bg-[#f1f5f9]) -->
          <div class="bg-[#f1f5f9] flex font-normal h-[44px] items-center leading-[18px] px-[16px] text-[12px] text-[#475569] uppercase w-full select-none">
            <span class="w-[48px] shrink-0">ID</span>
            <span class="w-[158px] shrink-0">NAMA</span>
            <span class="w-[330px] shrink-0">DESKRIPSI</span>
            <span class="w-[120px] shrink-0">PUBLIKASI</span>
            <span class="w-[130px] shrink-0">CREATED AT</span>
            <span class="w-[130px] shrink-0">UPDATED AT</span>
            <span class="w-[88px] text-center shrink-0">AKSI</span>
          </div>

          <!-- Table Body -->
          <div class="w-full divide-y divide-[#e2e8f0]">
            <div v-if="isLoading" class="h-[72px] flex items-center justify-center text-slate-500 text-xs w-full">
              Memuat data kategori...
            </div>
            <div v-else-if="filteredCategories.length === 0" class="h-[72px] flex items-center justify-center text-slate-500 text-xs w-full">
              Tidak ada kategori yang ditemukan.
            </div>
            <div
              v-else
              v-for="cat in paginatedCategories"
              :key="cat.id"
              class="flex h-[72px] items-center px-[16px] w-full hover:bg-slate-50/70 transition"
            >
              <!-- ID -->
              <span class="w-[48px] font-normal text-[12px] leading-[18px] text-[#64748b] shrink-0">
                {{ cat.idLabel }}
              </span>

              <!-- NAMA -->
              <span class="w-[158px] font-medium text-[14px] leading-[20px] text-[#0f172a] shrink-0 truncate pr-2">
                {{ cat.name }}
              </span>

              <!-- DESKRIPSI -->
              <div class="w-[330px] pr-[24px] shrink-0 overflow-hidden">
                <p class="font-normal text-[12px] leading-[18px] text-[#475569] line-clamp-2">
                  {{ cat.description }}
                </p>
              </div>

              <!-- PUBLIKASI (Badges with dot) -->
              <div class="w-[120px] shrink-0">
                <!-- Public Badge -->
                <div
                  v-if="cat.publication === 'Public'"
                  class="bg-[#dcfce7] inline-flex gap-[6px] h-[28px] items-center px-[10px] rounded-full"
                >
                  <span class="size-[6px] rounded-full bg-[#15803d]"></span>
                  <span class="font-normal text-[12px] leading-[18px] text-[#15803d]">Public</span>
                </div>
                <!-- Private Badge -->
                <div
                  v-else-if="cat.publication === 'Private'"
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
              <span class="w-[130px] font-normal text-[12px] leading-[18px] text-[#64748b] shrink-0">
                {{ cat.createdAt }}
              </span>

              <!-- UPDATED AT -->
              <span class="w-[130px] font-normal text-[12px] leading-[18px] text-[#64748b] shrink-0">
                {{ cat.updatedAt }}
              </span>

              <!-- AKSI (34px buttons with Pencil and Trash2) -->
              <div class="w-[88px] flex items-center justify-center gap-[8px] shrink-0">
                <button
                  v-if="canEditParent"
                  type="button"
                  @click="handleGoToEdit(cat.id)"
                  class="border border-[#e2e8f0] flex items-center justify-center rounded-[8px] size-[34px] hover:bg-slate-50 text-slate-600 transition cursor-pointer"
                  title="Edit"
                >
                  <Pencil class="size-[16px]" />
                </button>
                <button
                  v-if="canDeleteParent"
                  type="button"
                  @click="handleDeleteCategory(cat.id, cat.name, cat.dashboardCount)"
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

      <!-- Table Footer (Pagination - Figma 1:7595) -->
      <div class="border-t border-[#e2e8f0] flex items-center justify-between p-[16px] w-full text-[12px] leading-[18px] text-[#64748b]">
        <span>Menampilkan {{ filteredCategories.length ? `${(currentPage - 1) * perPage + 1}–${Math.min(currentPage * perPage, filteredCategories.length)}` : '0' }} dari {{ filteredCategories.length }} kategori</span>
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

    <!-- Catalog Note (Figma 1:7606) -->
    <div class="bg-[#fbf3dc] flex gap-[10px] items-center p-[12px] rounded-[8px] w-full text-[12px] leading-[18px] text-[#7a5600]">
      <Info class="size-[18px] shrink-0 text-[#7a5600]" />
      <span class="flex-1">
        Kategori berstatus draft belum diterbitkan. ID, Created at, dan Updated at dikelola otomatis oleh sistem.
      </span>
    </div>

    <!-- Modal Konfirmasi Hapus (Figma Node 159:50134) -->
    <ConfirmDeleteModal
      :is-open="isDeleteModalOpen"
      :is-loading="isDeleting"
      :title="categoryToDelete?.dashboardCount ? 'Hapus Kategori & Dashboard?' : 'Hapus Kategori?'"
      :message="
        categoryToDelete?.dashboardCount
          ? `Peringatan: Kategori &quot;${categoryToDelete.name}&quot; masih memiliki ${categoryToDelete.dashboardCount} dashboard di dalamnya. Jika Anda tetap melanjutkan, seluruh dashboard tersebut juga akan ikut terhapus.`
          : `Apakah Anda yakin ingin menghapus kategori &quot;${categoryToDelete?.name || ''}&quot;?`
      "
      @confirm="confirmDeleteCategory"
      @cancel="isDeleteModalOpen = false"
    />
  </div>
</template>
