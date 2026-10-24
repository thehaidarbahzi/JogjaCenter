<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { ArrowLeft, ChevronDown } from 'lucide-vue-next'
import { menuService, type VisibilityType } from '@/services/menuService'

const router = useRouter()

const form = ref({
  name: '',
  description: '',
  publication: 'Public' as 'Public' | 'Private' | 'Draft',
})

const isLoading = ref(false)
const errorMessage = ref('')

function handleBack() {
  router.push('/admin/parents')
}

async function handleSave() {
  if (!form.value.name.trim()) return
  isLoading.value = true
  errorMessage.value = ''

  const visibilityMap: Record<'Public' | 'Private' | 'Draft', VisibilityType> = {
    Public: 'public',
    Private: 'private',
    Draft: 'off',
  }

  try {
    await menuService.create({
      name: form.value.name.trim(),
      description: form.value.description.trim(),
      visibility: visibilityMap[form.value.publication] || 'public',
    })
    router.push('/admin/parents')
  } catch (err: any) {
    console.error('Gagal membuat kategori:', err)
    errorMessage.value = err.response?.data?.message || 'Gagal menyimpan kategori ke server.'
  } finally {
    isLoading.value = false
  }
}
</script>

<template>
  <div class="space-y-6 max-w-4xl mx-auto selection:bg-blue-100 font-sans">
    <!-- Header & Breadcrumbs (Figma: Kelola Kategori / Baru) -->
    <div class="flex items-center justify-between">
      <div>
        <nav class="text-xs text-blue-600 font-medium mb-1">
          <router-link to="/admin/parents" class="hover:underline">Kelola Kategori</router-link>
          <span class="text-slate-400 mx-1.5">/</span>
          <span class="text-slate-600">Baru</span>
        </nav>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Tambah Kategori</h1>
        <p class="text-xs text-slate-500 mt-1">
          Lengkapi nama, deskripsi, dan status kategori untuk pengelompokan dashboard.
        </p>
      </div>

      <button
        type="button"
        @click="handleBack"
        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition cursor-pointer"
      >
        <ArrowLeft class="h-3.5 w-3.5" />
        <span>Kembali</span>
      </button>
    </div>

    <!-- Error Alert -->
    <div v-if="errorMessage" class="p-3 bg-rose-50 border border-rose-200 rounded-lg text-xs text-rose-700">
      {{ errorMessage }}
    </div>

    <!-- Form Container (Exact Figma 1:7439) -->
    <form @submit.prevent="handleSave" class="bg-white rounded-xl border border-slate-200 p-6 sm:p-8 shadow-2xs space-y-5">
      <!-- Nama -->
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama</label>
        <input
          v-model="form.name"
          type="text"
          required
          placeholder="Masukkan nama kategori"
          class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600 transition shadow-2xs"
        />
      </div>

      <!-- Deskripsi -->
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Deskripsi</label>
        <textarea
          v-model="form.description"
          rows="3"
          required
          placeholder="Tulis deskripsi singkat mengenai kategori ini"
          class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600 transition shadow-2xs resize-none"
        ></textarea>
      </div>

      <!-- Publikasi (Radio Cards as per Figma 1:7439) -->
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-2">Publikasi</label>
        <div class="space-y-2">
          <!-- Public -->
          <label
            class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition"
            :class="form.publication === 'Public' ? 'border-blue-600 bg-blue-50/20' : 'border-slate-200 hover:border-slate-300'"
          >
            <input
              type="radio"
              name="publication"
              value="Public"
              v-model="form.publication"
              class="mt-0.5 text-blue-600 focus:ring-blue-500"
            />
            <div>
              <div class="text-xs font-semibold text-slate-900">Public</div>
              <div class="text-[11px] text-slate-500">Dapat diakses oleh publik dan seluruh pengguna terdaftar</div>
            </div>
          </label>

          <!-- Private -->
          <label
            class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition"
            :class="form.publication === 'Private' ? 'border-blue-600 bg-blue-50/20' : 'border-slate-200 hover:border-slate-300'"
          >
            <input
              type="radio"
              name="publication"
              value="Private"
              v-model="form.publication"
              class="mt-0.5 text-blue-600 focus:ring-blue-500"
            />
            <div>
              <div class="text-xs font-semibold text-slate-900">Private</div>
              <div class="text-[11px] text-slate-500">Hanya dapat diakses oleh pengguna dengan hak akses internal</div>
            </div>
          </label>

          <!-- Draft -->
          <label
            class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition"
            :class="form.publication === 'Draft' ? 'border-blue-600 bg-blue-50/20' : 'border-slate-200 hover:border-slate-300'"
          >
            <input
              type="radio"
              name="publication"
              value="Draft"
              v-model="form.publication"
              class="mt-0.5 text-blue-600 focus:ring-blue-500"
            />
            <div>
              <div class="text-xs font-semibold text-slate-900">Draft</div>
              <div class="text-[11px] text-slate-500">Disembunyikan dari seluruh pengguna hingga dipublikasikan</div>
            </div>
          </label>
        </div>
      </div>

      <!-- Action Buttons -->
      <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
        <button
          type="button"
          @click="handleBack"
          class="px-4 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition cursor-pointer"
        >
          Batal
        </button>
        <button
          type="submit"
          :disabled="isLoading"
          class="px-5 py-2 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 disabled:opacity-50 text-white rounded-lg text-xs font-semibold shadow-xs transition cursor-pointer"
        >
          <span v-if="isLoading">Menyimpan...</span>
          <span v-else>Simpan Kategori</span>
        </button>
      </div>
    </form>
  </div>
</template>
