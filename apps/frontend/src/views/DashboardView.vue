<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import { menuService } from '@/services/menuService'
import { dashboardContentService } from '@/services/dashboardContentService'
import { useAuth } from '@/composables/useAuth'
import {
  ChevronDown,
  Check,
  Search,
  Compass,
  HeartPulse,
  GraduationCap,
  Bus,
  Users,
  TrendingUp,
  Trees,
  ShieldCheck,
  Building2,
  FolderOpen,
} from 'lucide-vue-next'

const router = useRouter()
const { isAuthenticated } = useAuth()

export interface DashboardItem {
  id: number | string
  title: string
  slug: string
  topic: string
  isPublic: boolean
  status: 'Terbit' | 'Draf' | 'Terjadwal'
}

const TOPIC_ICON_MAP: Record<string, any> = {
  pariwisata: Compass,
  kesehatan: HeartPulse,
  pendidikan: GraduationCap,
  transportasi: Bus,
  kependudukan: Users,
  ekonomi: TrendingUp,
  lingkungan: Trees,
  keamanan: ShieldCheck,
  infrastruktur: Building2,
}

const DEFAULT_TOPIC_CONFIG: Record<
  string,
  { description: string; icon: any; total: number; publicCount: number; privateCount: number }
> = {
  Pariwisata: {
    description: 'Data dan informasi sektor pariwisata',
    icon: Compass,
    total: 12,
    publicCount: 8,
    privateCount: 4,
  },
  Kesehatan: {
    description: 'Data layanan dan indikator kesehatan',
    icon: HeartPulse,
    total: 12,
    publicCount: 8,
    privateCount: 4,
  },
  Pendidikan: {
    description: 'Data akses dan capaian pendidikan',
    icon: GraduationCap,
    total: 12,
    publicCount: 8,
    privateCount: 4,
  },
  Transportasi: {
    description: 'Data mobilitas dan transportasi publik',
    icon: Bus,
    total: 12,
    publicCount: 8,
    privateCount: 4,
  },
  Kependudukan: {
    description: 'Data demografi dan kependudukan',
    icon: Users,
    total: 12,
    publicCount: 8,
    privateCount: 4,
  },
  Ekonomi: {
    description: 'Data pertumbuhan dan aktivitas ekonomi',
    icon: TrendingUp,
    total: 12,
    publicCount: 8,
    privateCount: 4,
  },
  Lingkungan: {
    description: 'Data kualitas dan kondisi lingkungan',
    icon: Trees,
    total: 12,
    publicCount: 8,
    privateCount: 4,
  },
  Keamanan: {
    description: 'Data keamanan dan ketertiban publik',
    icon: ShieldCheck,
    total: 12,
    publicCount: 8,
    privateCount: 4,
  },
  Infrastruktur: {
    description: 'Data pembangunan dan infrastruktur',
    icon: Building2,
    total: 12,
    publicCount: 8,
    privateCount: 4,
  },
}

const dynamicTopicConfig = ref<Record<
  string,
  { description: string; icon: any; total: number; publicCount: number; privateCount: number }
>>(DEFAULT_TOPIC_CONFIG)

const searchQuery = ref('')
const selectedStatus = ref<'all' | 'public' | 'private'>('all')
const isStatusDropdownOpen = ref(false)
const statusDropdownRef = ref<HTMLElement | null>(null)

// If user logs out or is not authenticated, prevent staying on 'private' filter
watch(isAuthenticated, (authenticated) => {
  if (!authenticated && selectedStatus.value === 'private') {
    selectedStatus.value = 'all'
  }
})

const statusLabels: Record<'all' | 'public' | 'private', string> = {
  all: 'Status: Semua',
  public: 'Status: Publik',
  private: 'Status: Privat',
}

const currentStatusLabel = computed(() => statusLabels[selectedStatus.value])

function setStatus(status: 'all' | 'public' | 'private') {
  selectedStatus.value = status
  isStatusDropdownOpen.value = false
}

function handleClickOutside(event: MouseEvent) {
  if (statusDropdownRef.value && !statusDropdownRef.value.contains(event.target as Node)) {
    isStatusDropdownOpen.value = false
  }
}

async function loadBackendCategories() {
  try {
    const [menus, contents] = await Promise.all([
      menuService.getAll().catch(() => []),
      dashboardContentService.getAll().catch(() => []),
    ])

    if (menus.length > 0) {
      const merged: Record<
        string,
        { description: string; icon: any; total: number; publicCount: number; privateCount: number }
      > = { ...DEFAULT_TOPIC_CONFIG }

      menus.forEach((menu) => {
        const key = menu.name.trim()
        const lowerKey = key.toLowerCase()
        const menuContents = contents.filter((c) => c.menu_id === menu.id)
        const publicCnt = menuContents.filter((c) => c.visibility === 'public').length
        const privateCnt = menuContents.filter((c) => c.visibility === 'private').length
        const totalCnt = menuContents.length || (merged[key]?.total ?? 0)

        merged[key] = {
          description: menu.description || merged[key]?.description || `Data dan statistik kategori ${key}`,
          icon: TOPIC_ICON_MAP[lowerKey] || merged[key]?.icon || FolderOpen,
          total: totalCnt,
          publicCount: publicCnt || (merged[key]?.publicCount ?? 0),
          privateCount: privateCnt || (merged[key]?.privateCount ?? 0),
        }
      })

      dynamicTopicConfig.value = merged
    }
  } catch (err) {
    console.warn('Gagal memuat kategori dari backend:', err)
  }
}

onMounted(() => {
  window.addEventListener('click', handleClickOutside)
  loadBackendCategories()
})

onUnmounted(() => {
  window.removeEventListener('click', handleClickOutside)
})

const topicCards = computed(() => {
  return Object.entries(dynamicTopicConfig.value).map(([topicName, cfg]) => {
    return {
      id: topicName.toLowerCase(),
      title: topicName,
      description: cfg.description,
      icon: cfg.icon,
      // For non-logged in users, total reflects public dashboards only
      total: isAuthenticated.value ? cfg.total : cfg.publicCount,
      publicCount: cfg.publicCount,
      privateCount: cfg.privateCount,
    }
  })
})

const filteredCards = computed(() => {
  return topicCards.value.filter((card) => {
    // If not authenticated, hide categories that have zero public dashboards
    if (!isAuthenticated.value && card.publicCount === 0) {
      return false
    }

    const q = searchQuery.value.trim().toLowerCase()
    const matchesSearch =
      !q ||
      card.title.toLowerCase().includes(q) ||
      card.description.toLowerCase().includes(q)

    let matchesStatus = true
    if (selectedStatus.value === 'public') {
      matchesStatus = card.publicCount > 0
    } else if (selectedStatus.value === 'private') {
      matchesStatus = isAuthenticated.value && card.privateCount > 0
    }

    return matchesSearch && matchesStatus
  })
})

function resetSearch() {
  searchQuery.value = ''
  selectedStatus.value = 'all'
}

function handleViewDetail(id: string) {
  router.push(`/dashboard/${id}`)
}
</script>

<template>
  <div class="space-y-[24px] max-w-[1200px] mx-auto selection:bg-blue-100 font-sans">
    <!-- Page Heading matching Figma Node 1:5910 -->
    <div>
      <h1 class="text-[28px] font-bold leading-[36px] tracking-tight text-[#0f172a]">
        Dashboard
      </h1>
      <p class="text-[14px] leading-[22px] text-[#475569] mt-1">
        Pantau data dan informasi berdasarkan kategori
      </p>
    </div>

    <!-- Search Controls matching Figma Node 1:5917 -->
    <div class="space-y-[12px]">
      <div>
        <label class="block text-[14px] font-medium leading-[20px] text-[#0f172a] mb-1.5">
          Pencarian
        </label>
        <div class="relative w-full max-w-[560px]">
          <Search class="absolute left-[16px] top-[14px] size-[18px] text-[#64748b]" />
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Cari dashboard..."
            class="w-full h-[48px] pl-[46px] pr-[16px] bg-white border border-[#e2e8f0] rounded-[8px] text-[14px] text-[#0f172a] placeholder:text-[#64748b] focus:outline-none focus:border-[#2952cc] transition shadow-xs"
          />
        </div>
      </div>

      <!-- Filters & Active Count matching Figma 1:5917 -->
      <div class="flex flex-wrap items-center justify-between gap-[12px] pt-1">
        <!-- Status Dropdown -->
        <div class="relative" ref="statusDropdownRef">
          <button
            type="button"
            @click.stop="isStatusDropdownOpen = !isStatusDropdownOpen"
            class="inline-flex items-center gap-[8px] h-[38px] px-[14px] bg-white border border-[#e2e8f0] rounded-[8px] text-[13px] font-medium text-[#475569] hover:bg-slate-50 transition shadow-xs cursor-pointer"
          >
            <span>{{ currentStatusLabel }}</span>
            <ChevronDown class="size-[14px] text-[#64748b] transition-transform duration-200" :class="{ 'rotate-180': isStatusDropdownOpen }" />
          </button>

          <!-- Dropdown Menu -->
          <div
            v-if="isStatusDropdownOpen"
            class="absolute left-0 mt-1 w-[180px] bg-white border border-[#e2e8f0] rounded-[8px] shadow-lg py-1 z-30 text-[13px]"
          >
            <button
              type="button"
              @click="setStatus('all')"
              class="w-full text-left px-[14px] py-[8px] flex items-center justify-between hover:bg-slate-50 text-[#475569] cursor-pointer"
            >
              <span>Status: Semua</span>
              <Check v-if="selectedStatus === 'all'" class="size-[14px] text-[#2952cc]" />
            </button>
            <button
              type="button"
              @click="setStatus('public')"
              class="w-full text-left px-[14px] py-[8px] flex items-center justify-between hover:bg-slate-50 text-[#475569] cursor-pointer"
            >
              <span>Status: Publik</span>
              <Check v-if="selectedStatus === 'public'" class="size-[14px] text-[#2952cc]" />
            </button>
            <!-- Private filter is strictly hidden for unauthenticated users -->
            <button
              v-if="isAuthenticated"
              type="button"
              @click="setStatus('private')"
              class="w-full text-left px-[14px] py-[8px] flex items-center justify-between hover:bg-slate-50 text-[#475569] cursor-pointer"
            >
              <span>Status: Privat</span>
              <Check v-if="selectedStatus === 'private'" class="size-[14px] text-[#2952cc]" />
            </button>
          </div>
        </div>

        <!-- Counter label -->
        <div class="text-[12px] text-[#64748b]">
          Menampilkan <span class="font-medium text-[#0f172a]">{{ filteredCards.length }}</span> kategori
        </div>
      </div>
    </div>

    <!-- Topic Cards Grid matching Figma 1:5910 (3 Columns Grid, h-[140px] cards) -->
    <div v-if="filteredCards.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-[24px]">
      <div
        v-for="card in filteredCards"
        :key="card.id"
        class="bg-white border border-[#b2b6b9] rounded-[12px] h-[140px] p-[20px] flex flex-col justify-between hover:border-[#2952cc] transition shadow-xs cursor-pointer group"
        @click="handleViewDetail(card.id)"
      >
        <!-- Topic Header -->
        <div class="flex items-center gap-[12px]">
          <div class="size-[40px] rounded-full bg-[#d6e9fd] text-[#0775c5] flex items-center justify-center shrink-0">
            <component :is="card.icon" class="size-[20px]" />
          </div>
          <div class="flex flex-col gap-[2px] overflow-hidden">
            <h2 class="text-[16px] font-semibold text-[#090d11] leading-[24px] truncate">
              {{ card.title }}
            </h2>
            <p class="text-[12px] text-[#242d34] leading-[18px] truncate">
              {{ card.description }}
            </p>
          </div>
        </div>

        <!-- Topic Footer -->
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-[8px]">
            <span class="text-[12px] text-[#1e262c] leading-[18px]">
              {{ card.total }} dashboard
            </span>
            <span class="bg-[#d6e9fd] text-[#0775c5] text-[12px] leading-[18px] px-[8px] py-[2px] rounded-full">
              {{ card.publicCount }} Publik
            </span>
            <!-- Private count badge is only shown for authenticated users -->
            <span
              v-if="isAuthenticated && card.privateCount > 0"
              class="bg-[#d3d5d7] text-[#1e262c] text-[12px] leading-[18px] px-[8px] py-[2px] rounded-full"
            >
              {{ card.privateCount }} Privat
            </span>
          </div>
          <span class="text-[14px] font-medium text-[#0775c5] group-hover:underline">
            Lihat
          </span>
        </div>
      </div>
    </div>

    <!-- Empty State (Figma 1:5892) -->
    <div v-else class="text-center py-16 bg-white rounded-[12px] border border-[#e2e8f0] p-8 shadow-xs">
      <div class="size-[48px] bg-slate-100 text-[#64748b] rounded-full flex items-center justify-center mx-auto mb-3">
        <FolderOpen class="size-[24px]" />
      </div>
      <h3 class="text-[14px] font-semibold text-[#0f172a]">Tidak ada kategori ditemukan</h3>
      <p class="text-[12px] text-[#64748b] mt-1 max-w-sm mx-auto">
        Kategori dengan kata kunci "{{ searchQuery }}" atau filter status saat ini tidak ditemukan.
      </p>
      <button
        type="button"
        @click="resetSearch"
        class="mt-4 px-4 py-2 bg-[#2952cc] text-white rounded-[8px] text-[12px] font-medium hover:bg-[#1d449e] transition cursor-pointer"
      >
        Reset Pencarian
      </button>
    </div>
  </div>
</template>
