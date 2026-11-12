<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { ArrowLeft, KeyRound, ShieldCheck } from 'lucide-vue-next'
import logoUrl from '@/assets/logo.svg'
import { authService } from '@/services/authService'

const router = useRouter()

const email = ref('')
const isLoading = ref(false)
const errorMessage = ref('')

async function handleRequestReset() {
  errorMessage.value = ''

  if (!email.value.trim()) {
    errorMessage.value = 'Silakan masukkan alamat email yang terdaftar.'
    return
  }

  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
    errorMessage.value = 'Format email tidak valid.'
    return
  }

  isLoading.value = true

  try {
    const res = await authService.requestReset({ email: email.value })
    if (res && res.token) {
      sessionStorage.setItem('reset_id', res.token)
    }
    if (res && (res as any).code) {
      sessionStorage.setItem('debug_reset_code', String((res as any).code))
    }
    sessionStorage.setItem('reset_email', email.value)
    router.push('/verify-code')
  } catch (error: any) {
    if (error.response?.data?.message) {
      errorMessage.value = error.response.data.message
    } else {
      errorMessage.value = 'Email tidak terdaftar atau gagal menghubungi server.'
    }
  } finally {
    isLoading.value = false
  }
}
</script>

<template>
  <div class="min-h-screen bg-[#f8fafc] flex flex-col items-center justify-center p-4 selection:bg-blue-100 font-sans">
    <!-- Auth Card (Exact Figma 1:1083 / 1:2440: 440px standalone centered card) -->
    <div class="w-full max-w-[440px] bg-white rounded-[12px] border border-[#e2e8f0] shadow-[0_4px_16px_rgba(0,0,0,0.05)] p-8 sm:p-10 transition-all">
      <!-- Top Brand Logo -->
      <div class="flex justify-center mb-6">
        <router-link to="/" class="inline-block select-none">
          <img :src="logoUrl" alt="Jogja Center" class="h-10 w-10 object-contain" />
        </router-link>
      </div>

      <!-- Reset Progress Stepper (Exact Figma) -->
      <div class="grid grid-cols-3 gap-3 mb-6">
        <div>
          <div class="h-[3px] rounded-full bg-[#2952cc]"></div>
          <p class="text-[12px] font-semibold text-[#2952cc] mt-2">1. Email</p>
        </div>
        <div>
          <div class="h-[3px] rounded-full bg-[#e2e8f0]"></div>
          <p class="text-[12px] font-medium text-[#64748b] mt-2">2. Verifikasi</p>
        </div>
        <div>
          <div class="h-[3px] rounded-full bg-[#e2e8f0]"></div>
          <p class="text-[12px] font-medium text-[#64748b] mt-2">3. Password baru</p>
        </div>
      </div>

      <!-- Step Symbol Badge -->
      <div class="size-[52px] rounded-[12px] bg-[#eaf0ff] flex items-center justify-center text-[#2952cc] mb-5">
        <KeyRound class="size-[24px] stroke-[1.75]" />
      </div>

      <!-- Form Introduction -->
      <div>
        <h1 class="text-[24px] font-bold text-[#0f172a] leading-[32px] tracking-tight">Lupa password?</h1>
        <p class="text-[14px] text-[#475569] mt-1.5 leading-[22px]">
          Masukkan email yang terdaftar untuk menerima kode verifikasi.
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
          class="flex items-center gap-2.5 p-3 rounded-lg bg-[#fff3f0] border border-[#ffc4bc] text-[#d33027] text-xs font-medium mt-4"
        >
          <div class="size-5 rounded-full bg-[#d33027] text-white flex items-center justify-center font-bold text-xs shrink-0 select-none">
            !
          </div>
          <span>{{ errorMessage }}</span>
        </div>
      </transition>

      <!-- Form Section -->
      <form @submit.prevent="handleRequestReset" class="mt-5 space-y-[16px]">
        <!-- Input Alamat Email -->
        <div class="space-y-[4px]">
          <label class="block text-[14px] font-medium leading-[20px] text-[#0f172a]">
            Alamat email
          </label>
          <input
            v-model="email"
            type="email"
            required
            placeholder="nama@email.com"
            :class="[
              'w-full h-[48px] px-[16px] rounded-[8px] border text-[14px] outline-none transition bg-white shadow-xs',
              errorMessage
                ? 'border-red-300 focus:border-red-500 bg-red-50/20'
                : 'border-[#e2e8f0] focus:border-[#2952cc] text-[#0f172a] placeholder:text-[#64748b]',
            ]"
          />
          <p class="text-[12px] text-[#64748b] mt-1.5 leading-[18px]">
            Kami akan mengirimkan kode verifikasi ke email Anda untuk memastikan akun ini milik Anda.
          </p>
        </div>

        <!-- Tombol Kirim Kode Verifikasi -->
        <button
          type="submit"
          :disabled="isLoading"
          class="w-full h-[48px] rounded-[8px] bg-[#2952cc] hover:bg-[#1d449e] active:bg-[#183884] text-white text-[14px] font-medium transition shadow-xs cursor-pointer disabled:opacity-70 mt-6 flex items-center justify-center"
        >
          <span v-if="!isLoading">Kirim kode verifikasi</span>
          <span v-else>Mengirim...</span>
        </button>

        <!-- Link Kembali ke Masuk -->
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

    <!-- Security Footer -->
    <div class="mt-6 flex items-center justify-center gap-2 text-[12px] text-[#64748b]">
      <ShieldCheck class="size-[16px] text-[#64748b] shrink-0" />
      <span>Pemulihan akun yang aman dan terlindungi</span>
    </div>
  </div>
</template>
