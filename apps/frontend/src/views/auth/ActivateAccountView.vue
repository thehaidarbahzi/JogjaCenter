<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { Eye, EyeOff, Check, X } from 'lucide-vue-next'
import logoUrl from '@/assets/logo.svg'
import { authService } from '@/services/authService'
import { usePreferencesStore } from '@/stores/preferencesStore'

const router = useRouter()
const route = useRoute()
const preferencesStore = usePreferencesStore()

// View states matching Figma: 'form' (1:2604/1:2616) | 'success' (1:2628) | 'expired' (1:2637)
const flowState = ref<'form' | 'success' | 'expired'>('form')

const form = ref({
  fullName: '',
  username: '',
  password: '',
  confirmPassword: '',
})

const showPassword = ref(false)
const showConfirmPassword = ref(false)
const passwordMismatch = ref(false)
const isLoading = ref(false)
const errorMessage = ref('')

const invitationToken =
  (route.params.id as string) ||
  (route.query.token as string) ||
  (route.query.id as string) ||
  ''

onMounted(async () => {
  if (!invitationToken) {
    flowState.value = 'expired'
    return
  }

  try {
    const res = await authService.validateInvitation(invitationToken)
    if (!res?.valid) {
      flowState.value = 'expired'
    }
  } catch {
    flowState.value = 'expired'
  }
})

async function handleSubmit() {
  passwordMismatch.value = false
  errorMessage.value = ''

  // Validate passwords match (Figma 1:2616: Password tidak sama)
  if (form.value.password !== form.value.confirmPassword) {
    passwordMismatch.value = true
    return
  }

  if (form.value.password.length < 8) {
    errorMessage.value = 'Password minimal harus 8 karakter.'
    return
  }

  const hasUpper = /[A-Z]/.test(form.value.password)
  const hasLower = /[a-z]/.test(form.value.password)
  const hasNum = /[0-9]/.test(form.value.password)
  if (!hasUpper || !hasLower || !hasNum) {
    errorMessage.value = 'Password harus mengandung minimal 1 huruf besar, 1 huruf kecil, dan 1 angka.'
    return
  }

  if (form.value.username.length < 5 || form.value.username.length > 30) {
    errorMessage.value = 'Username harus terdiri dari 5-30 karakter.'
    return
  }

  isLoading.value = true

  try {
    await authService.acceptInvitation({
      id: invitationToken,
      password: form.value.password,
      fullname: form.value.fullName,
      username: form.value.username,
    })

    flowState.value = 'success'
  } catch (error: any) {
    console.error('Activation failed:', error)
    const status = error.response?.status
    const errors = error.response?.data?.errors
    const firstFieldError =
      errors && typeof errors === 'object' ? Object.values(errors).flat()[0] : null
    const msg =
      (typeof firstFieldError === 'string' && firstFieldError) || error.response?.data?.message
    if (status === 404 || status === 410) {
      flowState.value = 'expired'
    } else {
      errorMessage.value = msg || 'Terjadi kesalahan saat mengaktifkan akun. Silakan periksa kembali data Anda.'
    }
  } finally {
    isLoading.value = false
  }
}

function handleGoToLogin() {
  router.push('/login')
}
</script>

<template>
  <div class="min-h-screen bg-[#f8fafc] flex items-center justify-center p-4 selection:bg-blue-100 font-sans">
    <div class="w-full max-w-[440px] bg-white rounded-[12px] shadow-[0_4px_16px_rgba(0,0,0,0.05)] border border-[#e2e8f0] p-8 sm:p-10 transition-all">
      <!-- Logo Jogja Center -->
      <div class="flex justify-center mb-6">
        <router-link to="/" class="inline-block select-none">
          <img
            :src="preferencesStore.identitas.logoUrl || logoUrl"
            :alt="preferencesStore.identitas.appName || 'Jogja Center Logo'"
            class="h-10 w-10 object-contain"
          />
        </router-link>
      </div>

      <!-- ================= 1. FORM STATE (Figma 1:2604 & 1:2616) ================= -->
      <div v-if="flowState === 'form'">
        <div class="mb-6">
          <h1 class="text-[24px] font-bold text-[#0f172a] leading-[32px] tracking-tight">Aktivasi Akun</h1>
          <p class="text-[14px] text-[#475569] mt-1 leading-[22px]">Lengkapi data untuk mengaktifkan akun Anda</p>
        </div>

        <div v-if="errorMessage" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-[8px] text-[13px] text-red-600">
          {{ errorMessage }}
        </div>

        <form @submit.prevent="handleSubmit" class="space-y-4">
          <!-- Nama Lengkap -->
          <div>
            <label class="block text-[14px] font-medium text-[#0f172a] mb-1.5">Nama Lengkap</label>
            <input
              v-model="form.fullName"
              type="text"
              required
              placeholder="Masukkan nama lengkap"
              class="w-full h-[48px] px-3.5 bg-white border border-[#cbd5e1] rounded-[8px] text-[14px] text-[#0f172a] placeholder:text-[#94a3b8] focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc] transition"
            />
          </div>

          <!-- Username -->
          <div>
            <label class="block text-[14px] font-medium text-[#0f172a] mb-1.5">Username</label>
            <input
              v-model="form.username"
              type="text"
              required
              placeholder="5-30 karakter"
              class="w-full h-[48px] px-3.5 bg-white border border-[#cbd5e1] rounded-[8px] text-[14px] text-[#0f172a] placeholder:text-[#94a3b8] focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc] transition"
            />
          </div>

          <!-- Password -->
          <div>
            <label class="block text-[14px] font-medium text-[#0f172a] mb-1.5">Password</label>
            <div class="relative">
              <input
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                required
                placeholder="Minimal 8 karakter"
                class="w-full h-[48px] pl-3.5 pr-10 bg-white border border-[#cbd5e1] rounded-[8px] text-[14px] text-[#0f172a] placeholder:text-[#94a3b8] focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc] transition"
                :class="{ 'border-rose-500 focus:border-rose-500 focus:ring-rose-500': passwordMismatch }"
              />
              <button
                type="button"
                @click="showPassword = !showPassword"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-[#94a3b8] hover:text-[#64748b] transition p-1"
              >
                <EyeOff v-if="showPassword" class="size-4" />
                <Eye v-else class="size-4" />
              </button>
            </div>
            <p class="text-[12px] text-[#64748b] mt-1 leading-[18px]">
              Min. 8 karakter (kombinasi huruf besar, huruf kecil, dan angka)
            </p>
          </div>

          <!-- Konfirmasi Password -->
          <div>
            <label class="block text-[14px] font-medium text-[#0f172a] mb-1.5">Konfirmasi Password</label>
            <div class="relative">
              <input
                v-model="form.confirmPassword"
                :type="showConfirmPassword ? 'text' : 'password'"
                required
                placeholder="Ulangi password"
                class="w-full h-[48px] pl-3.5 pr-10 bg-white border border-[#cbd5e1] rounded-[8px] text-[14px] text-[#0f172a] placeholder:text-[#94a3b8] focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc] transition"
                :class="{ 'border-rose-500 focus:border-rose-500 focus:ring-rose-500': passwordMismatch }"
              />
              <button
                type="button"
                @click="showConfirmPassword = !showConfirmPassword"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-[#94a3b8] hover:text-[#64748b] transition p-1"
              >
                <EyeOff v-if="showConfirmPassword" class="size-4" />
                <Eye v-else class="size-4" />
              </button>
            </div>
            <!-- Figma 1:2616 State: Password tidak sama -->
            <p v-if="passwordMismatch" class="text-[12px] text-rose-500 mt-1 leading-[18px]">
              Password tidak sama
            </p>
          </div>

          <!-- Submit Button -->
          <div class="pt-2">
            <button
              type="submit"
              :disabled="isLoading"
              class="w-full h-[48px] rounded-[8px] text-white font-medium text-[14px] leading-[20px] transition cursor-pointer flex items-center justify-center shadow-xs hover:brightness-110 active:brightness-95 disabled:opacity-50"
              :style="{ backgroundColor: preferencesStore.warna.secondary || '#2952cc' }"
            >
              <span v-if="isLoading" class="flex items-center gap-2">
                <svg class="animate-spin h-4 w-4 text-white" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none" />
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                </svg>
                Mengaktifkan...
              </span>
              <span v-else>Aktifkan Akun</span>
            </button>
          </div>
        </form>
      </div>

      <!-- ================= 2. SUCCESS STATE (Figma 1:2628) ================= -->
      <div v-else-if="flowState === 'success'" class="text-center py-4 space-y-4">
        <!-- Success Check Icon Bubble -->
        <div class="size-14 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto border border-emerald-200">
          <Check class="size-8 stroke-[2.5]" />
        </div>

        <div>
          <h2 class="text-[20px] font-bold text-[#0f172a] tracking-tight">Akun Berhasil Diaktifkan!</h2>
          <p class="text-[14px] text-[#475569] mt-2 leading-relaxed max-w-xs mx-auto">
            Selamat, akun Anda telah aktif dan siap digunakan. Silakan masuk untuk mulai mengakses JogjaCenter.
          </p>
        </div>

        <button
          type="button"
          @click="handleGoToLogin"
          class="w-full h-[48px] rounded-[8px] text-[14px] font-medium text-white transition shadow-xs cursor-pointer flex items-center justify-center hover:brightness-110 active:brightness-95 mt-4"
          :style="{ backgroundColor: preferencesStore.warna.secondary || '#2952cc' }"
        >
          Masuk ke Akun
        </button>
      </div>

      <!-- ================= 3. EXPIRED STATE (Figma 1:2637) ================= -->
      <div v-else-if="flowState === 'expired'" class="text-center py-4 space-y-4">
        <!-- Expired Warning Icon -->
        <div class="size-14 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center mx-auto border border-rose-200">
          <X class="size-8 stroke-[2.5]" />
        </div>

        <div>
          <h2 class="text-[20px] font-bold text-[#0f172a] tracking-tight">Tautan Kedaluwarsa / Tidak Valid</h2>
          <p class="text-[14px] text-[#475569] mt-2 leading-relaxed max-w-xs mx-auto">
            Tautan aktivasi akun sudah tidak berlaku atau sudah pernah digunakan.
          </p>
        </div>

        <div class="space-y-2 mt-4">
          <button
            type="button"
            @click="handleGoToLogin"
            class="w-full h-[48px] rounded-[8px] text-[14px] font-medium text-white transition shadow-xs cursor-pointer flex items-center justify-center hover:brightness-110 active:brightness-95"
            :style="{ backgroundColor: preferencesStore.warna.secondary || '#2952cc' }"
          >
            Kembali ke Halaman Masuk
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
