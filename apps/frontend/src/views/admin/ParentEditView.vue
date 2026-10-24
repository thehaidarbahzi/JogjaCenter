<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { ArrowLeft, ChevronDown } from 'lucide-vue-next'
import { menuService, type VisibilityType } from '@/services/menuService'

const router = useRouter()
const route = useRoute()
const categoryId = route.params.id as string

const form = ref({
  name: 'Ekonomi',
  description: 'Data pertumbuhan ekonomi, inflasi, investasi, dan ketenagakerjaan Kota Yogyakarta.',
  publication: 'Public' as 'Public' | 'Private' | 'Draft',
})

const isLoading = ref(false)
const errorMessage = ref('')

const visibilityMap: Record<'Public' | 'Private' | 'Draft', VisibilityType> = {
  Public: 'public',
  Private: 'private',
  Draft: 'off',
}

onMounted(async () => {
  if (!categoryId) return
  try {
    const item = await menuService.getById(categoryId)
    if (item) {
      form.value.name = item.name
      form.value.description = item.description
      form.value.publication = item.visibility === 'public' ? 'Public' : item.visibility === 'private' ? 'Private' : 'Draft'
    }
  } catch (err) {
    console.warn('Gagal memuat kategori dari backend:', err)
  }
})

function handleBack() {
  router.push('/admin/parents')
}

async function handleSave() {
  isLoading.value = true
  errorMessage.value = ''

  try {
    await menuService.update({
      id: categoryId,
      name: form.value.name.trim(),
      description: form.value.description.trim(),
      visibility: visibilityMap[form.value.publication] || 'public',
    })
    router.push('/admin/parents')
  } catch (err: any) {
    console.error('Gagal memperbarui kategori:', err)
    errorMessage.value = err.response?.data?.message || 'Gagal memperbarui kategori ke server.'
  } finally {
    isLoading.value = false
  }
}
</script>

<template>
  <div class="space-y-6 max-w-4xl mx-auto selection:bg-blue-100 font-sans">
    <!-- Header & Breadcrumbs (Figma: Kelola Kategori / Edit) -->
    <div class="flex items-center justify-between">
      <div>
        <nav class="text-xs text-blue-600 font-medium mb-1">
          <router-link to="/admin/parents" class="hover:underline">Kelola Kategori</router-link>
          <span class="text-slate-400 mx-1.5">/</span>
          <span class="text-slate-600">Edit</span>
        </nav>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Edit Kategori</h1>
        <p class="text-xs text-slate-500 mt-1">
          Perbarui nama, deskripsi, dan status kategori. Metadata dikelola otomatis oleh sistem.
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

    <!-- Form Container (Exact Figma 1:7421) -->
    <form @submit.prevent="handleSave" class="bg-white rounded-xl border border-slate-200 p-6 sm:p-8 shadow-2xs space-y-5">
      <!-- Nama -->
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama</label>
        <input
          v-model="form.name"
          type="text"
          required
          placeholder="Masukkan nama kategori"
          class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-xs text-slate-800 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600 transition shadow-2xs"
        />
      </div>

      <!-- Deskripsi -->
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Deskripsi</label>
        <textarea
          v-model="form.description"
          rows="4"
          maxlength="240"
          required
          placeholder="Masukkan deskripsi ringkasan kategori"
          class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-xs text-slate-800 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600 transition shadow-2xs resize-none"
        ></textarea>
        <p class="text-[11px] text-slate-400 mt-1">
          Maksimal 240 karakter untuk ringkasan kategori.
        </p>
      </div>

      <!-- Publikasi -->
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Publikasi</label>
        <div class="relative">
          <select
            v-model="form.publication"
            class="w-full appearance-none rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 pr-8 text-xs text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-1 focus:ring-blue-600 transition shadow-2xs cursor-pointer"
          >
            <option value="Public">Public</option>
            <option value="Private">Private</option>
            <option value="Draft">Draft</option>
          </select>
          <ChevronDown class="absolute right-3 top-3 h-3.5 w-3.5 text-slate-400 pointer-events-none" />
        </div>
      </div>

      <!-- Action Buttons -->
      <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
        <button
          type="button"
          @click="handleBack"
          class="rounded-lg border border-slate-200 px-5 py-2.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition cursor-pointer"
        >
          Batal
        </button>

        <button
          type="submit"
          :disabled="isLoading"
          class="rounded-lg bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white px-5 py-2.5 text-xs font-semibold transition shadow-2xs cursor-pointer disabled:opacity-70"
        >
          <span v-if="!isLoading">Simpan Perubahan</span>
          <span v-else>Menyimpan...</span>
        </button>
      </div>
    </form>
  </div>
</template>
