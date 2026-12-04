<script setup lang="ts">
import { ref, watch, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { Eye, EyeOff, CheckCircle2, Trash2, RefreshCw, AlertCircle } from 'lucide-vue-next'
import ConfirmDeleteModal from '@/components/common/ConfirmDeleteModal.vue'
import { supersetService } from '@/services/supersetService'

const router = useRouter()
const route = useRoute()

const id = route.params.id as string
const host = ref('https://bi.jogjakota.go.id')
const username = ref('svc_jogjacenter_prod')
const password = ref('')
const showPassword = ref(false)

const isTesting = ref(false)
const testStatus = ref<'none' | 'success' | 'failed'>('none')
const successMessage = ref('')
const isSaving = ref(false)
const errorMessage = ref('')

watch([host, username, password], () => {
  if (testStatus.value !== 'none') {
    testStatus.value = 'none'
    successMessage.value = ''
  }
})

function validateSupersetMaxLengths(): string | null {
  if (host.value.trim().length > 255) return 'Host server maksimal 255 karakter.'
  if (username.value.trim().length > 255) return 'Username maksimal 255 karakter.'
  if (password.value.length > 255) return 'Password maksimal 255 karakter.'
  return null
}

onMounted(async () => {
  if (id) {
    try {
      const data = await supersetService.getById(id)
      if (data) {
        host.value = data.host
        username.value = data.username
      }
    } catch {
      // keep fallback
    }
  }
})

async function handleTestConnection() {
  if (!host.value.trim()) {
    errorMessage.value = 'Masukkan Host Server terlebih dahulu.'
    return
  }
  const lenErr = validateSupersetMaxLengths()
  if (lenErr) {
    errorMessage.value = lenErr
    return
  }

  isTesting.value = true
  testStatus.value = 'none'
  errorMessage.value = ''
  successMessage.value = ''

  try {
    const payload: any = {
      host: host.value.trim(),
      username: username.value.trim(),
    }
    if (password.value) {
      payload.password = password.value
    }
    if (id) {
      payload.id = id
    }
    const res = await supersetService.testConnection(payload)
    testStatus.value = 'success'
    successMessage.value = res.message || 'Koneksi berhasil terhubung dengan host server Superset.'
  } catch (err: any) {
    testStatus.value = 'failed'
    errorMessage.value = err.response?.data?.message || 'Gagal terhubung ke host server Superset.'
  } finally {
    isTesting.value = false
  }
}

async function handleSave() {
  if (testStatus.value !== 'success') {
    errorMessage.value = 'Lakukan Test Connection hingga berhasil sebelum menyimpan perubahan.'
    return
  }
  const lenErr = validateSupersetMaxLengths()
  if (lenErr) {
    errorMessage.value = lenErr
    return
  }
  isSaving.value = true
  errorMessage.value = ''

  try {
    const payload: any = {
      id,
      host: host.value,
      username: username.value,
    }
    if (password.value) {
      payload.password = password.value
    }
    await supersetService.update(payload)
    router.push('/admin/superset')
  } catch (err: any) {
    errorMessage.value = err.response?.data?.message || 'Gagal memperbarui koneksi Superset.'
  } finally {
    isSaving.value = false
  }
}

const isDeleteModalOpen = ref(false)
const isDeleting = ref(false)

function handleDelete() {
  isDeleteModalOpen.value = true
}

async function confirmDelete() {
  isDeleting.value = true
  errorMessage.value = ''
  try {
    await supersetService.delete(id)
    isDeleteModalOpen.value = false
    router.push('/admin/superset')
  } catch (err: any) {
    isDeleteModalOpen.value = false
    errorMessage.value = err?.response?.data?.message || 'Gagal menghapus koneksi Superset.'
  } finally {
    isDeleting.value = false
  }
}
</script>

<template>
  <div class="flex flex-col gap-[24px] w-full max-w-[1200px] font-sans">
    <!-- Header & Breadcrumbs (Figma 353:52310: Edit Superset) -->
    <div class="flex flex-col gap-[4px] items-start w-full">
      <nav class="text-[12px] leading-[18px] font-normal flex items-center gap-[6px]">
        <router-link to="/admin/superset" class="text-[#2952cc] hover:underline">Superset</router-link>
        <span class="text-[#64748b] font-normal">/</span>
        <span class="text-[#64748b]">Edit</span>
      </nav>
      <h1 class="font-bold text-[28px] leading-[36px] text-[#0f172a] w-full">
        Edit Superset
      </h1>
      <p class="font-normal text-[14px] leading-[22px] text-[#475569] w-full">
        Perbarui kredensial dan pengaturan sinkronisasi koneksi produksi.
      </p>
    </div>

    <!-- Error Alert (Figma 353:53519) -->
    <div
      v-if="errorMessage"
      class="p-[16px] bg-[#ffece9] border border-[#f5c2bc] rounded-[12px] flex items-center gap-[14px]"
    >
      <div class="size-[36px] rounded-full bg-[#d33027] text-white flex items-center justify-center shrink-0">
        <AlertCircle class="size-[20px]" />
      </div>
      <div class="flex flex-col gap-[2px]">
        <p class="text-[14px] font-semibold leading-[20px] text-[#d33027]">
          Koneksi Superset gagal
        </p>
        <p class="text-[12px] font-normal leading-[18px] text-[#d33027]">
          {{ errorMessage }}
        </p>
      </div>
    </div>

    <!-- Success Alert (Figma 353:53464) -->
    <div
      v-if="testStatus === 'success'"
      class="p-[16px] bg-[#eaf8f2] border border-[#b6e4ce] rounded-[12px] flex items-center gap-[14px]"
    >
      <div class="size-[36px] rounded-full bg-[#15803d] text-white flex items-center justify-center shrink-0">
        <CheckCircle2 class="size-[20px]" />
      </div>
      <div class="flex flex-col gap-[2px]">
        <p class="text-[14px] font-semibold leading-[20px] text-[#15803d]">
          Koneksi Superset berhasil
        </p>
        <p class="text-[12px] font-normal leading-[18px] text-[#15803d]">
          {{ successMessage || 'Host server berhasil terhubung. Anda dapat menyimpan koneksi ini.' }}
        </p>
      </div>
    </div>

    <!-- Form Container -->
    <form @submit.prevent="handleSave" class="flex flex-col gap-[24px] w-full">
      <div class="bg-white rounded-[12px] border border-[#e2e8f0] p-[24px] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] flex flex-col gap-[24px] w-full">
        <!-- Host Server -->
        <div class="flex flex-col gap-[4px] items-start w-full">
          <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
            Host Server
          </label>
          <input
            v-model="host"
            type="text"
            required
            :class="[
              'w-full h-[48px] rounded-[8px] border bg-white px-[16px] text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#64748b] focus:outline-none transition shadow-xs font-mono',
              host.trim().length > 255 ? 'border-[#d33027] focus:border-[#d33027]' : 'border-[#e2e8f0] focus:border-[#2952cc]',
            ]"
          />
          <p v-if="host.trim().length > 255" class="text-[12px] text-[#d33027]">
            Host server maksimal 255 karakter ({{ host.trim().length }}/255).
          </p>
        </div>

        <!-- Username -->
        <div class="flex flex-col gap-[4px] items-start w-full">
          <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
            Username
          </label>
          <input
            v-model="username"
            type="text"
            required
            :class="[
              'w-full h-[48px] rounded-[8px] border bg-white px-[16px] text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#64748b] focus:outline-none transition shadow-xs',
              username.trim().length > 255 ? 'border-[#d33027] focus:border-[#d33027]' : 'border-[#e2e8f0] focus:border-[#2952cc]',
            ]"
          />
          <p v-if="username.trim().length > 255" class="text-[12px] text-[#d33027]">
            Username maksimal 255 karakter ({{ username.trim().length }}/255).
          </p>
        </div>

        <!-- Password -->
        <div class="flex flex-col gap-[4px] items-start w-full">
          <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
            Password (kosongkan jika tidak ingin mengubah)
          </label>
          <div class="relative w-full">
            <input
              v-model="password"
              :type="showPassword ? 'text' : 'password'"
              placeholder="••••••••••••••••••••••"
              :class="[
                'w-full h-[48px] rounded-[8px] border bg-white px-[16px] pr-[44px] text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#64748b] focus:outline-none transition shadow-xs',
                password.length > 255 ? 'border-[#d33027] focus:border-[#d33027]' : 'border-[#e2e8f0] focus:border-[#2952cc]',
              ]"
            />
            <button
              type="button"
              @click="showPassword = !showPassword"
              class="absolute right-[14px] top-1/2 -translate-y-1/2 text-[#64748b] hover:text-[#0f172a] transition cursor-pointer p-1"
              tabindex="-1"
              aria-label="Toggle password visibility"
            >
              <Eye v-if="!showPassword" class="size-[20px]" />
              <EyeOff v-else class="size-[20px]" />
            </button>
          </div>
          <p v-if="password.length > 255" class="text-[12px] text-[#d33027]">
            Password maksimal 255 karakter ({{ password.length }}/255).
          </p>
        </div>
      </div>

      <!-- Description below form card -->
      <p class="font-normal text-[14px] leading-[22px] text-[#475569] w-full">
        Lakukan Test Connection sebelum menyimpan perubahan.
      </p>

      <!-- Form actions -->
      <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4 w-full">
        <!-- Test Connection Button -->
        <button
          type="button"
          @click="handleTestConnection"
          :disabled="isTesting"
          class="h-[48px] w-full sm:w-[184px] rounded-[8px] bg-[#183278] hover:bg-[#12255a] active:bg-[#0d1a3f] text-white font-medium text-[14px] leading-[20px] shadow-xs transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-70"
        >
          <RefreshCw class="size-[16px]" :class="{ 'animate-spin': isTesting }" />
          <span>{{ isTesting ? 'Menguji...' : 'Test Connection' }}</span>
        </button>

        <!-- Save actions (Batal & Simpan Perubahan) -->
        <div class="flex items-center gap-[12px] w-full sm:w-auto justify-end">
          <button
            type="button"
            @click="router.push('/admin/superset')"
            class="h-[48px] flex-1 sm:flex-none sm:w-[132px] rounded-[8px] bg-[#d33027] hover:bg-red-700 active:bg-red-800 text-white font-medium text-[14px] leading-[20px] shadow-xs transition flex items-center justify-center cursor-pointer"
          >
            Batal
          </button>
          <button
            type="submit"
            :disabled="isSaving || testStatus !== 'success'"
            class="h-[48px] flex-1 sm:flex-none sm:w-[184px] rounded-[8px] bg-[#2952cc] hover:bg-blue-700 active:bg-blue-800 text-white font-medium text-[14px] leading-[20px] shadow-xs transition flex items-center justify-center cursor-pointer disabled:bg-[#e2e8f0] disabled:text-[#64748b] disabled:hover:bg-[#e2e8f0] disabled:cursor-not-allowed"
          >
            <span v-if="!isSaving">Simpan Perubahan</span>
            <span v-else>Menyimpan...</span>
          </button>
        </div>
      </div>
    </form>

    <ConfirmDeleteModal
      :is-open="isDeleteModalOpen"
      title="Hapus Koneksi?"
      :message="`Apakah Anda yakin ingin menghapus koneksi &quot;${host}&quot;?`"
      confirm-text="Hapus"
      cancel-text="Batal"
      :is-loading="isDeleting"
      @confirm="confirmDelete"
      @cancel="isDeleteModalOpen = false"
    />
  </div>
</template>
