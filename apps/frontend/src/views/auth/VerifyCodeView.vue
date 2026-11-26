<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { ArrowLeft, Mail, ShieldCheck } from 'lucide-vue-next'
import logoUrl from '@/assets/logo.svg'
import { authService } from '@/services/authService'

const router = useRouter()

const userEmail = ref('')
const digits = ref(['', '', '', '', '', '', '', '', '']) // 9 digits matching Figma
const inputRefs = ref<HTMLInputElement[]>([])

const countdown = ref(59)
let timer: any = null

const isLoading = ref(false)
const errorMessage = ref('')

onMounted(() => {
  const saved = sessionStorage.getItem('reset_email')
  const resetId = sessionStorage.getItem('reset_id')
  if (!saved || !resetId) {
    router.replace('/forgot-password')
    return
  }

  userEmail.value = saved
  startCountdown()

  setTimeout(() => {
    inputRefs.value[0]?.focus()
  }, 100)
})

onUnmounted(() => {
  if (timer) clearInterval(timer)
})

function startCountdown() {
  countdown.value = 59
  if (timer) clearInterval(timer)
  timer = setInterval(() => {
    if (countdown.value > 0) {
      countdown.value--
    } else {
      clearInterval(timer)
    }
  }, 1000)
}

function handleInput(index: number, event: Event) {
  const target = event.target as HTMLInputElement
  const val = target.value.replace(/\D/g, '')

  digits.value[index] = val ? val[val.length - 1] : ''

  if (val && index < digits.value.length - 1) {
    inputRefs.value[index + 1]?.focus()
  }
}

function handleKeyDown(index: number, event: KeyboardEvent) {
  if (event.key === 'Backspace' && !digits.value[index] && index > 0) {
    inputRefs.value[index - 1]?.focus()
  }
}

function handlePaste(event: ClipboardEvent) {
  event.preventDefault()
  const pasted = event.clipboardData?.getData('text') || ''
  const cleanNumbers = pasted.replace(/\D/g, '').slice(0, 9).split('')

  cleanNumbers.forEach((char, idx) => {
    if (idx < digits.value.length) {
      digits.value[idx] = char
    }
  })

  const nextFocusIndex = Math.min(cleanNumbers.length, digits.value.length - 1)
  inputRefs.value[nextFocusIndex]?.focus()
}

async function handleResend() {
  if (countdown.value > 0) return
  if (!userEmail.value) {
    router.replace('/forgot-password')
    return
  }
  errorMessage.value = ''

  try {
    const resetId = sessionStorage.getItem('reset_id') || undefined
    const res = await authService.requestReset({ email: userEmail.value, id: resetId })
    if (res && res.token) {
      sessionStorage.setItem('reset_id', res.token)
      startCountdown()
    } else {
      errorMessage.value = 'Gagal mengirim ulang kode verifikasi.'
    }
  } catch (error: any) {
    errorMessage.value =
      error.response?.data?.message || 'Gagal mengirim ulang kode verifikasi. Silakan coba lagi.'
  }
}

async function handleVerify() {
  errorMessage.value = ''
  const code = digits.value.join('')

  if (code.length < 9) {
    errorMessage.value = 'Kode verifikasi salah atau kedaluwarsa.'
    return
  }

  const resetId = sessionStorage.getItem('reset_id')
  if (!resetId) {
    errorMessage.value = 'Sesi verifikasi tidak ditemukan atau telah kedaluwarsa.'
    router.replace('/forgot-password')
    return
  }

  isLoading.value = true

  try {
    const res = await authService.validateReset({ id: resetId, code })
    if (!res || !res.token) {
      errorMessage.value = 'Token verifikasi tidak valid.'
      return
    }
    sessionStorage.setItem('reset_token', res.token)
    sessionStorage.setItem('reset_code_verified', 'true')
    router.push('/reset-password')
  } catch (error: any) {
    errorMessage.value =
      error.response?.data?.message || 'Kode verifikasi salah atau kedaluwarsa.'
  } finally {
    isLoading.value = false
  }
}
</script>

<template>
  <div class="min-h-screen bg-[#f8fafc] flex flex-col items-center justify-center p-4 selection:bg-blue-100 font-sans">
    <!-- Auth Card (Exact Figma 1:940 / 1:2330: 440px standalone centered card) -->
    <div class="w-full max-w-[440px] bg-white rounded-[12px] border border-[#e2e8f0] shadow-[0_4px_16px_rgba(0,0,0,0.05)] p-8 sm:p-10 transition-all">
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
          <div class="h-[3px] rounded-full bg-[#e2e8f0]"></div>
          <p class="text-[12px] font-medium text-[#64748b] mt-2">3. Password baru</p>
        </div>
      </div>

      <!-- Step Symbol Badge -->
      <div class="size-[52px] rounded-[12px] bg-[#eaf0ff] flex items-center justify-center text-[#2952cc] mb-5">
        <Mail class="size-[24px] stroke-[1.75]" />
      </div>

      <!-- Form Introduction -->
      <div>
        <h1 class="text-[24px] font-bold text-[#0f172a] leading-[32px] tracking-tight">Masukkan kode verifikasi</h1>
        <p class="text-[14px] text-[#475569] mt-1.5 leading-[22px]">
          Kode 9 digit telah dikirimkan ke <span class="font-semibold text-[#0f172a]">{{ userEmail }}</span>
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

      <!-- Code Digits Input Grid -->
      <form @submit.prevent="handleVerify" class="mt-6 space-y-[20px]">
        <div>
          <label class="block text-[14px] font-medium text-[#0f172a] mb-2">
            Kode 9 digit
          </label>
          <div class="grid grid-cols-9 gap-1.5 sm:gap-2" @paste="handlePaste">
            <input
              v-for="(_, index) in digits"
              :key="index"
              :ref="(el) => (inputRefs[index] = el as HTMLInputElement)"
              v-model="digits[index]"
              type="text"
              inputmode="numeric"
              maxlength="1"
              :class="[
                'w-full aspect-square text-center font-semibold text-base sm:text-lg rounded-[8px] border outline-none transition',
                errorMessage
                  ? 'border-red-300 focus:border-red-500 bg-red-50/20 text-red-900'
                  : 'border-[#e2e8f0] focus:border-[#2952cc] text-[#0f172a] bg-white',
              ]"
              @input="handleInput(index, $event)"
              @keydown="handleKeyDown(index, $event)"
            />
          </div>
        </div>

        <!-- Tombol Verifikasi -->
        <button
          type="submit"
          :disabled="isLoading"
          class="w-full h-[48px] rounded-[8px] bg-[#2952cc] hover:bg-[#1d449e] active:bg-[#183884] text-white text-[14px] font-medium transition shadow-xs cursor-pointer disabled:opacity-70 flex items-center justify-center"
        >
          <span v-if="!isLoading">Verifikasi</span>
          <span v-else>Memverifikasi...</span>
        </button>

        <!-- Resend Code Timer / Button -->
        <div class="text-center text-[13px] text-[#64748b]">
          <span v-if="countdown > 0">
            Kirim ulang kode dalam <span class="font-semibold text-[#0f172a]">{{ countdown }} detik</span>
          </span>
          <button
            v-else
            type="button"
            @click="handleResend"
            class="text-[#2952cc] hover:underline font-medium cursor-pointer"
          >
            Kirim ulang kode
          </button>
        </div>

        <!-- Link Kembali -->
        <div class="text-center pt-1">
          <router-link
            to="/forgot-password"
            class="inline-flex items-center gap-1.5 text-[14px] text-[#2952cc] hover:underline font-medium"
          >
            <ArrowLeft class="size-[16px]" />
            <span>Kembali ke ubah email</span>
          </router-link>
        </div>
      </form>
    </div>

    <!-- Security Footer -->
    <div class="mt-6 flex items-center justify-center gap-2 text-[12px] text-[#64748b]">
      <ShieldCheck class="size-[16px] text-[#64748b] shrink-0" />
      <span>Pemulihan akun yang aman dan terlindungi</span>
    </div>
  </div>
</template>
