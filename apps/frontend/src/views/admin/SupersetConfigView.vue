<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import {
  Database,
  CheckCircle2,
  Pencil,
  Trash2,
  ChevronLeft,
  ChevronRight,
  RotateCw,
} from 'lucide-vue-next'
import { supersetService } from '@/services/supersetService'
import { dashboardContentService } from '@/services/dashboardContentService'
import ConfirmDeleteModal from '@/components/common/ConfirmDeleteModal.vue'
import { useAuth } from '@/composables/useAuth'

const router = useRouter()
const { hasPermission } = useAuth()

export interface SupersetConnectionItem {
  id: number
  idLabel?: string
  hostServer: string
  username: string
  passwordMasked: string
  dashboardsCount: number
  createdAt: string
  updatedAt: string
}

const connections = ref<SupersetConnectionItem[]>([])
const searchQuery = ref('')
const isLoading = ref(false)
const linkedDashboardCount = ref(0)

// Delete confirmation modal & feedback state
const isDeleteModalOpen = ref(false)
const itemToDeleteId = ref<number | null>(null)
const isDeleting = ref(false)
const actionFeedback = ref('')
const actionStatus = ref<'success' | 'error'>('error')

onMounted(async () => {
  await loadConnections()
})

async function loadConnections() {
  isLoading.value = true
  try {
    const [list, dashboards] = await Promise.all([
      supersetService.getAll().catch(() => []),
      dashboardContentService.getAll().catch(() => []),
    ])

    if (list && list.length > 0) {
      connections.value = list.map((item) => ({
        id: item.id,
        idLabel: `CONN-${String(item.id).padStart(2, '0')}`,
        hostServer: item.host,
        username: item.username,
        passwordMasked: '••••••••',
        dashboardsCount:
          typeof item.dashboards_count === 'number'
            ? item.dashboards_count
            : dashboards.filter((d) => d.superset_connection_id === item.id).length,
        createdAt: item.created_at ? new Date(item.created_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '—',
        updatedAt: item.updated_at ? new Date(item.updated_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '—',
      }))
    } else {
      connections.value = []
    }

    linkedDashboardCount.value = dashboards
      ? dashboards.filter((d) => Boolean(d.superset_connection_id)).length
      : 0
  } catch (err: any) {
    console.warn('Gagal memuat koneksi Superset:', err)
    actionStatus.value = 'error'
    actionFeedback.value = err?.response?.data?.message || 'Gagal memuat data koneksi Superset.'
  } finally {
    isLoading.value = false
  }
}

const currentPage = ref(1)
const perPage = 10

const totalKoneksi = computed(() => connections.value.length)
const terkoneksiDenganDashboard = computed(() => linkedDashboardCount.value)

const filteredConnections = computed(() => {
  return connections.value.filter((item) => {
    const q = searchQuery.value.trim().toLowerCase()
    return !q || item.hostServer.toLowerCase().includes(q) || item.username.toLowerCase().includes(q)
  })
})

const totalPages = computed(() => Math.max(1, Math.ceil(filteredConnections.value.length / perPage)))
const paginatedConnections = computed(() => {
  const start = (currentPage.value - 1) * perPage
  return filteredConnections.value.slice(start, start + perPage)
})

watch(searchQuery, () => {
  currentPage.value = 1
})

watch(totalPages, (pages) => {
  if (currentPage.value > pages) {
    currentPage.value = pages
  }
})

function handleGoToCreate() {
  router.push('/admin/superset/create')
}

function handleGoToEdit(id: number) {
  router.push(`/admin/superset/${id}/edit`)
}

function handleDelete(id: number) {
  itemToDeleteId.value = id
  isDeleteModalOpen.value = true
}

async function confirmDelete() {
  if (itemToDeleteId.value === null) return
  isDeleting.value = true
  actionFeedback.value = ''
  const id = itemToDeleteId.value
  try {
    await supersetService.delete(id)
    connections.value = connections.value.filter((c) => c.id !== id)
    actionStatus.value = 'success'
    actionFeedback.value = 'Koneksi Superset berhasil dihapus.'
    setTimeout(() => { actionFeedback.value = '' }, 3500)
  } catch (err: any) {
    console.warn('Backend delete failed:', err)
    actionStatus.value = 'error'
    actionFeedback.value = err?.response?.data?.message || 'Gagal menghapus koneksi Superset di server.'
    setTimeout(() => { actionFeedback.value = '' }, 4500)
  } finally {
    isDeleting.value = false
    isDeleteModalOpen.value = false
    itemToDeleteId.value = null
  }
}
</script>

<template>
  <div class="space-y-[24px] max-w-[1200px]">
    <!-- Header (Figma 1:6847) -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="font-bold text-[28px] text-[#0f172a] leading-[36px]">
          Kelola Superset
        </h1>
        <p class="font-normal text-[14px] text-[#475569] leading-[22px] mt-1">
          Pantau koneksi dan sinkronisasi seluruh sumber analitik Jogja Center.
        </p>
      </div>

      <button
        v-if="hasPermission('superset', 'buat')"
        type="button"
        @click="handleGoToCreate"
        class="w-[176px] h-[48px] rounded-[8px] bg-[#2952cc] hover:bg-[#1d449e] active:bg-[#183884] font-medium text-[14px] text-white flex items-center justify-center transition cursor-pointer shrink-0 shadow-xs"
      >
        +&nbsp;&nbsp;Tambah koneksi
      </button>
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

    <!-- 2 Metric Stat Cards (Figma 1:6852) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-[16px]">
      <!-- Card 1 -->
      <div class="bg-white border border-[#e2e8f0] rounded-[12px] p-[16px] shadow-[0px_4px_14px_0px_rgba(15,23,42,0.05)] flex items-center gap-[12px]">
        <div class="bg-[#e8eeff] rounded-[8px] size-[40px] flex items-center justify-center shrink-0 text-[#2952cc]">
          <Database class="size-[20px] text-[#2952cc]" />
        </div>
        <div class="flex flex-col gap-[2px]">
          <p class="text-[12px] font-normal text-[#64748b] leading-[18px]">Total koneksi</p>
          <p class="text-[16px] font-semibold text-[#0f172a] leading-[24px]">{{ totalKoneksi }}</p>
        </div>
      </div>

      <!-- Card 2 -->
      <div class="bg-white border border-[#e2e8f0] rounded-[12px] p-[16px] shadow-[0px_4px_14px_0px_rgba(15,23,42,0.05)] flex items-center gap-[12px]">
        <div class="bg-[#e8eeff] rounded-[8px] size-[40px] flex items-center justify-center shrink-0 text-[#2952cc]">
          <CheckCircle2 class="size-[20px] text-[#2952cc]" />
        </div>
        <div class="flex flex-col gap-[2px]">
          <p class="text-[12px] font-normal text-[#64748b] leading-[18px]">Terkoneksi dengan dashboard</p>
          <p class="text-[16px] font-semibold text-[#0f172a] leading-[24px]">{{ terkoneksiDenganDashboard }}</p>
        </div>
      </div>
    </div>

    <!-- Search Toolbar (Figma 1:6867) -->
    <div class="w-full">
      <label class="block font-medium text-[14px] text-[#0f172a] leading-[20px] mb-1">Cari koneksi</label>
      <input
        v-model="searchQuery"
        type="text"
        placeholder="Nama host server atau username"
        class="w-full h-[48px] rounded-[8px] border border-[#e2e8f0] bg-white px-[16px] text-[14px] text-[#0f172a] placeholder:text-[#64748b] focus:border-[#2952cc] focus:outline-none transition shadow-xs"
      />
    </div>

    <!-- Table Section (Figma 1:6869) -->
    <div class="bg-white border border-[#e2e8f0] rounded-[12px] shadow-[0px_4px_14px_0px_rgba(15,23,42,0.05)] overflow-hidden">
      <div class="overflow-x-auto">
        <div class="w-full min-w-max">
          <!-- Table Header -->
          <div class="bg-[#f1f5f9] border-b border-[#e2e8f0] h-[48px] px-[16px] gap-[8px] flex items-center text-[12px] font-normal text-[#475569] leading-[18px]">
            <div class="w-[70px] shrink-0">ID</div>
            <div class="flex-1 min-w-[270px]">HOST SERVER</div>
            <div class="w-[150px] shrink-0">USERNAME</div>
            <div class="w-[100px] shrink-0">PASSWORD</div>
            <div class="w-[100px] shrink-0">DASHBOARD</div>
            <div class="w-[120px] shrink-0">CREATED AT</div>
            <div class="w-[120px] shrink-0">UPDATED AT</div>
            <div class="w-[168px] shrink-0 text-center">AKSI</div>
          </div>

          <!-- Table Body Rows -->
          <div class="divide-y divide-[#e2e8f0]">
            <div v-if="isLoading" class="py-[32px] text-center text-[#64748b] text-[14px]">
              <RotateCw class="size-[16px] animate-spin inline mr-2" />
              Memuat data koneksi Superset...
            </div>
            <div v-else-if="filteredConnections.length === 0" class="py-[32px] text-center text-[#64748b] text-[14px]">
              Belum ada data koneksi Superset.
            </div>
            <div
              v-else
              v-for="item in paginatedConnections"
              :key="item.id"
              class="border-b border-[#e2e8f0] h-[64px] px-[16px] gap-[8px] flex items-center hover:bg-slate-50/70 transition"
            >
              <div class="w-[70px] shrink-0 text-[14px] font-medium text-[#0f172a]">
                {{ item.idLabel || item.id }}
              </div>
              <div class="flex-1 min-w-[270px] text-[12px] text-[#475569] truncate" :title="item.hostServer">
                {{ item.hostServer }}
              </div>
              <div class="w-[150px] shrink-0 text-[14px] text-[#475569] truncate">
                {{ item.username }}
              </div>
              <div class="w-[100px] shrink-0 text-[14px] text-[#475569]">
                {{ item.passwordMasked }}
              </div>
              <div class="w-[100px] shrink-0 text-[13px] font-medium text-[#2952cc]">
                {{ item.dashboardsCount }} terhubung
              </div>
              <div class="w-[120px] shrink-0 text-[12px] text-[#475569]">
                {{ item.createdAt }}
              </div>
              <div class="w-[120px] shrink-0 text-[12px] text-[#475569]">
                {{ item.updatedAt }}
              </div>
              <div class="w-[168px] shrink-0 flex items-center justify-center gap-[8px]">
                <button
                  v-if="hasPermission('superset', 'ubah')"
                  type="button"
                  @click="handleGoToEdit(item.id)"
                  class="size-[34px] rounded-[8px] border border-[#e2e8f0] flex items-center justify-center text-[#475569] hover:border-[#2952cc] hover:text-[#2952cc] transition cursor-pointer"
                  title="Edit Koneksi"
                >
                  <Pencil class="size-[16px]" />
                </button>
                <button
                  v-if="hasPermission('superset', 'hapus')"
                  type="button"
                  @click="handleDelete(item.id)"
                  class="size-[34px] rounded-[8px] border border-[#e2e8f0] flex items-center justify-center text-[#d33027] hover:bg-[#ffece9] hover:border-[#f5c2bc] transition cursor-pointer"
                  title="Hapus Koneksi"
                >
                  <Trash2 class="size-[16px]" />
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Pagination Footer -->
      <div class="border-t border-[#e2e8f0] p-[16px] flex items-center justify-between text-[12px] text-[#64748b]">
        <span>Menampilkan {{ filteredConnections.length ? `${(currentPage - 1) * perPage + 1}–${Math.min(currentPage * perPage, filteredConnections.length)}` : '0' }} dari {{ filteredConnections.length }} koneksi</span>
        <div class="flex items-center gap-[4px]">
          <button
            type="button"
            @click="currentPage > 1 && currentPage--"
            :disabled="currentPage <= 1"
            class="size-[32px] rounded-[8px] border border-[#e2e8f0] bg-white flex items-center justify-center text-[#64748b] hover:bg-slate-50 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
          >
            <ChevronLeft class="size-[16px]" />
          </button>
          <button
            v-for="page in totalPages"
            :key="page"
            type="button"
            @click="currentPage = page"
            :class="[
              page === currentPage
                ? 'bg-[#2952cc] border-[#2952cc] text-white'
                : 'border-[#e2e8f0] bg-white text-[#475569] hover:bg-slate-50',
              'size-[32px] rounded-[8px] border flex items-center justify-center text-[12px] cursor-pointer transition',
            ]"
          >
            {{ page }}
          </button>
          <button
            type="button"
            @click="currentPage < totalPages && currentPage++"
            :disabled="currentPage >= totalPages"
            class="size-[32px] rounded-[8px] border border-[#e2e8f0] bg-white flex items-center justify-center text-[#475569] hover:bg-slate-50 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
          >
            <ChevronRight class="size-[16px]" />
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Konfirmasi Hapus (Figma Node 159:49581) -->
    <ConfirmDeleteModal
      :is-open="isDeleteModalOpen"
      :is-loading="isDeleting"
      title="Hapus Superset?"
      message="Apakah Anda yakin ingin menghapus koneksi Superset ini?"
      @confirm="confirmDelete"
      @cancel="isDeleteModalOpen = false"
    />
  </div>
</template>
