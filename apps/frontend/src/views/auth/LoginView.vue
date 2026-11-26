<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { Eye, EyeOff } from 'lucide-vue-next'
import logoUrl from '@/assets/logo.svg'
import tuguJogjaUrl from '@/assets/tugu-jogja.svg'
import { authService } from '@/services/authService'
import { useAuth } from '@/composables/useAuth'

const router = useRouter()
const { setCurrentUser } = useAuth()

const identifier = ref('')
const password = ref('')
const rememberMe = ref(false)
const showPassword = ref(false)
const errorMessage = ref('')
const isLoading = ref(false)

function normalizeRoleName(rawRole?: string): 'Superadmin' | 'Admin' | 'User' {
  const normalized = (rawRole || '').toLowerCase()
  if (normalized.includes('super')) return 'Superadmin'
  if (normalized.includes('admin')) return 'Admin'
  return 'User'
}

async function handleLogin() {
  errorMessage.value = ''
  const trimmedIdentifier = identifier.value.trim()
  if (!trimmedIdentifier) {
    errorMessage.value = 'Email atau username wajib diisi.'
    return
  }

  isLoading.value = true
  const redirectPath = (router.currentRoute.value.query.redirect as string) || '/dashboard'

  try {
    const loginPayload = trimmedIdentifier.includes('@')
      ? { email: trimmedIdentifier, password: password.value, remember: rememberMe.value }
      : { username: trimmedIdentifier, password: password.value, remember: rememberMe.value }

    // Real backend authentication via Laravel Sanctum
    const result = await authService.login(loginPayload)

    if (result && result.token) {
      const rolesArr = result.user?.roles?.length ? result.user.roles.map(normalizeRoleName) : [normalizeRoleName()]
      const roleName = rolesArr.includes('Superadmin')
        ? 'Superadmin'
        : rolesArr.includes('Admin')
          ? 'Admin'
          : rolesArr[0] || 'User'
      const displayName = result.user?.fullname || result.user?.username || trimmedIdentifier.split('@')[0]
      setCurrentUser(
        {
          id: result.user?.id,
          email: result.user?.email || (trimmedIdentifier.includes('@') ? trimmedIdentifier : undefined),
          username: result.user?.username || (!trimmedIdentifier.includes('@') ? trimmedIdentifier : undefined),
          name: displayName,
          initials: displayName.substring(0, 2).toUpperCase(),
          role: roleName,
          roles: rolesArr,
          permissions: result.user?.permissions,
        },
        result.token,
        rememberMe.value
      )
      router.push(redirectPath)
      return
    }

    errorMessage.value = 'Respon login tidak valid.'
  } catch (error: any) {
    const errors = error.response?.data?.errors
    if (errors && typeof errors === 'object') {
      const firstError = Object.values(errors).flat()[0]
      if (typeof firstError === 'string' && firstError) {
        errorMessage.value = firstError
        return
      }
    }
    if (error.response?.data?.message) {
      errorMessage.value = error.response.data.message
    } else {
      errorMessage.value = 'Email/username atau kata sandi salah'
    }
  } finally {
    isLoading.value = false
  }
}
</script>

<template>
  <div class="min-h-screen flex w-full font-sans antialiased bg-white selection:bg-blue-100">
    <!-- Left Column: Form Area (Figma Node I1:1413;282:285) -->
    <div class="flex-1 flex flex-col justify-between p-[32px] sm:p-[48px] w-full lg:w-1/2">
      <!-- Top Logo: Jogja Center (Figma Node I1:1413;282:286) -->
      <router-link to="/" class="flex items-center gap-[12px] w-fit select-none">
        <img :src="logoUrl" alt="Jogja Center" class="h-[45px] w-[35px] object-contain shrink-0" />
        <span class="font-semibold text-[16px] leading-[24px] text-[#0f172a]">
          Jogja Center
        </span>
      </router-link>

      <!-- Center Form Content Area 400 (Figma Node 1:1414) -->
      <div class="my-auto py-6 w-full max-w-[400px] mx-auto">
        <!-- Header (Figma Node 1:1415) -->
        <div class="space-y-[8px] text-left">
          <h1 class="text-[22px] font-normal leading-[30px] text-[#0f172a]">
            Selamat Datang
          </h1>
          <p class="text-[14px] font-normal leading-[22px] text-[#475569]">
            Silakan masukkan email atau username dan kata sandi untuk masuk ke sistem.
          </p>
        </div>

        <!-- Error Notification Banner -->
        <transition
          enter-active-class="transition duration-200 ease-out"
          enter-from-class="opacity-0 -translate-y-1"
          enter-to-class="opacity-100 translate-y-0"
        >
          <div
            v-if="errorMessage"
            class="flex items-center gap-[10px] p-[12px] rounded-[8px] bg-[#ffece9] border border-[#f5c2bc] text-[#d33027] text-[12px] leading-[18px] font-medium mt-4"
          >
            <div class="size-[20px] rounded-full bg-[#d33027] text-white flex items-center justify-center font-bold text-[12px] shrink-0">
              !
            </div>
            <span>{{ errorMessage }}</span>
          </div>
        </transition>

        <!-- Fields Form (Figma Node 1:1418) -->
        <form @submit.prevent="handleLogin" class="mt-[16px] space-y-[16px]">
          <!-- Input / Email atau Username (Figma Node 1:1419) -->
          <div class="space-y-[4px]">
            <label class="block text-[14px] font-medium leading-[20px] text-[#0f172a]">
              Email atau Username
            </label>
            <input
              v-model="identifier"
              type="text"
              required
              placeholder="Contoh: nama@gmail.com"
              :class="[
                'w-full h-[48px] px-[16px] rounded-[8px] border text-[14px] outline-none transition bg-white shadow-xs text-[#0f172a] placeholder:text-[#64748b]',
                errorMessage
                  ? 'border-[#d33027] focus:border-[#d33027]'
                  : 'border-[#e2e8f0] focus:border-[#2952cc]',
              ]"
            />
          </div>

          <!-- Input / Kata Sandi (Figma Node 1:1420) -->
          <div class="space-y-[4px]">
            <label class="block text-[14px] font-medium leading-[20px] text-[#0f172a]">
              Kata Sandi
            </label>
            <div class="relative">
              <input
                v-model="password"
                :type="showPassword ? 'text' : 'password'"
                required
                placeholder="Masukkan kata sandi"
                :class="[
                  'w-full h-[48px] px-[16px] pr-[44px] rounded-[8px] border text-[14px] outline-none transition bg-white shadow-xs text-[#0f172a] placeholder:text-[#64748b]',
                  errorMessage
                    ? 'border-[#d33027] focus:border-[#d33027]'
                    : 'border-[#e2e8f0] focus:border-[#2952cc]',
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

          <!-- Checkbox / Ingat saya (Figma Node 1:1421) -->
          <div class="flex items-center gap-[8px] pt-1">
            <input
              id="remember"
              v-model="rememberMe"
              type="checkbox"
              class="size-[20px] rounded-[4px] border-[#e2e8f0] text-[#2952cc] focus:ring-[#2952cc] cursor-pointer"
            />
            <label for="remember" class="text-[14px] leading-[22px] text-[#0f172a] select-none cursor-pointer">
              Ingat saya
            </label>
          </div>

          <!-- Button / Masuk (Figma Node 1:1422) -->
          <button
            type="submit"
            :disabled="isLoading"
            class="w-full h-[48px] rounded-[8px] bg-[#2952cc] hover:bg-[#1d449e] active:bg-[#183884] text-white font-medium text-[14px] leading-[20px] transition shadow-xs cursor-pointer disabled:opacity-70 mt-2 flex items-center justify-center"
          >
            <span v-if="!isLoading">Masuk</span>
            <span v-else>Memproses...</span>
          </button>

          <!-- Forgot Password Link (Figma Node 1:1423) -->
          <div class="text-center pt-2">
            <router-link
              to="/forgot-password"
              class="block text-[14px] font-medium leading-[20px] text-[#2952cc] hover:underline cursor-pointer"
            >
              Lupa Kata Sandi?
            </router-link>
          </div>
        </form>
      </div>
    </div>

    <!-- Right Column: Brand Area (Figma Node I1:1413;282:291) -->
    <div class="hidden lg:flex lg:w-1/2 bg-[#0f2260] relative overflow-hidden flex-col items-center justify-between p-12 lg:p-16 select-none">
      <div class="w-full flex-1 flex flex-col items-center justify-center">
        <!-- Tugu Jogja Artwork Vector SVG (Figma Node I1:1413;282:292) -->
        <div class="w-[380px] max-w-full h-[440px] flex items-center justify-center mb-8 relative">
          <img
            :src="tuguJogjaUrl"
            alt="Tugu Yogyakarta"
            class="max-h-[420px] w-auto max-w-full object-contain filter drop-shadow-[0_20px_40px_rgba(0,0,0,0.45)]"
          />
        </div>

        <!-- Brand Message (Figma Node I1:1413;282:302) -->
        <div class="text-center text-white space-y-[12px] max-w-[520px]">
          <h2 class="text-[18px] leading-[26px] font-normal text-white">
            Sistem Informasi Terpadu
          </h2>
          <p class="text-[12px] leading-[18px] text-white/80 max-w-[400px] mx-auto">
            Satu pintu untuk memantau data dan kinerja layanan Jogja Center.
          </p>
        </div>
      </div>
    </div>
  </div>
</template>
