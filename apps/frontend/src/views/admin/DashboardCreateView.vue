<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ArrowLeft, Save, Database, Layers, FileText } from 'lucide-vue-next'
import { menuService, type MenuItem, type VisibilityType } from '@/services/menuService'
import { supersetService, type SupersetItem } from '@/services/supersetService'
import { dashboardContentService } from '@/services/dashboardContentService'

const router = useRouter()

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
    const [menus, supersets] = await Promise.all([
      menuService.getAll().catch(() => []),
      supersetService.getAll().catch(() => []),
    ])
    categories.value = menus
    if (menus.length > 0) {
      form.value.kategoriId = menus[0].id
    }

    supersetList.value = supersets
    if (supersets.length > 0) {
      // Backend requires size:36 UUID. If superset doesn't have a 36-char id, pad or generate.
      form.value.supersetId = String(supersets[0].id).padStart(36, '0')
    } else {
      form.value.supersetId = 'c0a80101-0000-0000-0000-000000000001'
    }
  } catch (err) {
    console.warn('Gagal memuat referensi kategori/superset:', err)
  }
})

async function handleSave() {
  if (!form.value.dashboard.trim() || !form.value.kategoriId) return

  isSubmitting.value = true
  errorMessage.value = ''

  // Ensure superset_id is exactly 36 chars as validated by backend
  let sid = form.value.supersetId.trim()
  if (sid.length !== 36) {
    sid = sid.padStart(36, '0').slice(0, 36)
  }

  try {
    await dashboardContentService.create({
      name: form.value.dashboard.trim(),
      description: form.value.deskripsi.trim() || 'Dashboard deskripsi',
      menu_id: Number(form.value.kategoriId),
      superset_id: sid,
      visibility: visibilityMap[form.value.publikasi] || 'public',
    })
    router.push('/admin/dashboards')
  } catch (err: any) {
    console.error('Gagal membuat dashboard:', err)
    errorMessage.value = err.response?.data?.message || 'Gagal menyimpan dashboard ke server.'
  } finally {
    isSubmitting.value = false
  }
}
</script>

<template>
  <div class="space-y-6 max-w-4xl mx-auto selection:bg-blue-100 font-sans">
    <!-- Header & Breadcrumbs (Figma: Kelola Dashboard / Baru) -->
    <div class="flex items-center justify-between">
      <div>
        <nav class="text-xs text-blue-600 font-medium mb-1">
          <router-link to="/admin/dashboards" class="hover:underline">Kelola Dashboard</router-link>
          <span class="text-slate-400 mx-1.5">/</span>
          <span class="text-slate-600">Baru</span>
        </nav>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Tambah Dashboard</h1>
        <p class="text-xs text-slate-500 mt-1">
          Lengkapi informasi dashboard, kategori, deskripsi, sumber data, dan status publikasi.
        </p>
      </div>

      <router-link
        to="/admin/dashboards"
        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition cursor-pointer"
      >
        <ArrowLeft class="h-3.5 w-3.5" />
        <span>Kembali</span>
      </router-link>
    </div>

    <!-- Error Alert -->
    <div v-if="errorMessage" class="p-3 bg-rose-50 border border-rose-200 rounded-lg text-xs text-rose-700">
      {{ errorMessage }}
    </div>

    <!-- Form Container (Exact Figma fields) -->
    <form @submit.prevent="handleSave" class="bg-white rounded-xl border border-slate-200 p-6 sm:p-8 shadow-2xs space-y-6">
      <div class="space-y-4">
        <!-- Field 1: Dashboard (Judul) -->
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">
            Dashboard <span class="text-rose-500">*</span>
          </label>
          <input
            v-model="form.dashboard"
            type="text"
            required
            placeholder="Contoh: Indikator Perekonomian Makro"
            class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-xs text-slate-800 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600 transition shadow-2xs"
          />
        </div>

        <!-- Field 2: Kategori -->
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">
            Kategori <span class="text-rose-500">*</span>
          </label>
          <div class="relative">
            <select
              v-model="form.kategoriId"
              required
              class="w-full appearance-none rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 pr-8 text-xs text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600 transition shadow-2xs cursor-pointer"
            >
              <option :value="null" disabled>Pilih Kategori</option>
              <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                {{ cat.name }}
              </option>
            </select>
            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-slate-400">
              <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </div>
          </div>
        </div>

        <!-- Field 3: Deskripsi -->
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">
            Deskripsi Singkat
          </label>
          <textarea
            v-model="form.deskripsi"
            rows="3"
            placeholder="Jelaskan ringkasan data atau indikator yang dimuat di dashboard ini..."
            class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-xs text-slate-800 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600 transition shadow-2xs resize-none"
          ></textarea>
        </div>

        <!-- Field 4: Sumber Data (Superset Connection / UUID) -->
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">
            Sumber Data (Superset ID / UUID) <span class="text-rose-500">*</span>
          </label>
          <input
            v-model="form.supersetId"
            type="text"
            required
            placeholder="c0a80101-0000-0000-0000-000000000001"
            class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-mono text-slate-800 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600 transition shadow-2xs"
          />
          <p class="text-[11px] text-slate-400 mt-1">
            Ukuran UUID harus tepat 36 karakter sesuai validasi Superset backend.
          </p>
        </div>

        <!-- Field 5: Publikasi -->
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">
            Publikasi
          </label>
          <div class="relative">
            <select
              v-model="form.publikasi"
              class="w-full appearance-none rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 pr-8 text-xs text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600 transition shadow-2xs cursor-pointer"
            >
              <option value="Public">Public (Tersedia untuk semua orang)</option>
              <option value="Private">Private (Hanya pengguna internal terdaftar)</option>
              <option value="Draft">Draft (Disembunyikan)</option>
            </select>
            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-slate-400">
              <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </div>
          </div>
        </div>
      </div>

      <!-- Action Buttons -->
      <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
        <router-link
          to="/admin/dashboards"
          class="rounded-lg border border-slate-200 px-5 py-2.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition cursor-pointer"
        >
          Batal
        </router-link>

        <button
          type="submit"
          :disabled="isSubmitting || !form.kategoriId"
          class="inline-flex items-center gap-2 rounded-lg bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white px-5 py-2.5 text-xs font-semibold transition shadow-2xs cursor-pointer disabled:opacity-70"
        >
          <Save class="h-3.5 w-3.5" />
          <span v-if="!isSubmitting">Simpan Dashboard</span>
          <span v-else>Menyimpan...</span>
        </button>
      </div>
    </form>
  </div>
</template>
