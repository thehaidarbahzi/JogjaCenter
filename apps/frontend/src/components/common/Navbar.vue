<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import logoUrl from '@/assets/logo.svg'
import { useAuth } from '@/composables/useAuth'
import { ChevronDown, LogOut, User as UserIcon } from 'lucide-vue-next'
import { authService } from '@/services/authService'

const router = useRouter()
const { currentUser, isAuthenticated, isSuperadmin, clearAuth } = useAuth()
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
  <header class="h-[64px] bg-[#0f2260] text-white flex items-center justify-between px-[32px] sticky top-0 z-40 select-none border-b border-[#183278]">
    <!-- Brand Identity -->
    <router-link to="/" class="flex items-center gap-[12px] hover:opacity-95 transition">
      <img :src="logoUrl" alt="Jogja Center" class="h-[36px] w-[36px] object-contain shrink-0" />
      <span class="font-semibold text-[16px] leading-[24px] text-white whitespace-nowrap">Jogja Center</span>
    </router-link>

    <!-- Right: User Avatar Chip (Logged In) OR Login Button (Not Logged In) -->
    <div v-if="isAuthenticated && currentUser" class="relative">
      <button
          type="button"
          @click="isUserMenuOpen = !isUserMenuOpen"
          class="bg-[#183278] hover:bg-[#1f3f96] content-stretch cursor-pointer flex gap-[8px] items-center overflow-clip pl-[6px] pr-[12px] py-[6px] relative rounded-[20px] shrink-0 transition focus:outline-none"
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

      <!-- Dropdown Menu -->
      <div
          v-if="isUserMenuOpen"
          @click="isUserMenuOpen = false"
          class="fixed inset-0 z-40"
      ></div>
      <div
          v-if="isUserMenuOpen"
          class="absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-xl border border-slate-200 py-1.5 z-50 animate-in fade-in zoom-in-95 duration-100"
      >
        <div class="px-4 py-2 border-b border-slate-100">
          <p class="text-xs font-semibold text-slate-900">{{ currentUser.name }}</p>
          <p class="text-[11px] text-slate-500">Masuk sebagai {{ currentUser.role }}</p>
        </div>
        <button
            v-if="isSuperadmin"
            @click="router.push('/admin/preferences')"
            class="w-full text-left px-4 py-2 text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2 cursor-pointer transition"
        >
          <UserIcon class="w-3.5 h-3.5 text-slate-400" />
          <span>Pengaturan Akun</span>
        </button>
        <button
            @click="handleLogout"
            class="w-full text-left px-4 py-2 text-xs text-rose-600 hover:bg-rose-50 flex items-center gap-2 cursor-pointer transition border-t border-slate-100 mt-1"
        >
          <LogOut class="w-3.5 h-3.5 text-rose-500" />
          <span>Keluar Sesi</span>
        </button>
      </div>
    </div>

    <!-- Guest / Not Logged In -->
    <div v-else class="flex items-center gap-3">
      <button
          type="button"
          @click="handleLogin"
          class="rounded-[8px] bg-[#2952cc] hover:bg-blue-700 px-[20px] py-[8px] text-[14px] font-medium text-white transition cursor-pointer"
      >
        Login
      </button>
    </div>
  </header>
</template>
