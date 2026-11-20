<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { menuService } from '@/services/menuService'
import { dashboardContentService } from '@/services/dashboardContentService'
import { useAuth } from '@/composables/useAuth'
import TopicIconVector from '@/components/icons/TopicIconVector.vue'
import {
  FolderOpen,
  ChevronDown,
  Check,
} from 'lucide-vue-next'

const router = useRouter()
const { isAuthenticated, isAdmin, isSuperadmin } = useAuth()

export interface TopicItem {
  id: string
  title: string
  description: string
  icon: any
  total: number
  publicCount: number
  privateCount: number
}

// Start with empty state and loading flag to prevent flashing old mock categories
const dynamicTopicConfig = ref<Record<
  string,
  { description: string; icon: any; total: number; publicCount: number; privateCount: number; slug?: string }
>>({})
const isLoading = ref(true)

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

function handleClickOutside(event: MouseEvent) {
  if (statusDropdownRef.value && !statusDropdownRef.value.contains(event.target as Node)) {
    isStatusDropdownOpen.value = false
  }
}

async function loadBackendCategories() {
  isLoading.value = true
  try {
    const [menus, contents] = await Promise.all([
      menuService.getAll().catch(() => []),
      dashboardContentService.getAll().catch(() => []),
    ])

    if (menus && menus.length > 0) {
      const realTopics: Record<
        string,
        { description: string; icon: any; total: number; publicCount: number; privateCount: number; slug: string }
      > = {}

      menus.forEach((menu) => {
        const key = menu.name.trim()
        const lowerKey = key.toLowerCase()
        const slug = lowerKey.replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '')
        const menuContents = contents.filter((c) => c.menu_id === menu.id)
        const publicCnt = menuContents.filter((c) => c.visibility === 'public').length
        const privateCnt = menuContents.filter((c) => c.visibility === 'private').length
        const totalCnt = menuContents.length

        realTopics[key] = {
          description: menu.description || `Data dan informasi sektor ${key}`,
          icon: TopicIconVector,
          total: totalCnt,
          publicCount: publicCnt,
          privateCount: privateCnt,
          slug: slug || String(menu.id),
        }
      })

      dynamicTopicConfig.value = realTopics
    } else {
      dynamicTopicConfig.value = {}
    }
  } catch (err) {
    console.warn('Gagal memuat kategori dari backend:', err)
    dynamicTopicConfig.value = {}
  } finally {
    isLoading.value = false
  }
}

onMounted(() => {
  loadBackendCategories()
  window.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  window.removeEventListener('click', handleClickOutside)
})

const allTopicCards = computed(() => {
  return Object.entries(dynamicTopicConfig.value).map(([topicName, cfg]) => {
    const slug = cfg.slug || topicName.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '')
    return {
      id: slug,
      title: topicName,
      description: cfg.description,
      icon: cfg.icon,
      total: isAuthenticated.value ? cfg.total : cfg.publicCount,
      publicCount: cfg.publicCount,
      privateCount: cfg.privateCount,
    }
  })
})

const filteredCards = computed(() => {
  const q = activeSearch.value.trim().toLowerCase()

  return allTopicCards.value.filter((card) => {
    const matchesSearch =
      !q ||
      card.title.toLowerCase().includes(q) ||
      card.description.toLowerCase().includes(q)

    let matchesStatus = true
    if (isAdmin.value || isSuperadmin.value) {
      if (selectedStatus.value === 'public') {
        matchesStatus = card.publicCount > 0
      } else if (selectedStatus.value === 'private') {
        matchesStatus = card.privateCount > 0
      }
    }

    return matchesSearch && matchesStatus
  })
})

const totalPages = computed(() => {
  return Math.max(1, Math.ceil(filteredCards.value.length / itemsPerPage))
})

const paginatedCards = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage
  return filteredCards.value.slice(start, start + itemsPerPage)
})

const paginationText = computed(() => {
  if (isLoading.value) return 'Memuat kategori...'
  const total = filteredCards.value.length
  if (total === 0) return 'Tidak ada kategori ditemukan'
  const start = (currentPage.value - 1) * itemsPerPage + 1
  const end = Math.min(currentPage.value * itemsPerPage, total)
  return `Menampilkan ${start}–${end} dari ${total} kategori`
})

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

function handleViewDetail(id: string) {
  router.push(`/dashboard/${id}`)
}
</script>

<template>
  <div class="space-y-[32px] w-full max-w-[1200px] mx-auto pb-16">
    <!-- Page Header (Figma 46:22278) -->
    <div class="flex items-end justify-between w-full">
      <div class="flex flex-col gap-[8px] items-start w-full">
        <h1 class="font-semibold text-[28px] leading-[36px] text-[#0f172a] w-full">
          Dashboard
        </h1>
        <p class="font-normal text-[14px] leading-[22px] text-[#64748b] w-full">
          Pilih topik untuk melihat dashboard tematik Daerah Istimewa Yogyakarta.
        </p>
      </div>
    </div>

    <!-- Search Toolbar (Figma 46:22288 / 46:23855) -->
    <div class="flex gap-[12px] items-end w-full">
      <!-- Search Input Container -->
      <div class="flex flex-1 flex-col gap-[4px] items-start w-full">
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
      v-if="isAdmin || isSuperadmin"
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

    <!-- Skeleton Loading State (Figma: 3 columns, gap 24px) -->
    <div
      v-if="isLoading"
      class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-[24px] w-full"
    >
      <div
        v-for="i in 3"
        :key="i"
        class="bg-white border border-[#b2b6b9]/40 shadow-[0px_4px_6px_0px_rgba(0,0,0,0.05)] flex flex-col justify-between h-[140px] p-[20px] rounded-[12px] animate-pulse"
      >
        <div class="flex gap-[12px] items-center w-full min-w-0">
          <div class="bg-[#d6e9fd] rounded-full shrink-0 size-[40px]"></div>
          <div class="flex flex-col gap-[6px] items-start flex-1 min-w-0">
            <div class="h-[18px] bg-slate-200 rounded w-2/3"></div>
            <div class="h-[12px] bg-slate-100 rounded w-full"></div>
          </div>
        </div>
        <div class="flex items-center justify-between w-full">
          <div class="h-[14px] bg-slate-100 rounded w-1/3"></div>
          <div class="h-[14px] bg-slate-200 rounded w-[40px]"></div>
        </div>
      </div>
    </div>

    <!-- Topic Grid (Figma: 3 columns, gap 24px, exact TopicCard colors from node 159:45420 / 159:53215) -->
    <div
      v-else-if="paginatedCards.length > 0"
      class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-[24px] w-full"
    >
      <div
        v-for="card in paginatedCards"
        :key="card.id"
        @click="handleViewDetail(card.id)"
        class="bg-white border border-[#b2b6b9] shadow-[0px_4px_6px_0px_rgba(0,0,0,0.05)] flex flex-col justify-between h-[140px] p-[20px] rounded-[12px] hover:border-[#0775c5] transition cursor-pointer group"
      >
        <!-- Topic Header -->
        <div class="flex gap-[12px] items-center w-full min-w-0">
          <div class="bg-[#d6e9fd] flex items-center justify-center rounded-full shrink-0 size-[40px]">
            <component
              v-if="card.icon && typeof card.icon !== 'string'"
              :is="card.icon"
              class="size-[20px] text-[#0775c5]"
            />
            <img
              v-else-if="typeof card.icon === 'string'"
              :src="card.icon"
              :alt="card.title"
              class="size-[20px] object-contain"
            />
            <TopicIconVector v-else class="size-[20px] text-[#0775c5]" />
          </div>
          <div class="flex flex-col gap-[4px] items-start flex-1 min-w-0">
            <p class="font-semibold text-[16px] leading-[24px] text-[#090d11] truncate w-full">
              {{ card.title }}
            </p>
            <p class="font-normal text-[12px] leading-[18px] text-[#242d34] truncate w-full">
              {{ card.description }}
            </p>
          </div>
        </div>

        <!-- Topic Footer -->
        <div class="flex items-center justify-between w-full">
          <div class="flex gap-[8px] items-center shrink-0">
            <span class="font-normal text-[12px] leading-[18px] text-[#1e262c] whitespace-nowrap">
              {{ card.total }} dashboard
            </span>
            <div class="bg-[#d6e9fd] flex items-center px-[8px] py-[4px] rounded-full shrink-0">
              <span class="font-normal text-[12px] leading-[18px] text-[#0775c5] whitespace-nowrap">
                {{ card.publicCount }} Publik
              </span>
            </div>
            <div
              v-if="isAuthenticated && card.privateCount > 0"
              class="bg-[#d3d5d7] flex items-center px-[8px] py-[4px] rounded-full shrink-0"
            >
              <span class="font-normal text-[12px] leading-[18px] text-[#1e262c] whitespace-nowrap">
                {{ card.privateCount }} Privat
              </span>
            </div>
          </div>
          <p class="font-medium text-[14px] leading-[20px] text-[#0775c5] whitespace-nowrap group-hover:underline">
            Lihat
          </p>
        </div>
      </div>
    </div>

    <!-- Empty State -->
    <div v-else class="text-center py-16 bg-white rounded-[12px] border border-[#e2e8f0] p-8 shadow-xs">
      <div class="size-[48px] bg-slate-100 text-[#64748b] rounded-full flex items-center justify-center mx-auto mb-3">
        <FolderOpen class="size-[24px]" />
      </div>
      <h3 class="text-[14px] font-semibold text-[#0f172a]">Tidak ada kategori ditemukan</h3>
      <p class="text-[12px] text-[#64748b] mt-1 max-w-sm mx-auto">
        Kategori dengan kata kunci "{{ activeSearch }}" atau filter status saat ini tidak ditemukan.
      </p>
      <button
        type="button"
        @click="handleReset"
        class="mt-4 px-4 py-2 bg-[#2952cc] text-white rounded-[8px] text-[12px] font-medium hover:bg-blue-700 transition cursor-pointer"
      >
        Reset Pencarian
      </button>
    </div>

    <!-- Pagination (Figma 46:22303 / 46:23870) -->
    <div
      v-if="!isLoading && paginatedCards.length > 0"
      class="flex h-[36px] items-center justify-between w-full mt-[12px]"
    >
      <p class="font-normal text-[14px] leading-[22px] text-[#64748b] whitespace-nowrap">
        {{ paginationText }}
      </p>
      <div class="flex gap-[8px] items-center shrink-0">
        <!-- Previous Button / Label -->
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
