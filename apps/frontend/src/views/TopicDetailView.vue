<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { dashboardContentService } from '@/services/dashboardContentService'
import { menuService } from '@/services/menuService'
import { useAuth } from '@/composables/useAuth'
import {
  ChevronDown,
  Check,
  Search,
  Lock,
  Clock3,
} from 'lucide-vue-next'

const route = useRoute()
const router = useRouter()
const { isAuthenticated } = useAuth()

const topicId = computed(() => (route.params.topic as string) || 'pariwisata')
const topicTitle = computed(() => {
  const t = topicId.value
  return t.charAt(0).toUpperCase() + t.slice(1)
})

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

async function loadBackendTopicDashboards() {
  try {
    const [menus, contents] = await Promise.all([
      menuService.getAll().catch(() => []),
      dashboardContentService.getAll().catch(() => []),
    ])

    const t = topicId.value.toLowerCase()
    const matchingMenu = menus.find((m) => m.name.toLowerCase() === t)
    if (matchingMenu) {
      const matchingContents = contents.filter((c) => c.menu_id === matchingMenu.id)
      if (matchingContents.length > 0) {
        const mapped = matchingContents.map((c) => ({
          id: String(c.id),
          topic: t,
          title: c.name,
          description: c.description || 'Dashboard indikator',
          isPublic: c.visibility === 'public',
          updated: '2 jam lalu',
        }))
        allDashboards.value = [...mapped, ...allDashboards.value.filter((d) => d.topic.toLowerCase() !== t)]
      }
    }
  } catch (e) {
    console.warn('Gagal memuat dashboard spesifik dari server:', e)
  }
}

onMounted(() => {
  window.addEventListener('click', handleClickOutside)
  loadBackendTopicDashboards()
})

onUnmounted(() => {
  window.removeEventListener('click', handleClickOutside)
})

// Mock datasets mirroring the 12 dashboards in Figma Node 1:5942
const allDashboards = ref([
  // Pariwisata
  {
    id: 'kunjungan-wisatawan',
    topic: 'pariwisata',
    title: 'Kunjungan Wisatawan',
    description: 'Tren kunjungan wisatawan nusantara dan mancanegara',
    isPublic: true,
    updated: '2 jam lalu',
  },
  {
    id: 'okupansi-hotel',
    topic: 'pariwisata',
    title: 'Okupansi Hotel',
    description: 'Tingkat hunian hotel dan akomodasi per bulan',
    isPublic: false,
    updated: '2 jam lalu',
  },
  {
    id: 'sebaran-destinasi',
    topic: 'pariwisata',
    title: 'Sebaran Destinasi',
    description: 'Pemetaan lokasi dan daya tarik wisata daerah',
    isPublic: true,
    updated: '2 jam lalu',
  },
  {
    id: 'profil-wisatawan',
    topic: 'pariwisata',
    title: 'Profil Wisatawan',
    description: 'Karakteristik demografi dan preferensi wisman',
    isPublic: true,
    updated: '2 jam lalu',
  },
  {
    id: 'kalender-event',
    topic: 'pariwisata',
    title: 'Kalender Event Wisata',
    description: 'Agenda kegiatan pariwisata dan festival tahunan',
    isPublic: true,
    updated: '3 jam lalu',
  },
  {
    id: 'pengeluaran-wisatawan',
    topic: 'pariwisata',
    title: 'Pengeluaran Wisatawan',
    description: 'Rata-rata pengeluaran per kunjungan pelancong',
    isPublic: true,
    updated: '3 jam lalu',
  },
  {
    id: 'desa-wisata',
    topic: 'pariwisata',
    title: 'Kunjungan Desa Wisata',
    description: 'Statistik dan aktivitas ekonomi desa wisata',
    isPublic: true,
    updated: '3 jam lalu',
  },
  {
    id: 'malioboro-terpadu',
    topic: 'pariwisata',
    title: 'Kawasan Malioboro Terpadu',
    description: 'Monitoring mobilitas dan kepadatan Malioboro',
    isPublic: true,
    updated: '4 jam lalu',
  },
  {
    id: 'retribusi-wisata',
    topic: 'pariwisata',
    title: 'Pendapatan Retribusi Wisata',
    description: 'Realisasi target penerimaan PAD sektor wisata',
    isPublic: false,
    updated: '4 jam lalu',
  },
  {
    id: 'audit-pajak-wisata',
    topic: 'pariwisata',
    title: 'Audit Pajak Hiburan Wisata',
    description: 'Monitoring ketaatan pajak hotel dan restoran',
    isPublic: false,
    updated: '5 jam lalu',
  },
  {
    id: 'kerjasama-swasta',
    topic: 'pariwisata',
    title: 'Analisis Kerjasama Swasta',
    description: 'Evaluasi kemitraan investasi pariwisata daerah',
    isPublic: false,
    updated: '5 jam lalu',
  },
  {
    id: 'internal-dinas',
    topic: 'pariwisata',
    title: 'Laporan Internal Dinas',
    description: 'Laporan berkala kinerja sektor pariwisata DIY',
    isPublic: false,
    updated: '6 jam lalu',
  },

  // Generics for other topics
  {
    id: 'indikator-layanan',
    topic: 'kesehatan',
    title: 'Layanan Kesehatan Masyarakat',
    description: 'Cakupan dan aksesibilitas faskes primer daerah',
    isPublic: true,
    updated: '1 jam lalu',
  },
  {
    id: 'ketersediaan-bed',
    topic: 'kesehatan',
    title: 'Ketersediaan Bed Rumah Sakit',
    description: 'Monitoring kapasitas rawat inap rumah sakit rujukan',
    isPublic: true,
    updated: '2 jam lalu',
  },
  {
    id: 'farmasi-obat',
    topic: 'kesehatan',
    title: 'Logistik Farmasi & Obat',
    description: 'Stok ketersediaan obat esensial puskesmas daerah',
    isPublic: false,
    updated: '3 jam lalu',
  },
])

const dashboardsInTopic = computed(() => {
  const t = topicId.value.toLowerCase()
  const matching = allDashboards.value.filter((d) => d.topic.toLowerCase() === t)
  const items = matching.length > 0 ? matching : [
    {
      id: `${t}-overview`,
      topic: t,
      title: `Indikator Utama ${topicTitle.value}`,
      description: `Data konsolidasi agregat sektor ${topicTitle.value.toLowerCase()}`,
      isPublic: true,
      updated: '2 jam lalu',
    },
    {
      id: `${t}-distribusi`,
      topic: t,
      title: `Sebaran Wilayah ${topicTitle.value}`,
      description: 'Analisis spasial per kabupaten/kota di DIY',
      isPublic: true,
      updated: '3 jam lalu',
    },
    {
      id: `${t}-anggaran`,
      topic: t,
      title: `Realisasi Anggaran ${topicTitle.value}`,
      description: 'Penyerapan DPA dan belanja program prioritas',
      isPublic: false,
      updated: '5 jam lalu',
    },
  ]

  // Filter out private dashboards strictly for unauthenticated users
  if (!isAuthenticated.value) {
    return items.filter((d) => d.isPublic)
  }

  return items
})

const filteredDashboards = computed(() => {
  return dashboardsInTopic.value.filter((item) => {
    const q = searchQuery.value.trim().toLowerCase()
    const matchesSearch =
      !q ||
      item.title.toLowerCase().includes(q) ||
      item.description.toLowerCase().includes(q)

    let matchesStatus = true
    if (selectedStatus.value === 'public') {
      matchesStatus = item.isPublic
    } else if (selectedStatus.value === 'private') {
      matchesStatus = isAuthenticated.value && !item.isPublic
    }

    return matchesSearch && matchesStatus
  })
})

function handleOpenDashboard(item: { id: string; title: string; isPublic?: boolean }) {
  if (!item.isPublic && !isAuthenticated.value) {
    router.push({
      path: '/login',
      query: { redirect: `/dashboard/view/${item.id}` },
    })
    return
  }
  router.push(`/dashboard/view/${item.id}`)
}
</script>

<template>
  <div class="space-y-[24px] max-w-[1200px] mx-auto selection:bg-blue-100 font-sans">
    <!-- Breadcrumb & Topic Heading matching Figma 1:5942 -->
    <div>
      <nav class="text-[12px] text-[#2952cc] font-normal mb-1 flex items-center gap-[6px]">
        <router-link to="/dashboard" class="hover:underline">Dashboard</router-link>
        <span class="text-[#64748b]">/</span>
        <span class="text-[#64748b] capitalize">{{ topicTitle }}</span>
      </nav>
      <h1 class="text-[28px] font-bold leading-[36px] tracking-tight text-[#0f172a]">
        {{ topicTitle }}
      </h1>
      <p class="text-[14px] leading-[22px] text-[#475569] mt-1">
        Daftar dashboard dan indikator sektor {{ topicTitle.toLowerCase() }}
      </p>
    </div>

    <!-- Search Controls matching Figma 1:5942 -->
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
            :placeholder="`Cari dashboard ${topicTitle.toLowerCase()}...`"
            class="w-full h-[48px] pl-[46px] pr-[16px] bg-white border border-[#e2e8f0] rounded-[8px] text-[14px] text-[#0f172a] placeholder:text-[#64748b] focus:outline-none focus:border-[#2952cc] transition shadow-xs"
          />
        </div>
      </div>

      <!-- Filters & Active Count matching Figma 1:5942 -->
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

        <!-- Counter label matching Figma 1:5942 -->
        <div class="text-[12px] text-[#64748b]">
          Menampilkan <span class="font-medium text-[#0f172a]">{{ filteredDashboards.length }}</span> dashboard
        </div>
      </div>
    </div>

    <!-- Dashboards Grid matching Figma 1:5942 (h-[142px] cards) -->
    <div v-if="filteredDashboards.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-[24px]">
      <div
        v-for="item in filteredDashboards"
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

        <!-- Card Footer -->
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-[4px] text-[12px] text-[#64748b] leading-[18px]">
            <Clock3 class="size-[14px]" />
            <span>Diperbarui {{ item.updated }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Empty State -->
    <div v-else class="text-center py-16 bg-white rounded-[12px] border border-[#e2e8f0] p-8 shadow-xs">
      <h3 class="text-[14px] font-semibold text-[#0f172a]">Tidak ada dashboard ditemukan</h3>
      <p class="text-[12px] text-[#64748b] mt-1 max-w-sm mx-auto">
        Dashboard dengan filter saat ini tidak tersedia di kategori {{ topicTitle }}.
      </p>
    </div>
  </div>
</template>
