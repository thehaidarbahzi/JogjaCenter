<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { dashboardContentService } from '@/services/dashboardContentService'
import { menuService } from '@/services/menuService'
import { useAuth } from '@/composables/useAuth'
import {
  ChevronDown,
  Check,
  Lock,
  Clock3,
  Search,
} from 'lucide-vue-next'

const route = useRoute()
const router = useRouter()
const { isAuthenticated, isAdmin, isSuperadmin } = useAuth()

const topicId = computed(() => (route.params.topic as string) || 'pariwisata')
const matchingMenuName = ref('')
const isBackendCategory = ref(false)
const isLoading = ref(true)
const fetchError = ref('')

const topicTitle = computed(() => {
  if (matchingMenuName.value) return matchingMenuName.value
  const t = topicId.value.replace(/-/g, ' ')
  return t.charAt(0).toUpperCase() + t.slice(1)
})

const searchInput = ref('')
const activeSearch = ref('')
const selectedStatus = ref<'all' | 'public' | 'private'>('all')
const isStatusDropdownOpen = ref(false)
const statusDropdownRef = ref<HTMLElement | null>(null)

const statusOptions: Record<'all' | 'public' | 'private', string> = {
  all: 'Status: Semua',
  public: 'Status: Publik',
  private: 'Status: Privat',
}

const currentPage = ref(1)
const itemsPerPage = 9

function handleSelectStatus(status: 'all' | 'public' | 'private') {
  selectedStatus.value = status
  isStatusDropdownOpen.value = false
  currentPage.value = 1
}

function handleSearch() {
  activeSearch.value = searchInput.value
  currentPage.value = 1
}

function handleReset() {
  searchInput.value = ''
  activeSearch.value = ''
  selectedStatus.value = 'all'
  currentPage.value = 1
}

function handleClickOutside(event: MouseEvent) {
  if (statusDropdownRef.value && !statusDropdownRef.value.contains(event.target as Node)) {
    isStatusDropdownOpen.value = false
  }
}

// If user logs out or is not authenticated, prevent staying on 'private' filter
watch(isAuthenticated, (authenticated) => {
  if (!authenticated && selectedStatus.value === 'private') {
    selectedStatus.value = 'all'
  }
})

watch(topicId, () => {
  searchInput.value = ''
  activeSearch.value = ''
  selectedStatus.value = 'all'
  currentPage.value = 1
  loadBackendTopicDashboards()
})

export interface DashboardItem {
  id: string
  topic: string
  title: string
  description: string
  isPublic: boolean
  updated: string
}

const allDashboards = ref<DashboardItem[]>([])

async function loadBackendTopicDashboards() {
  isLoading.value = true
  fetchError.value = ''
  try {
    const [menus, contents] = await Promise.all([
      menuService.getAll(),
      dashboardContentService.getAll(),
    ])

    const t = topicId.value.toLowerCase()
    const matchingMenu = menus.find((m) => {
      const slug = m.name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '')
      return String(m.id) === t || m.name.toLowerCase() === t || slug === t
    })

    if (matchingMenu) {
      isBackendCategory.value = true
      matchingMenuName.value = matchingMenu.name
      const matchingContents = contents.filter((c) => c.menu_id === matchingMenu.id)
      const mapped = matchingContents.map((c) => ({
        id: String(c.id),
        topic: t,
        title: c.name,
        description: c.description || 'Dashboard indikator',
        isPublic: c.visibility === 'public',
        updated: c.updated_at
          ? new Date(c.updated_at).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
          : 'Baru saja',
      }))
      allDashboards.value = mapped
    } else {
      isBackendCategory.value = false
      allDashboards.value = []
    }
  } catch (e: any) {
    console.warn('Gagal memuat dashboard spesifik dari server:', e)
    allDashboards.value = []
    fetchError.value = e?.response?.data?.message || 'Gagal memuat daftar dashboard dari server.'
  } finally {
    isLoading.value = false
  }
}

onMounted(() => {
  window.addEventListener('click', handleClickOutside)
  loadBackendTopicDashboards()
})

onUnmounted(() => {
  window.removeEventListener('click', handleClickOutside)
})

const dashboardsInTopic = computed(() => {
  const items = allDashboards.value
  if (!isAuthenticated.value) {
    return items.filter((d) => d.isPublic)
  }
  return items
})

const filteredDashboards = computed(() => {
  return dashboardsInTopic.value.filter((item) => {
    const q = activeSearch.value.trim().toLowerCase()
    const matchesSearch =
      !q ||
      item.title.toLowerCase().includes(q) ||
      item.description.toLowerCase().includes(q)

    let matchesStatus = true
    if (isAuthenticated.value) {
      if (selectedStatus.value === 'public') {
        matchesStatus = item.isPublic
      } else if (selectedStatus.value === 'private') {
        matchesStatus = !item.isPublic
      }
    }

    return matchesSearch && matchesStatus
  })
})

const totalPages = computed(() => {
  return Math.max(1, Math.ceil(filteredDashboards.value.length / itemsPerPage))
})

const paginatedDashboards = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage
  return filteredDashboards.value.slice(start, start + itemsPerPage)
})

const paginationText = computed(() => {
  if (isLoading.value) return 'Memuat dashboard...'
  const total = filteredDashboards.value.length
  if (total === 0) return 'Tidak ada dashboard ditemukan'
  const start = (currentPage.value - 1) * itemsPerPage + 1
  const end = Math.min(currentPage.value * itemsPerPage, total)
  return `Menampilkan ${start}–${end} dari ${total} dashboard`
})

function prevPage() {
  if (currentPage.value > 1) {
    currentPage.value--
  }
}

function nextPage() {
  if (currentPage.value < totalPages.value) {
    currentPage.value++
  }
}

function goToPage(page: number) {
  currentPage.value = page
}

function handleOpenDashboard(item: { id: string; title: string; isPublic?: boolean }) {
  const target = `/dashboard/${topicId.value}/${item.id}`
  if (!item.isPublic && !isAuthenticated.value) {
    router.push({
      path: '/login',
      query: { redirect: target },
    })
    return
  }
  router.push(target)
}
</script>

<template>
  <div class="flex flex-col gap-[12px] w-full max-w-[1200px] mx-auto pb-16">
    <!-- Breadcrumb (Figma 353:51733) -->
    <nav class="text-[14px] leading-[20px] font-medium flex items-center gap-[8px]">
      <router-link to="/dashboard" class="text-[#64748b] hover:underline">Dashboard</router-link>
      <span class="text-[#64748b]">/</span>
      <span class="text-[#0775c5] capitalize">{{ topicTitle }}</span>
    </nav>

    <!-- Page Heading (Figma 353:51739) -->
    <div class="flex items-end justify-between w-full">
      <div class="flex flex-col gap-[8px] items-start w-full">
        <h1 class="font-semibold text-[28px] leading-[36px] text-[#0f172a] w-full">
          {{ topicTitle }}
        </h1>
        <p class="font-normal text-[14px] leading-[22px] text-[#64748b] w-full">
          Pantau data dan informasi berdasarkan kategori
        </p>
      </div>
    </div>

    <!-- Search Controls (Figma 46:22287 / 46:23891) -->
    <div class="flex gap-[12px] h-[72px] items-end w-full">
      <!-- Pencarian Input (flex-1) -->
      <div class="flex flex-1 flex-col gap-[4px] items-start min-w-0">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
          Pencarian
        </label>
        <div class="bg-white border border-[#e2e8f0] flex h-[48px] items-center px-[16px] rounded-[8px] w-full">
          <input
            v-model="searchInput"
            @keyup.enter="handleSearch"
            type="text"
            placeholder="Cari kategori atau dashboard"
            class="w-full bg-transparent font-normal text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#64748b] focus:outline-none"
          />
        </div>
      </div>

      <!-- Tombol Cari (w-[112px] h-[48px] bg-[#2952cc]) -->
      <button
        type="button"
        @click="handleSearch"
        class="bg-[#2952cc] hover:bg-blue-700 active:bg-blue-800 flex h-[48px] items-center justify-center rounded-[8px] shrink-0 w-[112px] font-medium text-[14px] leading-[20px] text-white transition cursor-pointer"
      >
        Cari
      </button>
    </div>

    <!-- Filter Status Row: Below Search Bar (Figma Frame 2 46:23894 / 46:23895) -->
    <div
      v-if="isAuthenticated"
      ref="statusDropdownRef"
      class="relative flex items-center h-[48px] w-full"
    >
      <button
        type="button"
        @click.stop="isStatusDropdownOpen = !isStatusDropdownOpen"
        class="bg-white border border-[#e2e8f0] flex h-[44px] items-center justify-between px-[12px] rounded-[8px] w-[180px] font-medium text-[14px] leading-[20px] text-[#0f172a] hover:bg-slate-50 transition cursor-pointer select-none shadow-xs"
      >
        <span>{{ statusOptions[selectedStatus] }}</span>
        <ChevronDown
          class="size-[16px] text-[#64748b] transition-transform duration-200"
          :class="{ 'rotate-180': isStatusDropdownOpen }"
        />
      </button>

      <!-- Dropdown Menu Popover -->
      <div
        v-if="isStatusDropdownOpen"
        class="absolute top-[48px] left-0 w-[180px] bg-white border border-[#e2e8f0] rounded-[8px] shadow-lg py-[4px] z-30 text-[14px] animate-in fade-in zoom-in-95 duration-100"
      >
        <button
          type="button"
          @click="handleSelectStatus('all')"
          class="w-full text-left px-[14px] py-[8px] flex items-center justify-between hover:bg-slate-50 text-[#0f172a] transition cursor-pointer"
        >
          <span>Status: Semua</span>
          <Check v-if="selectedStatus === 'all'" class="size-[16px] text-[#2952cc]" />
        </button>
        <button
          type="button"
          @click="handleSelectStatus('public')"
          class="w-full text-left px-[14px] py-[8px] flex items-center justify-between hover:bg-slate-50 text-[#0f172a] transition cursor-pointer"
        >
          <span>Status: Publik</span>
          <Check v-if="selectedStatus === 'public'" class="size-[16px] text-[#2952cc]" />
        </button>
        <button
          type="button"
          @click="handleSelectStatus('private')"
          class="w-full text-left px-[14px] py-[8px] flex items-center justify-between hover:bg-slate-50 text-[#0f172a] transition cursor-pointer"
        >
          <span>Status: Privat</span>
          <Check v-if="selectedStatus === 'private'" class="size-[16px] text-[#2952cc]" />
        </button>
      </div>
    </div>

    <!-- API Error State -->
    <div
      v-if="fetchError"
      class="bg-rose-50 border border-rose-200 rounded-[12px] p-4 text-[13px] text-rose-800 flex items-center justify-between"
    >
      <span>{{ fetchError }}</span>
      <button
        type="button"
        @click="loadBackendTopicDashboards"
        class="text-[#2952cc] hover:underline font-medium cursor-pointer"
      >
        Muat ulang
      </button>
    </div>

    <!-- Skeleton Loading State (Figma: 4 columns, gap 24px) -->
    <div
      v-if="isLoading"
      class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-[24px] w-full"
    >
      <div
        v-for="i in 4"
        :key="i"
        class="bg-white border border-[#e2e8f0] rounded-[12px] h-[142px] p-[16px] shadow-[0px_4px_12px_0px_rgba(0,0,0,0.05)] flex flex-col justify-between animate-pulse"
      >
        <div class="flex items-start justify-between gap-[8px]">
          <div class="flex flex-col gap-[8px] flex-1">
            <div class="h-[18px] bg-slate-200 rounded w-2/3"></div>
            <div class="h-[12px] bg-slate-100 rounded w-4/5"></div>
          </div>
          <div class="h-[24px] w-[54px] bg-slate-100 rounded-full"></div>
        </div>
        <div class="flex items-center justify-between pt-4">
          <div class="h-[14px] bg-slate-100 rounded w-1/3"></div>
        </div>
      </div>
    </div>

    <!-- Dashboards Grid (Figma 353:51748: 4 columns) -->
    <div
      v-else-if="paginatedDashboards.length > 0"
      class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-[24px] w-full"
    >
      <div
        v-for="item in paginatedDashboards"
        :key="item.id"
        @click="handleOpenDashboard(item)"
        class="bg-white border border-[#e2e8f0] rounded-[12px] h-[142px] p-[16px] shadow-[0px_4px_12px_0px_rgba(0,0,0,0.05)] hover:border-[#2952cc] transition flex flex-col justify-between cursor-pointer group"
      >
        <!-- Card Heading -->
        <div class="flex items-start justify-between gap-[8px]">
          <div class="flex flex-col gap-[4px] overflow-hidden">
            <h2 class="text-[16px] font-semibold text-[#0f172a] leading-[24px] truncate group-hover:text-[#2952cc] transition">
              {{ item.title }}
            </h2>
            <p class="text-[12px] font-normal text-[#64748b] leading-[18px] truncate">
              {{ item.description }}
            </p>
          </div>

          <!-- Status badge -->
          <div class="shrink-0">
            <span
              v-if="item.isPublic"
              class="inline-flex items-center px-[8px] py-[4px] rounded-full text-[12px] font-normal leading-[18px] bg-[#d6e9fd] text-[#0775c5]"
            >
              Publik
            </span>
            <span
              v-else
              class="inline-flex items-center gap-[4px] px-[8px] py-[4px] rounded-full text-[12px] font-normal leading-[18px] bg-[#f1f5f9] text-[#475569]"
            >
              <Lock class="size-[12px]" />
              <span>Privat</span>
            </span>
          </div>
        </div>

        <!-- Card Footer (Figma 353:51757) -->
        <div class="flex items-center">
          <div class="flex items-center gap-[4px] text-[12px] text-[#64748b] leading-[18px]">
            <Clock3 class="size-[14px]" />
            <span>Diperbarui {{ item.updated }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Empty State (Figma 353:51674) -->
    <div
      v-else
      class="bg-white border border-[#e2e8f0] rounded-[12px] min-h-[750px] flex flex-col items-center justify-center gap-[16px] p-8 text-center w-full"
    >
      <div class="size-[72px] rounded-full bg-[#d6e9fd] flex items-center justify-center shrink-0">
        <Search class="size-[32px] text-[#0775c5]" />
      </div>
      <div class="flex flex-col items-center gap-[8px]">
        <h3 class="text-[16px] font-semibold leading-[24px] text-[#0f172a]">
          Hasil tidak ditemukan
        </h3>
        <p class="text-[14px] font-normal leading-[22px] text-[#64748b]">
          Coba kata kunci lain
        </p>
      </div>
    </div>

    <!-- Pagination (Figma 46:22303 / 46:23870) -->
    <div
      v-if="!isLoading && filteredDashboards.length > 0"
      class="flex h-[36px] items-center justify-between w-full mt-[12px]"
    >
      <p class="font-normal text-[14px] leading-[22px] text-[#64748b] whitespace-nowrap">
        {{ paginationText }}
      </p>
      <div class="flex gap-[8px] items-center shrink-0">
        <!-- Previous Button -->
        <button
          type="button"
          @click="prevPage"
          :disabled="currentPage === 1"
          :class="[
            currentPage === 1
              ? 'text-[#b2b6b9] cursor-not-allowed'
              : 'text-[#475569] hover:text-[#0f172a] cursor-pointer',
            'font-medium text-[14px] leading-[20px] transition px-2 py-1'
          ]"
        >
          Sebelumnya
        </button>

        <!-- Page Numbers -->
        <div class="flex items-center gap-[4px]">
          <button
            v-for="page in totalPages"
            :key="page"
            type="button"
            @click="goToPage(page)"
            :class="[
              currentPage === page
                ? 'bg-[#0775c5] text-white'
                : 'bg-white border border-[#e2e8f0] text-[#475569] hover:bg-slate-50',
              'flex items-center justify-center rounded-[8px] shrink-0 size-[36px] font-medium text-[14px] leading-[20px] transition cursor-pointer'
            ]"
          >
            {{ page }}
          </button>
        </div>

        <!-- Next Button -->
        <button
          type="button"
          @click="nextPage"
          :disabled="currentPage >= totalPages"
          :class="[
            currentPage >= totalPages
              ? 'opacity-50 text-[#b2b6b9] cursor-not-allowed bg-white border border-[#e2e8f0]'
              : 'bg-white border border-[#e2e8f0] text-[#475569] hover:bg-slate-50 cursor-pointer',
            'flex h-[36px] items-center px-[12px] rounded-[8px] font-medium text-[14px] leading-[20px] transition'
          ]"
        >
          Berikutnya
        </button>
      </div>
    </div>
  </div>
</template>
