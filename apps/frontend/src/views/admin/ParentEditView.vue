<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { ChevronDown } from 'lucide-vue-next'
import { menuService, type VisibilityType } from '@/services/menuService'

const router = useRouter()
const route = useRoute()
const categoryId = route.params.id as string

const form = ref({
  name: '',
  description: '',
  publication: '' as '' | 'Public' | 'Private' | 'Draft',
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
      form.value.description = item.description || ''
      form.value.publication =
        item.visibility === 'public' ? 'Public' : item.visibility === 'private' ? 'Private' : 'Draft'
    }
  } catch (err) {
    console.warn('Gagal memuat kategori dari backend:', err)
  }
})

function handleBack() {
  router.push('/admin/parents')
}

async function handleSave() {
  if (!form.value.name.trim() || !form.value.description.trim() || !form.value.publication) return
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
  <div class="flex flex-col gap-[24px] w-full max-w-[1200px] font-sans">
    <!-- Header & Breadcrumbs (Kelola Kategori / Edit) -->
    <div class="flex flex-col gap-[4px] items-start w-full">
      <nav class="text-[12px] leading-[18px] font-normal flex items-center gap-[6px]">
        <router-link to="/admin/parents" class="text-[#2952cc] hover:underline">Kelola Kategori</router-link>
        <span class="text-[#64748b]">/</span>
        <span class="text-[#64748b]">Edit</span>
      </nav>
      <h1 class="font-bold text-[28px] leading-[36px] text-[#0f172a] w-full">
        Edit Kategori
      </h1>
      <p class="font-normal text-[14px] leading-[22px] text-[#64748b] w-full">
        Perbarui nama, deskripsi, dan status kategori. Metadata dikelola otomatis oleh sistem.
      </p>
    </div>

    <!-- Error Alert -->
    <div
      v-if="errorMessage"
      class="p-[14px] bg-rose-50 border border-rose-200 rounded-[8px] text-[13px] text-rose-700"
    >
      {{ errorMessage }}
    </div>

    <!-- Form Container -->
    <form
      @submit.prevent="handleSave"
      class="bg-white rounded-[12px] border border-[#e2e8f0] p-[24px] sm:p-[32px] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] flex flex-col gap-[20px] w-full"
    >
      <!-- Nama -->
      <div class="flex flex-col gap-[6px] items-start w-full">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
          Nama <span class="text-rose-500">*</span>
        </label>
        <input
          v-model="form.name"
          type="text"
          required
          placeholder="Masukkan nama kategori"
          class="w-full h-[48px] rounded-[8px] border border-[#e2e8f0] bg-white px-[16px] text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#64748b] focus:border-[#2952cc] focus:outline-none transition shadow-xs"
        />
      </div>

      <!-- Deskripsi -->
      <div class="flex flex-col gap-[6px] items-start w-full">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
          Deskripsi <span class="text-rose-500">*</span>
        </label>
        <textarea
          v-model="form.description"
          rows="4"
          maxlength="240"
          required
          placeholder="Masukkan deskripsi ringkasan kategori"
          class="w-full rounded-[8px] border border-[#e2e8f0] bg-white p-[16px] text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#64748b] focus:border-[#2952cc] focus:outline-none transition shadow-xs resize-none"
        ></textarea>
        <p class="text-[12px] leading-[18px] text-[#64748b]">
          Maksimal 240 karakter untuk ringkasan kategori.
        </p>
      </div>

      <!-- Publikasi (Dropdown Select) -->
      <div class="flex flex-col gap-[6px] items-start w-full">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
          Publikasi <span class="text-rose-500">*</span>
        </label>
        <div class="relative w-full">
          <select
            v-model="form.publication"
            required
            class="w-full h-[48px] appearance-none rounded-[8px] border border-[#e2e8f0] bg-white px-[16px] pr-[40px] text-[14px] leading-[22px] text-[#0f172a] focus:border-[#2952cc] focus:outline-none transition shadow-xs cursor-pointer invalid:text-[#64748b]"
          >
            <option value="" disabled selected>Pilih publikasi</option>
            <option value="Public">Public</option>
            <option value="Private">Private</option>
            <option value="Draft">Draft</option>
          </select>
          <ChevronDown class="size-[16px] text-[#64748b] absolute right-[16px] top-1/2 -translate-y-1/2 pointer-events-none" />
        </div>
      </div>

      <!-- Action Buttons -->
      <div class="flex items-center justify-end gap-[12px] pt-[20px] border-t border-[#e2e8f0] w-full">
        <button
          type="button"
          @click="handleBack"
          class="h-[44px] px-[20px] rounded-[8px] bg-[#d33027] hover:bg-red-700 active:bg-red-800 text-white font-medium text-[14px] leading-[20px] transition cursor-pointer shadow-xs"
        >
          Batal
        </button>
        <button
          type="submit"
          :disabled="isLoading"
          class="h-[44px] px-[24px] bg-[#2952cc] hover:bg-blue-700 active:bg-blue-800 disabled:opacity-50 text-white rounded-[8px] font-medium text-[14px] leading-[20px] shadow-xs transition cursor-pointer"
        >
          <span v-if="isLoading">Menyimpan...</span>
          <span v-else>Simpan Perubahan</span>
        </button>
      </div>
    </form>
  </div>
</template>
