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

onMounted(() => {
  if (!invitationToken) {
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
    flowState.value = 'expired'
  } finally {
    isLoading.value = false
  }
}

function handleGoToLogin() {
  router.push('/login')
}

function handleContactAdmin() {
  window.location.href = `mailto:${preferencesStore.footer.email || 'admin@jogjakota.go.id'}`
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

        <form @submit.prevent="handleSubmit" class="space-y-[16px]">
          <!-- Nama Lengkap -->
          <div class="space-y-[4px]">
            <label class="block text-[14px] font-medium leading-[20px] text-[#0f172a]">Nama Lengkap</label>
            <input
              v-model="form.fullName"
              type="text"
              required
              maxlength="100"
              placeholder="Masukkan nama lengkap"
              class="w-full h-[48px] rounded-[8px] border border-[#e2e8f0] px-[16px] text-[14px] outline-none transition focus:border-[#2952cc] placeholder:text-[#64748b] text-[#0f172a]"
            />
          </div>

          <!-- Username -->
          <div class="space-y-[4px]">
            <label class="block text-[14px] font-medium leading-[20px] text-[#0f172a]">Username</label>
            <input
              v-model="form.username"
              type="text"
              required
              minlength="5"
              maxlength="30"
              placeholder="Masukkan username"
              class="w-full h-[48px] rounded-[8px] border border-[#e2e8f0] px-[16px] text-[14px] outline-none transition focus:border-[#2952cc] placeholder:text-[#64748b] text-[#0f172a]"
            />
          </div>

          <!-- Password -->
          <div class="space-y-[4px]">
            <label class="block text-[14px] font-medium leading-[20px] text-[#0f172a]">Password</label>
            <div class="relative">
              <input
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                required
                minlength="8"
                placeholder="Masukkan password"
                class="w-full h-[48px] rounded-[8px] border border-[#e2e8f0] px-[16px] pr-[44px] text-[14px] outline-none transition focus:border-[#2952cc] placeholder:text-[#64748b] text-[#0f172a]"
              />
              <button
                type="button"
                tabindex="-1"
                class="absolute right-[14px] top-1/2 -translate-y-1/2 text-[#64748b] hover:text-[#0f172a] cursor-pointer"
                @click="showPassword = !showPassword"
              >
                <EyeOff v-if="showPassword" class="size-[20px]" />
                <Eye v-else class="size-[20px]" />
              </button>
            </div>
            <p class="text-[12px] text-[#64748b] mt-1 leading-[18px]">
              Minimal 8 karakter
            </p>
          </div>

          <!-- Konfirmasi Password -->
          <div class="space-y-[4px]">
            <label class="block text-[14px] font-medium leading-[20px] text-[#0f172a]">Konfirmasi Password</label>
            <div class="relative">
              <input
                v-model="form.confirmPassword"
                :type="showConfirmPassword ? 'text' : 'password'"
                required
                placeholder="Ulangi password"
                :class="[
                  'w-full h-[48px] rounded-[8px] border px-[16px] pr-[44px] text-[14px] outline-none transition placeholder:text-[#64748b] text-[#0f172a]',
                  passwordMismatch
                    ? 'border-red-500 focus:border-red-500 bg-red-50/20'
                    : 'border-[#e2e8f0] focus:border-[#2952cc]',
                ]"
              />
              <button
                type="button"
                tabindex="-1"
                class="absolute right-[14px] top-1/2 -translate-y-1/2 text-[#64748b] hover:text-[#0f172a] cursor-pointer"
                @click="showConfirmPassword = !showConfirmPassword"
              >
                <EyeOff v-if="showConfirmPassword" class="size-[20px]" />
                <Eye v-else class="size-[20px]" />
              </button>
            </div>
            <p v-if="passwordMismatch" class="text-[12px] text-red-500 mt-1 font-medium">
              Password tidak sama
            </p>
          </div>

          <!-- Button Submit -->
          <button
            type="submit"
            :disabled="isLoading"
            class="w-full h-[48px] mt-2 rounded-[8px] text-[14px] font-medium text-white transition shadow-xs cursor-pointer disabled:opacity-50 flex items-center justify-center hover:brightness-110 active:brightness-95"
            :style="{ backgroundColor: preferencesStore.warna.primary || '#2952cc' }"
          >
            <span v-if="!isLoading">Aktifkan Akun</span>
            <span v-else>Memproses...</span>
          </button>
        </form>
      </div>

      <!-- ================= 2. SUCCESS STATE (Figma 1:2628) ================= -->
      <div v-else-if="flowState === 'success'" class="text-center py-4 space-y-4">
        <!-- Success Icon -->
        <div class="size-14 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto border border-emerald-200">
          <Check class="size-8 stroke-[2.5]" />
        </div>

        <div>
          <h2 class="text-[20px] font-bold text-[#0f172a] tracking-tight">Akun Berhasil Diaktifkan!</h2>
          <p class="text-[14px] text-[#475569] mt-2 leading-relaxed max-w-xs mx-auto">
            Akun Anda sudah aktif dan tersimpan di database. Silakan masuk untuk mulai menggunakan layanan Jogja Center.
          </p>
        </div>

        <button
          type="button"
          @click="handleGoToLogin"
          class="w-full h-[48px] mt-4 rounded-[8px] text-[14px] font-medium text-white transition shadow-xs cursor-pointer flex items-center justify-center hover:brightness-110 active:brightness-95"
          :style="{ backgroundColor: preferencesStore.warna.primary || '#2952cc' }"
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
            Tautan aktivasi akun sudah tidak berlaku atau sudah pernah digunakan. Hubungi admin untuk mendapatkan tautan baru.
          </p>
        </div>

        <div class="space-y-2 mt-4">
          <button
            type="button"
            @click="handleContactAdmin"
            class="w-full h-[48px] rounded-[8px] text-[14px] font-medium text-white transition shadow-xs cursor-pointer flex items-center justify-center hover:brightness-110 active:brightness-95"
            :style="{ backgroundColor: preferencesStore.warna.primary || '#2952cc' }"
          >
            Hubungi Admin
          </button>
          <button
            type="button"
            @click="handleGoToLogin"
            class="w-full h-[48px] rounded-[8px] border border-[#e2e8f0] text-[14px] font-medium text-[#475569] hover:bg-slate-50 transition cursor-pointer flex items-center justify-center"
          >
            Kembali ke Halaman Masuk
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
