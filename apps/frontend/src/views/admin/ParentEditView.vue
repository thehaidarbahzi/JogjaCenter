<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import BaseSelect from '@/components/common/BaseSelect.vue'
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
  if (!form.value.name.trim()) {
    errorMessage.value = 'Nama kategori wajib diisi.'
    return
  }
  if (!form.value.publication) {
    errorMessage.value = 'Status publikasi wajib dipilih.'
    return
  }
  if (form.value.description.length > 1000) {
    errorMessage.value = 'Deskripsi kategori maksimal 1000 karakter.'
    return
  }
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
    <!-- Header & Breadcrumbs (Kelola Kategori / <Nama>) -->
    <div class="flex flex-col gap-[4px] items-start w-full">
      <nav class="text-[12px] leading-[18px] font-normal flex items-center gap-[6px]">
        <router-link to="/admin/parents" class="text-[#2952cc] hover:underline">Kelola Kategori</router-link>
        <span class="text-[#2952cc]">/</span>
        <span class="text-[#2952cc]">{{ form.name || 'Edit' }}</span>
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
          Nama
        </label>
        <input
          v-model="form.name"
          type="text"
          required
          maxlength="100"
          placeholder="Masukkan nama kategori"
          class="w-full h-[48px] rounded-[8px] border border-[#e2e8f0] bg-white px-[16px] text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#64748b] focus:border-[#2952cc] focus:outline-none transition shadow-xs"
        />
      </div>

      <!-- Deskripsi -->
      <div class="flex flex-col gap-[6px] items-start w-full">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
          Deskripsi
        </label>
        <textarea
          v-model="form.description"
          rows="4"
          placeholder="Masukkan deskripsi ringkasan kategori"
          :class="[
            'w-full rounded-[8px] border bg-white p-[16px] text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#64748b] focus:outline-none transition shadow-xs resize-none',
            form.description.length > 1000 ? 'border-[#d33027] focus:border-[#d33027]' : 'border-[#e2e8f0] focus:border-[#2952cc]',
          ]"
        ></textarea>
        <p v-if="form.description.length > 1000" class="text-[12px] leading-[18px] text-[#d33027]">
          Deskripsi kategori maksimal 1000 karakter ({{ form.description.length }}/1000).
        </p>
        <p v-else class="text-[12px] leading-[18px] text-[#64748b]">
          Maksimal 1000 karakter untuk ringkasan kategori ({{ form.description.length }}/1000).
        </p>
      </div>

      <!-- Publikasi (Dropdown Select) -->
      <div class="flex flex-col gap-[6px] items-start w-full">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
          Publikasi
        </label>
        <BaseSelect
          v-model="form.publication"
          aria-label="Publikasi"
          placeholder="Pilih publikasi"
          :error="Boolean(errorMessage && !form.publication)"
          :options="['Public', 'Private', 'Draft']"
        />
      </div>

      <!-- Action Buttons -->
      <div class="flex items-center justify-end gap-[12px] pt-[4px] w-full">
        <button
          type="button"
          @click="handleBack"
          class="h-[48px] w-full sm:w-[136px] rounded-[8px] bg-[#d33027] hover:bg-red-700 active:bg-red-800 text-white font-medium text-[14px] leading-[20px] transition cursor-pointer shadow-xs flex items-center justify-center"
        >
          Batal
        </button>
        <button
          type="submit"
          :disabled="isLoading"
          class="h-[48px] w-full sm:w-[184px] bg-[#2952cc] hover:bg-blue-700 active:bg-blue-800 disabled:opacity-50 text-white rounded-[8px] font-medium text-[14px] leading-[20px] shadow-xs transition cursor-pointer flex items-center justify-center"
        >
          <span v-if="isLoading">Menyimpan...</span>
          <span v-else>Simpan Perubahan</span>
        </button>
      </div>
    </form>
  </div>
</template>
