<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { ChevronDown, AlertCircle, Trash2 } from 'lucide-vue-next'
import { menuService, type MenuItem, type VisibilityType } from '@/services/menuService'
import { supersetService, type SupersetItem } from '@/services/supersetService'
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
  publikasi: 'Public' as 'Public' | 'Private' | 'Draft',
})

const categories = ref<MenuItem[]>([])
const supersetList = ref<SupersetItem[]>([])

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
      form.value.supersetId = content.superset_id
      form.value.publikasi =
        content.visibility === 'public'
          ? 'Public'
          : content.visibility === 'private'
            ? 'Private'
            : 'Draft'
    } else {
      if (menus.length > 0) form.value.kategoriId = menus[0].id
      form.value.supersetId = 'c8b5a066-f7ae-4b75-b06d-eee47f892804'
    }
  } catch (err) {
    console.warn('Gagal memuat data dashboard dari backend:', err)
  }
})

async function handleSave() {
  if (!dashboardId || !form.value.dashboard.trim()) return

  isSubmitting.value = true
  errorMessage.value = ''

  const sid = form.value.supersetId.trim() || 'c8b5a066-f7ae-4b75-b06d-eee47f892804'

  try {
    await dashboardContentService.update({
      id: dashboardId,
      name: form.value.dashboard.trim(),
      description: form.value.deskripsi.trim(),
      menu_id: form.value.kategoriId || undefined,
      superset_id: sid,
      visibility: visibilityMap[form.value.publikasi] || 'public',
    })
    router.push('/admin/dashboards')
  } catch (err: any) {
    console.error('Gagal memperbarui dashboard:', err)
    errorMessage.value = err.response?.data?.message || 'Gagal memperbarui dashboard ke server.'
  } finally {
    isSubmitting.value = false
  }
}

async function handleDelete() {
  if (confirm(`Apakah Anda yakin ingin menghapus dashboard "${form.value.dashboard}"?`)) {
    try {
      await dashboardContentService.delete(dashboardId)
    } catch (e) {
      console.warn('Backend delete failed:', e)
    }
    router.push('/admin/dashboards')
  }
}
</script>

<template>
  <div class="flex flex-col gap-[24px] w-full max-w-[1200px] font-sans">
    <!-- Header & Breadcrumbs (Figma: Edit Dashboard) -->
    <div class="flex flex-col gap-[4px] items-start w-full">
      <nav class="text-[12px] leading-[18px] font-normal flex items-center gap-[6px]">
        <router-link to="/admin/dashboards" class="text-[#2952cc] hover:underline">Kelola Dashboard</router-link>
        <span class="text-[#64748b]">/</span>
        <span class="text-[#64748b]">Edit</span>
      </nav>
      <h1 class="font-bold text-[28px] leading-[36px] text-[#0f172a] w-full">
        Edit Dashboard
      </h1>
      <p class="font-normal text-[14px] leading-[22px] text-[#64748b] w-full">
        Perbarui judul, kategori, deskripsi, sumber data, dan status publikasi dashboard.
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
        <div class="relative w-full">
          <select
            v-model="form.kategoriId"
            required
            class="w-full h-[48px] appearance-none rounded-[8px] border border-[#e2e8f0] bg-white px-[16px] pr-[40px] text-[14px] leading-[22px] text-[#0f172a] focus:border-[#2952cc] focus:outline-none transition shadow-xs cursor-pointer invalid:text-[#475569]"
          >
            <option :value="null" disabled>Pilih kategori</option>
            <option v-for="cat in categories" :key="cat.id" :value="cat.id">
              {{ cat.name }}
            </option>
          </select>
          <ChevronDown class="size-[16px] text-[#64748b] absolute right-[16px] top-1/2 -translate-y-1/2 pointer-events-none" />
        </div>
      </div>

      <!-- Field 3: Deskripsi -->
      <div class="flex flex-col gap-[4px] items-start w-full">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
          Deskripsi
        </label>
        <textarea
          v-model="form.deskripsi"
          maxlength="1000"
          placeholder="Tuliskan ringkasan isi, tujuan, dan cakupan data dashboard."
          class="w-full h-[104px] rounded-[8px] border border-[#e2e8f0] bg-white p-[16px] text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#475569] focus:border-[#2952cc] focus:outline-none transition shadow-xs resize-none"
        ></textarea>
        <p class="font-normal text-[12px] leading-[18px] text-[#64748b]">
          Maksimal 1000 karakter untuk ringkasan katalog.
        </p>
      </div>

      <!-- Field 4: Sumber Data -->
      <div class="flex flex-col gap-[4px] items-start w-full">
        <div class="flex items-center justify-between w-full">
          <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
            Sumber Data (Embedded Dashboard ID / URL)
          </label>
          <span class="text-[12px] text-[#64748b]">Preset UUID atau URL Superset</span>
        </div>
        <input
          v-model="form.supersetId"
          type="text"
          required
          placeholder="Masukkan Embedded Dashboard ID (cth: c8b5a066-f7ae-...) atau URL"
          class="w-full h-[48px] rounded-[8px] border border-[#e2e8f0] bg-white px-[16px] text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#64748b] focus:border-[#2952cc] focus:outline-none transition shadow-xs"
        />
        <div v-if="supersetList.length > 0" class="flex items-center gap-2 flex-wrap mt-1">
          <span class="text-[12px] text-[#64748b]">Gunakan host:</span>
          <button
            v-for="sup in supersetList"
            :key="sup.id"
            type="button"
            @click="form.supersetId = sup.host"
            class="text-[11px] px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 cursor-pointer transition border border-slate-200"
          >
            {{ sup.host }}
          </button>
        </div>
      </div>

      <!-- Field 5: Publikasi -->
      <div class="flex flex-col gap-[4px] items-start w-full">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
          Publikasi
        </label>
        <div class="relative w-full">
          <select
            v-model="form.publikasi"
            class="w-full h-[48px] appearance-none rounded-[8px] border border-[#e2e8f0] bg-white px-[16px] pr-[40px] text-[14px] leading-[22px] text-[#0f172a] focus:border-[#2952cc] focus:outline-none transition shadow-xs cursor-pointer"
          >
            <option value="Public">Public</option>
            <option value="Private">Private</option>
            <option value="Draft">Draft</option>
          </select>
          <ChevronDown class="size-[16px] text-[#64748b] absolute right-[16px] top-1/2 -translate-y-1/2 pointer-events-none" />
        </div>
        <p class="font-normal text-[12px] leading-[18px] text-[#64748b]">
          Pilihan: Private / Public / Draft
        </p>
      </div>

      <!-- Form Actions Footer (Figma: Form actions with delete option) -->
      <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4 pt-[20px] border-t border-[#e2e8f0] w-full">
        <button
          type="button"
          @click="handleDelete"
          class="h-[48px] px-4 rounded-[8px] border border-rose-200 text-rose-600 hover:bg-rose-50 font-medium text-[14px] leading-[20px] shadow-xs transition flex items-center justify-center gap-2 cursor-pointer"
        >
          <Trash2 class="size-[16px]" />
          <span>Hapus</span>
        </button>

        <div class="flex items-center gap-[12px] justify-end">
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
      </div>
    </form>
  </div>
</template>
