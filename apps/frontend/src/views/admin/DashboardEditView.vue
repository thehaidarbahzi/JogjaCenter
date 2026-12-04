<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { AlertCircle, Trash2 } from 'lucide-vue-next'
import BaseSelect from '@/components/common/BaseSelect.vue'
import { menuService, type MenuItem, type VisibilityType } from '@/services/menuService'
import { supersetService, type SupersetItem, type SupersetDashboardOption } from '@/services/supersetService'
import { dashboardContentService } from '@/services/dashboardContentService'

const router = useRouter()
const route = useRoute()
const dashboardId = route.params.id as string

const isSubmitting = ref(false)
const errorMessage = ref('')

const form = ref({
  dashboard: '',
  kategoriId: null as number | null,
  deskripsi: '',
  supersetId: '',
  supersetConnectionId: null as number | null,
  publikasi: 'Public' as 'Public' | 'Private' | 'Draft',
})

const categories = ref<MenuItem[]>([])
const supersetList = ref<SupersetItem[]>([])
const remoteDashboards = ref<SupersetDashboardOption[]>([])
const isLoadingRemoteDashboards = ref(false)

const embeddedRemoteOptions = computed(() =>
  remoteDashboards.value
    .filter((d) => d.has_embedded && d.embedded_uuid)
    .map((d) => ({
      label: `${d.title} (${d.embedded_uuid})`,
      value: d.embedded_uuid as string,
    }))
)

watch(
  () => form.value.supersetConnectionId,
  async (connId) => {
    remoteDashboards.value = []
    if (!connId) return
    isLoadingRemoteDashboards.value = true
    try {
      remoteDashboards.value = await supersetService.getDashboards(connId)
    } catch {
      remoteDashboards.value = []
    } finally {
      isLoadingRemoteDashboards.value = false
    }
  }
)

const supersetConnectionOptions = computed(() => [
  { label: 'Otomatis (.env / server default)', value: null },
  ...supersetList.value.map((s) => ({
    label: `${s.host} (${s.username})`,
    value: s.id,
  })),
])

const visibilityMap: Record<'Public' | 'Private' | 'Draft', VisibilityType> = {
  Public: 'public',
  Private: 'private',
  Draft: 'off',
}

onMounted(async () => {
  try {
    const [menus, supersets, content] = await Promise.all([
      menuService.getAll().catch(() => []),
      supersetService.getAll().catch(() => []),
      dashboardId ? dashboardContentService.getById(dashboardId).catch(() => null) : null,
    ])
    categories.value = menus
    supersetList.value = supersets

    if (content) {
      form.value.dashboard = content.name
      form.value.deskripsi = content.description || ''
      form.value.kategoriId = content.menu_id
      form.value.supersetId = content.superset_id || ''
      form.value.supersetConnectionId = content.superset_connection_id ?? null
      form.value.publikasi =
        content.visibility === 'public'
          ? 'Public'
          : content.visibility === 'private'
            ? 'Private'
            : 'Draft'
    } else {
      errorMessage.value = 'Data dashboard tidak ditemukan.'
    }
  } catch (err) {
    console.warn('Gagal memuat data dashboard dari backend:', err)
    errorMessage.value = 'Gagal memuat data dashboard dari server.'
  }
})

async function handleSave() {
  errorMessage.value = ''

  if (!dashboardId || !form.value.dashboard.trim()) {
    errorMessage.value = 'Judul dashboard wajib diisi.'
    return
  }

  const sid = form.value.supersetId.trim()
  if (!sid) {
    errorMessage.value = 'ID dashboard Superset wajib diisi.'
    return
  }
  if (sid.length > 36) {
    errorMessage.value = 'ID dashboard Superset maksimal 36 karakter (UUID dashboard).'
    return
  }
  if (form.value.deskripsi.length > 1000) {
    errorMessage.value = 'Deskripsi dashboard maksimal 1000 karakter.'
    return
  }

  isSubmitting.value = true

  try {
    await dashboardContentService.update({
      id: dashboardId,
      name: form.value.dashboard.trim(),
      description: form.value.deskripsi.trim(),
      menu_id: form.value.kategoriId || undefined,
      superset_id: sid,
      superset_connection_id: form.value.supersetConnectionId,
      visibility: visibilityMap[form.value.publikasi] || 'public',
    })
    router.push('/admin/dashboards')
  } catch (err: any) {
    console.error('Gagal memperbarui dashboard:', err)
    const errors = err.response?.data?.errors
    const firstErr = errors && typeof errors === 'object' ? Object.values(errors).flat()[0] : null
    errorMessage.value =
      (typeof firstErr === 'string' && firstErr) ||
      err.response?.data?.message ||
      'Gagal memperbarui dashboard ke server.'
  } finally {
    isSubmitting.value = false
  }
}
</script>

<template>
  <div class="flex flex-col gap-[24px] w-full max-w-[1200px] font-sans">
    <!-- Header & Breadcrumbs (Figma: Edit Dashboard 353:52354) -->
    <div class="flex flex-col gap-[4px] items-start w-full">
      <nav class="text-[12px] leading-[18px] font-normal flex items-center gap-[6px]">
        <router-link to="/admin/dashboards" class="text-[#2952cc] hover:underline">Kelola Dashboard</router-link>
        <span class="text-[#2952cc]">/</span>
        <span class="text-[#2952cc]">{{ form.dashboard || 'Edit' }}</span>
      </nav>
      <h1 class="font-bold text-[28px] leading-[36px] text-[#0f172a] w-full">
        Edit Dashboard
      </h1>
      <p class="font-normal text-[14px] leading-[22px] text-[#64748b] w-full">
        Perbarui metadata, sumber data, dan pengaturan publikasi dashboard.
      </p>
    </div>

    <!-- Error Alert -->
    <div
      v-if="errorMessage"
      class="p-[14px] bg-rose-50 border border-rose-200 rounded-[8px] text-[13px] text-rose-700 flex items-center gap-2"
    >
      <AlertCircle class="size-4 shrink-0 text-rose-600" />
      <span>{{ errorMessage }}</span>
    </div>

    <!-- Form Container (Figma: Dashboard form card) -->
    <form
      @submit.prevent="handleSave"
      class="bg-white rounded-[12px] border border-[#e2e8f0] p-[24px] sm:p-[32px] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] flex flex-col gap-[20px] w-full"
    >
      <!-- Field 1: Dashboard (Judul) -->
      <div class="flex flex-col gap-[4px] items-start w-full">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
          Dashboard
        </label>
        <input
          v-model="form.dashboard"
          type="text"
          required
          maxlength="255"
          placeholder="Masukkan judul dashboard"
          class="w-full h-[48px] rounded-[8px] border border-[#e2e8f0] bg-white px-[16px] text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#64748b] focus:border-[#2952cc] focus:outline-none transition shadow-xs"
        />
      </div>

      <!-- Field 2: Kategori -->
      <div class="flex flex-col gap-[4px] items-start w-full">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
          Kategori
        </label>
        <BaseSelect
          v-model="form.kategoriId"
          aria-label="Kategori"
          placeholder="Pilih kategori"
          :options="categories.map((cat) => ({ label: cat.name, value: cat.id }))"
        />
      </div>

      <!-- Field 3: Deskripsi -->
      <div class="flex flex-col gap-[4px] items-start w-full">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
          Deskripsi
        </label>
        <textarea
          v-model="form.deskripsi"
          placeholder="Tuliskan ringkasan isi, tujuan, dan cakupan data dashboard."
          :class="[
            'w-full h-[104px] rounded-[8px] border bg-white p-[16px] text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#475569] focus:outline-none transition shadow-xs resize-none',
            form.deskripsi.length > 1000 ? 'border-[#d33027] focus:border-[#d33027]' : 'border-[#e2e8f0] focus:border-[#2952cc]',
          ]"
        ></textarea>
        <p v-if="form.deskripsi.length > 1000" class="font-normal text-[12px] leading-[18px] text-[#d33027]">
          Deskripsi dashboard maksimal 1000 karakter ({{ form.deskripsi.length }}/1000).
        </p>
        <p v-else class="font-normal text-[12px] leading-[18px] text-[#64748b]">
          Maksimal 1000 karakter untuk ringkasan katalog ({{ form.deskripsi.length }}/1000).
        </p>
      </div>

      <!-- Field 4: Sumber Data -->
      <!-- Field 4: Koneksi Superset & UUID Dashboard -->
      <div class="flex flex-col gap-[4px] items-start w-full">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
          Koneksi Server Superset
        </label>
        <BaseSelect
          v-model="form.supersetConnectionId"
          aria-label="Koneksi Server Superset"
          placeholder="Pilih koneksi Superset..."
          :options="supersetConnectionOptions"
        />
        <p class="font-normal text-[12px] leading-[18px] text-[#64748b]">
          Koneksi diambil dari tab <router-link to="/admin/superset" class="text-[#2952cc] hover:underline">Kelola Superset</router-link>.
        </p>
      </div>

      <div v-if="form.supersetConnectionId && (isLoadingRemoteDashboards || embeddedRemoteOptions.length > 0)" class="flex flex-col gap-[4px] items-start w-full">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
          Pilih Dashboard dari Server Superset
        </label>
        <BaseSelect
          v-model="form.supersetId"
          aria-label="Pilih Dashboard dari Server Superset"
          :disabled="isLoadingRemoteDashboards"
          :placeholder="isLoadingRemoteDashboards ? 'Memuat daftar dashboard dari Superset...' : 'Pilih dashboard embedded (atau isi UUID manual di bawah)'"
          :options="embeddedRemoteOptions"
        />
      </div>

      <div class="flex flex-col gap-[4px] items-start w-full">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
          Sumber Data (Embedded Dashboard UUID)
        </label>
        <input
          v-model="form.supersetId"
          type="text"
          required
          maxlength="36"
          placeholder="Masukkan UUID dashboard Superset (contoh: c8b5a066-f7ae-4b75-b06d-eee47f892804)"
          class="w-full h-[48px] rounded-[8px] border border-[#e2e8f0] bg-white px-[16px] text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#64748b] focus:border-[#2952cc] focus:outline-none transition shadow-xs"
        />
      </div>

      <!-- Field 5: Publikasi -->
      <div class="flex flex-col gap-[4px] items-start w-full">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
          Publikasi
        </label>
        <BaseSelect
          v-model="form.publikasi"
          aria-label="Publikasi"
          :options="['Public', 'Private', 'Draft']"
        />
        <p class="font-normal text-[12px] leading-[18px] text-[#64748b]">
          Pilihan: Private / Public / Draft
        </p>
      </div>

      <!-- Form Actions Footer (Figma 353:52354: Form actions) -->
      <div class="flex items-center justify-end gap-[12px] pt-[4px] w-full">
        <button
          type="button"
          @click="router.push('/admin/dashboards')"
          class="h-[48px] w-full sm:w-[136px] rounded-[8px] bg-[#d33027] hover:bg-red-700 active:bg-red-800 text-white font-medium text-[14px] leading-[20px] shadow-xs transition flex items-center justify-center cursor-pointer"
        >
          Batal
        </button>
        <button
          type="submit"
          :disabled="isSubmitting"
          class="h-[48px] w-full sm:w-[184px] rounded-[8px] bg-[#2952cc] hover:bg-blue-700 active:bg-blue-800 text-white font-medium text-[14px] leading-[20px] shadow-xs transition flex items-center justify-center cursor-pointer disabled:opacity-70"
        >
          <span v-if="!isSubmitting">Simpan Perubahan</span>
          <span v-else>Menyimpan...</span>
        </button>
      </div>
    </form>
  </div>
</template>
