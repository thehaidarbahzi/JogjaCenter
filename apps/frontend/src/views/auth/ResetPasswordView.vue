<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { Eye, EyeOff, Check, ArrowLeft, CheckCircle2, Lock, ShieldCheck } from 'lucide-vue-next'
import logoUrl from '@/assets/logo.svg'
import { authService } from '@/services/authService'

const router = useRouter()

onMounted(() => {
  const resetId = sessionStorage.getItem('reset_id')
  const resetToken = sessionStorage.getItem('reset_token')
  const resetVerified = sessionStorage.getItem('reset_code_verified')
  if (!resetId || !resetToken || resetVerified !== 'true') {
    router.replace('/forgot-password')
  }
})

const password = ref('')
const confirmPassword = ref('')
const showPassword = ref(false)
const showConfirmPassword = ref(false)

const isLoading = ref(false)
const errorMessage = ref('')
const isSuccess = ref(false)

// Criteria checks matching Figma 1:825 / 1:2283
const hasMinLength = computed(() => password.value.length >= 8)
const hasCombinedCaseAndNumber = computed(() => {
  const hasUpper = /[A-Z]/.test(password.value)
  const hasLower = /[a-z]/.test(password.value)
  const hasNum = /[0-9]/.test(password.value)
  return hasUpper && hasLower && hasNum
})

const passwordMismatch = computed(() => {
  return confirmPassword.value.length > 0 && password.value !== confirmPassword.value
})

const isFormValid = computed(() => {
  return (
    hasMinLength.value &&
    hasCombinedCaseAndNumber.value &&
    password.value === confirmPassword.value &&
    confirmPassword.value.length > 0
  )
})

async function handleResetPassword() {
  errorMessage.value = ''

  if (!hasMinLength.value || !hasCombinedCaseAndNumber.value) {
    errorMessage.value =
      'Password minimal 8 karakter dan harus mengandung huruf besar, huruf kecil, serta angka.'
    return
  }

  if (password.value !== confirmPassword.value) {
    return
  }

  const resetId = sessionStorage.getItem('reset_id')
  const resetToken = sessionStorage.getItem('reset_token')
  if (!resetId || !resetToken) {
    errorMessage.value = 'Sesi reset password tidak valid atau telah kedaluwarsa.'
    router.replace('/forgot-password')
    return
  }

  isLoading.value = true

  try {
    await authService.resetPassword({
      id: resetId,
      password: password.value,
      bearerToken: resetToken,
    })
    isLoading.value = false
    isSuccess.value = true

    sessionStorage.removeItem('reset_id')
    sessionStorage.removeItem('reset_token')
    sessionStorage.removeItem('reset_email')
    sessionStorage.removeItem('reset_code_verified')
  } catch (error: any) {
    isLoading.value = false
    const errors = error.response?.data?.errors
    if (errors && typeof errors === 'object') {
      const firstError = Object.values(errors).flat()[0]
      if (typeof firstError === 'string' && firstError) {
        errorMessage.value = firstError
        return
      }
    }
    errorMessage.value =
      error.response?.data?.message || 'Gagal mengubah password. Permintaan mungkin kedaluwarsa.'
  }
}
</script>

<template>
  <div class="min-h-screen bg-[#f8fafc] flex flex-col items-center justify-center p-4 selection:bg-blue-100 font-sans">
    <!-- Auth Card (Exact Figma 1:795 / 1:2253: 440px standalone centered card) -->
    <div class="w-full max-w-[440px] bg-white rounded-[12px] border border-[#e2e8f0] shadow-[0_4px_16px_rgba(0,0,0,0.05)] p-8 sm:p-10 transition-all">
      <!-- Success State Modal/Card -->
      <div v-if="isSuccess" class="space-y-5 text-center py-4">
        <div class="size-14 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto border border-emerald-200">
          <CheckCircle2 class="size-8" />
        </div>

        <div>
          <h1 class="text-[24px] font-bold text-[#0f172a] tracking-tight">Password Berhasil Diperbarui</h1>
          <p class="text-[14px] text-[#475569] mt-2 leading-relaxed max-w-sm mx-auto">
            Password akun Anda telah berhasil diubah. Silakan masuk kembali menggunakan password baru Anda.
          </p>
        </div>

        <router-link
          to="/login"
          class="inline-flex items-center justify-center w-full h-[48px] bg-[#2952cc] hover:bg-[#1d449e] text-white rounded-[8px] text-[14px] font-medium transition shadow-xs cursor-pointer"
        >
          Masuk ke akun
        </router-link>
      </div>

      <!-- Normal / Form State (Steps 1, 2, 3) -->
      <div v-else>
        <!-- Top Brand Logo -->
        <div class="flex justify-center mb-6">
          <router-link to="/" class="inline-block select-none">
            <img :src="logoUrl" alt="Jogja Center" class="h-10 w-10 object-contain" />
          </router-link>
        </div>

        <!-- Reset Progress Stepper -->
        <div class="grid grid-cols-3 gap-3 mb-6">
          <div>
            <div class="h-[3px] rounded-full bg-[#2952cc]"></div>
            <p class="text-[12px] font-semibold text-[#2952cc] mt-2">1. Email</p>
          </div>
          <div>
            <div class="h-[3px] rounded-full bg-[#2952cc]"></div>
            <p class="text-[12px] font-semibold text-[#2952cc] mt-2">2. Verifikasi</p>
          </div>
          <div>
            <div class="h-[3px] rounded-full bg-[#2952cc]"></div>
            <p class="text-[12px] font-semibold text-[#2952cc] mt-2">3. Password baru</p>
          </div>
        </div>

        <!-- Step Symbol Badge -->
        <div class="size-[52px] rounded-[12px] bg-[#eaf0ff] flex items-center justify-center text-[#2952cc] mb-5">
          <Lock class="size-[24px] stroke-[1.75]" />
        </div>

        <!-- Form Introduction -->
        <div>
          <h1 class="text-[24px] font-bold text-[#0f172a] leading-[32px] tracking-tight">Buat password baru</h1>
          <p class="text-[14px] text-[#475569] mt-1.5 leading-[22px]">
            Buat password yang kuat dan aman untuk melindungi akun Anda.
          </p>
        </div>

        <!-- Error Banner -->
        <transition
          enter-active-class="transition duration-200 ease-out"
          enter-from-class="opacity-0 -translate-y-1"
          enter-to-class="opacity-100 translate-y-0"
        >
          <div
            v-if="errorMessage"
            class="flex items-start gap-2.5 p-3 rounded-lg bg-[#fff3f0] border border-[#ffc4bc] text-[#d33027] text-xs font-medium mt-4"
          >
            <div class="size-5 rounded-full bg-[#d33027] text-white flex items-center justify-center font-bold text-xs shrink-0 select-none mt-0.5">
              !
            </div>
            <span class="leading-relaxed">{{ errorMessage }}</span>
          </div>
        </transition>

        <!-- Form Section -->
        <form @submit.prevent="handleResetPassword" class="mt-5 space-y-[16px]">
          <!-- Password Input -->
          <div class="space-y-[4px]">
            <label class="block text-[14px] font-medium leading-[20px] text-[#0f172a]">
              Password baru
            </label>
            <div class="relative">
              <input
                v-model="password"
                :type="showPassword ? 'text' : 'password'"
                required
                placeholder="Minimal 8 karakter"
                :class="[
                  'w-full h-[48px] px-[16px] pr-[44px] rounded-[8px] border text-[14px] outline-none transition bg-white shadow-xs',
                  errorMessage
                    ? 'border-red-300 focus:border-red-500 bg-red-50/20'
                    : 'border-[#e2e8f0] focus:border-[#2952cc] text-[#0f172a] placeholder:text-[#64748b]',
                ]"
              />
              <button
                type="button"
                @click="showPassword = !showPassword"
                class="absolute right-[14px] top-1/2 -translate-y-1/2 text-[#64748b] hover:text-[#0f172a] transition cursor-pointer"
              >
                <EyeOff v-if="showPassword" class="size-[20px]" />
                <Eye v-else class="size-[20px]" />
              </button>
            </div>
          </div>

          <!-- Password Checklist Criteria (Exact Figma 1:825) -->
          <div class="p-3 bg-slate-50/80 rounded-[8px] border border-[#e2e8f0] space-y-2 text-[12px]">
            <div class="flex items-center gap-2">
              <div
                :class="[
                  'size-4 rounded-full flex items-center justify-center text-[10px] transition',
                  hasMinLength ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-400',
                ]"
              >
                <Check class="size-2.5 stroke-[3]" />
              </div>
              <span :class="hasMinLength ? 'text-[#0f172a] font-medium' : 'text-[#64748b]'">
                Minimal 8 karakter
              </span>
            </div>

            <div class="flex items-center gap-2">
              <div
                :class="[
                  'size-4 rounded-full flex items-center justify-center text-[10px] transition',
                  hasCombinedCaseAndNumber ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-400',
                ]"
              >
                <Check class="size-2.5 stroke-[3]" />
              </div>
              <span :class="hasCombinedCaseAndNumber ? 'text-[#0f172a] font-medium' : 'text-[#64748b]'">
                Kombinasi huruf besar, kecil, dan angka
              </span>
            </div>
          </div>

          <!-- Confirm Password Input -->
          <div class="space-y-[4px]">
            <label class="block text-[14px] font-medium leading-[20px] text-[#0f172a]">
              Konfirmasi password baru
            </label>
            <div class="relative">
              <input
                v-model="confirmPassword"
                :type="showConfirmPassword ? 'text' : 'password'"
                required
                placeholder="Ketik ulang password baru"
                :class="[
                  'w-full h-[48px] px-[16px] pr-[44px] rounded-[8px] border text-[14px] outline-none transition bg-white shadow-xs',
                  passwordMismatch
                    ? 'border-red-300 focus:border-red-500 bg-red-50/20'
                    : 'border-[#e2e8f0] focus:border-[#2952cc] text-[#0f172a] placeholder:text-[#64748b]',
                ]"
              />
              <button
                type="button"
                @click="showConfirmPassword = !showConfirmPassword"
                class="absolute right-[14px] top-1/2 -translate-y-1/2 text-[#64748b] hover:text-[#0f172a] transition cursor-pointer"
              >
                <EyeOff v-if="showConfirmPassword" class="size-[20px]" />
                <Eye v-else class="size-[20px]" />
              </button>
            </div>
            <p v-if="passwordMismatch" class="text-[12px] text-rose-500 mt-1 font-medium">
              Password tidak sama.
            </p>
          </div>

          <!-- Submit Button -->
          <button
            type="submit"
            :disabled="isLoading || !isFormValid"
            class="w-full h-[48px] rounded-[8px] bg-[#2952cc] hover:bg-[#1d449e] active:bg-[#183884] text-white text-[14px] font-medium transition shadow-xs cursor-pointer disabled:opacity-50 mt-6 flex items-center justify-center"
          >
            <span v-if="!isLoading">Simpan kata sandi</span>
            <span v-else>Menyimpan...</span>
          </button>

          <!-- Back to Login -->
          <div class="text-center pt-2">
            <router-link
              to="/login"
              class="inline-flex items-center gap-1.5 text-[14px] text-[#2952cc] hover:underline font-medium"
            >
              <ArrowLeft class="size-[16px]" />
              <span>Kembali ke masuk</span>
            </router-link>
          </div>
        </form>
      </div>
    </div>

    <!-- Security Footer -->
    <div class="mt-6 flex items-center justify-center gap-2 text-[12px] text-[#64748b]">
      <ShieldCheck class="size-[16px] text-[#64748b] shrink-0" />
      <span>Pemulihan akun yang aman dan terlindungi</span>
    </div>
  </div>
</template>
