<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import logoDefault from '@/assets/logo.svg'
import { useAuth } from '@/composables/useAuth'
import { usePreferencesStore } from '@/stores/preferencesStore'
import { ChevronDown, LogOut } from 'lucide-vue-next'
import { authService } from '@/services/authService'

const router = useRouter()
const { currentUser, isAuthenticated, clearAuth } = useAuth()
const preferencesStore = usePreferencesStore()
const isUserMenuOpen = ref(false)

function handleLogin() {
  router.push('/login')
}

async function handleLogout() {
  await authService.logout()
  clearAuth()
  router.push('/login')
}
</script>

<template>
  <header
    class="h-[64px] text-white flex items-center justify-between px-[32px] sticky top-0 z-40 select-none border-b border-black/10 transition-colors"
    :style="{ backgroundColor: preferencesStore.warna.secondary || '#0f2260' }"
  >
    <!-- Brand Identity -->
    <router-link to="/" class="flex items-center gap-[12px] hover:opacity-95 transition">
      <img
        :src="preferencesStore.identitas.logoUrl || logoDefault"
        :alt="preferencesStore.identitas.appName || 'Jogja Center'"
        class="h-[36px] w-[36px] object-contain shrink-0"
      />
      <span class="font-semibold text-[16px] leading-[24px] text-white whitespace-nowrap">
        {{ preferencesStore.identitas.appName || 'Jogja Center' }}
      </span>
    </router-link>

    <!-- Right: User Avatar Chip (Logged In) OR Login Button (Not Logged In) -->
    <div v-if="isAuthenticated && currentUser" class="relative">
      <button
        type="button"
        @click="isUserMenuOpen = !isUserMenuOpen"
        class="bg-white/10 hover:bg-white/20 content-stretch cursor-pointer flex gap-[8px] items-center overflow-clip pl-[6px] pr-[12px] py-[6px] relative rounded-[20px] shrink-0 transition focus:outline-none"
      >
        <!-- Initials Bubble -->
        <div class="bg-[#fbf3dc] content-stretch flex items-center justify-center overflow-clip relative rounded-[14px] shrink-0 size-[28px]">
          <span class="font-normal text-[12px] leading-[18px] text-[#7a5600] whitespace-nowrap">
            {{ currentUser.initials }}
          </span>
        </div>
        <!-- Username -->
        <span class="font-medium text-[14px] leading-[20px] text-white whitespace-nowrap">
          {{ currentUser.name }}
        </span>
        <!-- Chevron -->
        <ChevronDown class="size-[16px] text-white/80 shrink-0" />
      </button>

      <!-- Dropdown Menu (Figma: Account Menu 46:29384, w-[260px], rounded-[12px], p-[16px]) -->
      <div
        v-if="isUserMenuOpen"
        @click="isUserMenuOpen = false"
        class="fixed inset-0 z-40"
      ></div>
      <div
        v-if="isUserMenuOpen"
        class="absolute right-0 mt-2 w-[260px] bg-white rounded-[12px] shadow-lg border border-[#e2e8f0] p-[16px] z-50 animate-in fade-in zoom-in-95 duration-100 flex flex-col gap-[12px]"
      >
        <!-- Account Header -->
        <div class="flex gap-[12px] items-center w-full">
          <div class="bg-[#fbf3dc] flex items-center justify-center rounded-full shrink-0 size-[40px]">
            <span class="font-medium text-[14px] leading-[20px] text-[#7a5600]">
              {{ currentUser.initials }}
            </span>
          </div>
          <div class="flex flex-col flex-1 min-w-0">
            <p class="font-medium text-[14px] leading-[20px] text-[#0f172a] truncate">
              {{ currentUser.name }}
            </p>
            <p class="font-normal text-[12px] leading-[18px] text-[#64748b] truncate">
              {{ currentUser.email || `${currentUser.name.toLowerCase().replace(/\s+/g, '')}@jogjakota.go.id` }}
            </p>
            <div class="mt-1">
              <span class="bg-[#d6e9fd] text-[#0775c5] text-[12px] font-normal px-[8px] py-[2px] rounded-full inline-block">
                {{ currentUser.role === 'Superadmin' ? 'Super Admin' : currentUser.role }}
              </span>
            </div>
          </div>
        </div>

        <!-- Divider -->
        <div class="bg-[#e2e8f0] h-px w-full" />

        <!-- Logout Button (Figma: text-[#d33027] hover:bg-[#ffece9]) -->
        <button
          @click="handleLogout"
          class="w-full text-left px-[12px] h-[40px] rounded-[8px] text-[14px] font-medium text-[#d33027] hover:bg-[#ffece9] flex items-center gap-[8px] cursor-pointer transition"
        >
          <LogOut class="size-[20px] text-[#d33027] shrink-0" />
          <span>Keluar</span>
        </button>
      </div>
    </div>

    <!-- Guest / Not Logged In -->
    <div v-else class="flex items-center gap-3">
      <button
        type="button"
        @click="handleLogin"
        class="rounded-[8px] px-[20px] py-[8px] text-[14px] font-medium text-white transition cursor-pointer shadow-xs hover:brightness-110 active:brightness-95"
        :style="{ backgroundColor: preferencesStore.warna.primary || '#2952cc' }"
      >
        Login
      </button>
    </div>
  </header>
</template>
