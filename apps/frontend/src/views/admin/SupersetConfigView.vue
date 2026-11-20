<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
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

const router = useRouter()

export interface SupersetConnectionItem {
  id: number
  idLabel?: string
  hostServer: string
  username: string
  passwordMasked: string
  createdAt: string
  updatedAt: string
}

const connections = ref<SupersetConnectionItem[]>([])
const searchQuery = ref('')
const isLoading = ref(false)
const linkedDashboardCount = ref(0)

// Delete confirmation modal state
const isDeleteModalOpen = ref(false)
const itemToDeleteId = ref<number | null>(null)
const isDeleting = ref(false)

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
        createdAt: item.created_at ? new Date(item.created_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '—',
        updatedAt: item.updated_at ? new Date(item.updated_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '—',
      }))
    } else {
      connections.value = []
    }

    linkedDashboardCount.value = dashboards ? dashboards.length : 0
  } catch (err) {
    console.warn('Gagal memuat koneksi Superset:', err)
  } finally {
    isLoading.value = false
  }
}

const totalKoneksi = computed(() => connections.value.length)
const terkoneksiDenganDashboard = computed(() => Math.min(linkedDashboardCount.value, totalKoneksi.value > 0 ? totalKoneksi.value : 0))

const filteredConnections = computed(() => {
  return connections.value.filter((item) => {
    const q = searchQuery.value.trim().toLowerCase()
    return !q || item.hostServer.toLowerCase().includes(q) || item.username.toLowerCase().includes(q)
  })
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
  const id = itemToDeleteId.value
  try {
    await supersetService.delete(id)
  } catch (err) {
    console.warn('Backend delete failed, removing locally:', err)
  } finally {
    connections.value = connections.value.filter((c) => c.id !== id)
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
        type="button"
        @click="handleGoToCreate"
        class="w-[176px] h-[48px] rounded-[8px] bg-[#2952cc] hover:bg-[#1d449e] active:bg-[#183884] font-medium text-[14px] text-white flex items-center justify-center transition cursor-pointer shrink-0 shadow-xs"
      >
        +&nbsp;&nbsp;Tambah koneksi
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
        <div class="min-w-[1050px]">
          <!-- Table Header -->
          <div class="bg-[#f1f5f9] border-b border-[#e2e8f0] h-[48px] px-[16px] gap-[8px] flex items-center text-[12px] font-normal text-[#475569] leading-[18px]">
            <div class="w-[70px] shrink-0">ID</div>
            <div class="w-[270px] shrink-0">HOST SERVER</div>
            <div class="w-[190px] shrink-0">USERNAME</div>
            <div class="w-[100px] shrink-0">PASSWORD</div>
            <div class="w-[130px] shrink-0">CREATED AT</div>
            <div class="w-[130px] shrink-0">UPDATED AT</div>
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
              v-for="item in filteredConnections"
              :key="item.id"
              class="border-b border-[#e2e8f0] h-[64px] px-[16px] gap-[8px] flex items-center hover:bg-slate-50/70 transition"
            >
              <div class="w-[70px] shrink-0 text-[14px] font-medium text-[#0f172a]">
                {{ item.idLabel || item.id }}
              </div>
              <div class="w-[270px] shrink-0 text-[12px] text-[#475569] truncate" :title="item.hostServer">
                {{ item.hostServer }}
              </div>
              <div class="w-[190px] shrink-0 text-[14px] text-[#475569] truncate">
                {{ item.username }}
              </div>
              <div class="w-[100px] shrink-0 text-[14px] text-[#475569]">
                {{ item.passwordMasked }}
              </div>
              <div class="w-[130px] shrink-0 text-[12px] text-[#475569]">
                {{ item.createdAt }}
              </div>
              <div class="w-[130px] shrink-0 text-[12px] text-[#475569]">
                {{ item.updatedAt }}
              </div>
              <div class="w-[168px] shrink-0 flex items-center justify-center gap-[8px]">
                <button
                  type="button"
                  @click="handleGoToEdit(item.id)"
                  class="size-[34px] rounded-[8px] border border-[#e2e8f0] flex items-center justify-center text-[#475569] hover:border-[#2952cc] hover:text-[#2952cc] transition cursor-pointer"
                  title="Edit Koneksi"
                >
                  <Pencil class="size-[16px]" />
                </button>
                <button
                  type="button"
                  @click="handleDelete(item.id)"
                  class="size-[34px] rounded-[8px] border border-[#e2e8f0] flex items-center justify-center text-[#475569] hover:border-rose-400 hover:text-rose-600 transition cursor-pointer"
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
        <span>Menampilkan 1–{{ filteredConnections.length }} dari {{ totalKoneksi }} koneksi</span>
        <div class="flex items-center gap-[4px]">
          <button disabled class="size-[32px] rounded-[8px] border border-[#e2e8f0] bg-white flex items-center justify-center text-[#64748b] opacity-40 cursor-not-allowed">
            <ChevronLeft class="size-[16px]" />
          </button>
          <button class="size-[32px] rounded-[8px] bg-[#2952cc] border border-[#2952cc] text-white flex items-center justify-center text-[12px]">
            1
          </button>
          <button class="size-[32px] rounded-[8px] border border-[#e2e8f0] bg-white text-[#475569] flex items-center justify-center text-[12px] hover:bg-slate-50 cursor-pointer">
            2
          </button>
          <button class="size-[32px] rounded-[8px] border border-[#e2e8f0] bg-white flex items-center justify-center text-[#475569] hover:bg-slate-50 cursor-pointer">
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
