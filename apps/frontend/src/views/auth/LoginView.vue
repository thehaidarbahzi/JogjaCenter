<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { Eye, EyeOff } from 'lucide-vue-next'
import logoUrl from '@/assets/logo.svg'
import tuguJogjaUrl from '@/assets/tugujogja.png'
import { authService } from '@/services/authService'

const router = useRouter()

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
  isLoading.value = true

  const redirectPath = (router.currentRoute.value.query.redirect as string) || '/dashboard'

  try {
    // Real backend authentication via Laravel Sanctum
    const result = await authService.login({
      email: identifier.value,
      password: password.value,
    })

    if (result && result.token) {
      localStorage.setItem('token', result.token)
      const roleName = normalizeRoleName(result.user?.roles?.[0])
      localStorage.setItem(
        'user',
        JSON.stringify({
          id: result.user?.id || 1,
          email: result.user?.email || identifier.value,
          name: result.user?.fullname || identifier.value.split('@')[0],
          initials: (result.user?.fullname || identifier.value).substring(0, 2).toUpperCase(),
          role: roleName,
        })
      )
      router.push(redirectPath)
      return
    }
  } catch (error: any) {
    // Fallback for local mock users if backend is unreachable
    const storedUserRaw = localStorage.getItem('registered_user')
    const storedUser = storedUserRaw ? JSON.parse(storedUserRaw) : null

    const isCustomValid =
      storedUser &&
      (identifier.value === storedUser.username || identifier.value === storedUser.email) &&
      password.value === storedUser.password

    const isSuperadmin =
      (identifier.value === 'admin' ||
        identifier.value === 'admin@jogjakota.go.id' ||
        identifier.value === 'haidarbahzi07@gmail.com') &&
      (password.value === 'admin123' || password.value === '1234567890')

    const isAdmin =
      identifier.value === 'admin@example.com' &&
      password.value === '1234567890'

    const isRegularUser =
      identifier.value === 'user@example.com' &&
      password.value === '1234567890'

    if (isCustomValid || isSuperadmin || isAdmin || isRegularUser) {
      let activeUser: any = null
      if (isCustomValid) {
        activeUser = {
          ...storedUser,
          role: normalizeRoleName(storedUser.role),
        }
      } else if (isSuperadmin) {
        activeUser = {
          name: 'Super Admin',
          initials: 'SA',
          role: 'Superadmin',
          email: 'haidarbahzi07@gmail.com',
        }
      } else if (isAdmin) {
        activeUser = {
          name: 'Admin Operasional',
          initials: 'AO',
          role: 'Admin',
          email: 'admin@example.com',
        }
      } else {
        activeUser = {
          name: 'Pengguna Biasa',
          initials: 'PB',
          role: 'User',
          email: 'user@example.com',
        }
      }

      localStorage.setItem('token', 'mock_jwt_token_jogjacenter_2026')
      localStorage.setItem('user', JSON.stringify(activeUser))
      router.push(redirectPath)
      return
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
            class="flex items-center gap-2.5 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium mt-4 shadow-2xs"
          >
            <div class="w-5 h-5 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center font-bold text-xs shrink-0">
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
                'w-full h-[48px] px-[16px] rounded-[8px] border text-[14px] outline-none transition bg-white shadow-xs',
                errorMessage
                  ? 'border-rose-300 focus:border-rose-500 bg-rose-50/10'
                  : 'border-[#e2e8f0] focus:border-[#2952cc] text-[#0f172a] placeholder:text-[#64748b]',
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
                  'w-full h-[48px] px-[16px] pr-[44px] rounded-[8px] border text-[14px] outline-none transition bg-white shadow-xs',
                  errorMessage
                    ? 'border-rose-300 focus:border-rose-500 bg-rose-50/10'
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

          <!-- Forgot Password Link & Helper (Figma Node 1:1423 & 1:1424) -->
          <div class="text-center pt-2 space-y-[4px]">
            <router-link
              to="/forgot-password"
              class="block text-[14px] font-medium leading-[20px] text-[#2952cc] hover:underline cursor-pointer"
            >
              Lupa Kata Sandi?
            </router-link>
            <p class="text-[12px] font-normal leading-[18px] text-[#475569]">
              Hubungi Administrator untuk mendapatkan akses.
            </p>
          </div>
        </form>
      </div>

      <!-- Footer Brand Copyright -->
      <div class="text-[12px] text-[#64748b] pt-4 text-center sm:text-left">
        © 2026 Pemerintah Daerah Daerah Istimewa Yogyakarta. Seluruh hak cipta dilindungi.
      </div>
    </div>

    <!-- Right Column: Brand Area (Figma Node I1:1413;282:291) -->
    <div class="hidden lg:flex lg:w-1/2 bg-[#0f2260] relative overflow-hidden flex-col items-center justify-between p-12 lg:p-16 select-none">
      <div class="w-full flex-1 flex flex-col items-center justify-center">
        <!-- Tugu Jogja Artwork Placeholder (Figma Node I1:1413;282:292) -->
        <div class="w-[360px] max-w-full h-[420px] flex items-center justify-center mb-8">
          <img
            :src="tuguJogjaUrl"
            alt="Tugu Yogyakarta"
            class="max-h-[400px] w-auto max-w-full object-contain drop-shadow-[0_20px_35px_rgba(0,0,0,0.35)]"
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
