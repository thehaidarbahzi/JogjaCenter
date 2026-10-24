<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import logoUrl from '@/assets/logo.svg'
import { authService } from '@/services/authService'
import { useAuth } from '@/composables/useAuth'
import {
  Home,
  LayoutDashboard,
  Users,
  FolderTree,
  FolderKanban,
  Database,
  Sliders,
  ShieldCheck,
  History,
  ChevronDown,
  LogOut,
  User as UserIcon,
} from 'lucide-vue-next'

const router = useRouter()
const route = useRoute()

const {
  currentUser,
  isAuthenticated,
  isSuperadmin,
  isAdmin,
  canViewAdministration,
  canManagePreferences,
  syncUserFromStorage,
  clearAuth,
} = useAuth()

// Automatically synchronize auth state on route changes
watch(
  () => route.path,
  () => {
    syncUserFromStorage()
  },
  { immediate: true }
)

const isUserMenuOpen = ref(false)

// Top navigation items (Menu Utama - visible to all: Guests, Users, Admins, Superadmins)
const generalNav = [
  { name: 'Homepage', icon: Home, path: '/' },
  { name: 'Dashboard', icon: LayoutDashboard, path: '/dashboard' },
]

// Administrasi group filtered strictly by permissions:
// 1. Not logged in: Empty (section hidden)
// 2. User: Empty (section hidden)
// 3. Admin: Operational features only (Kelola Kategori, Kelola Dashboard, Superset, Log Aktivitas)
// 4. Superadmin: Full access (All 7 items)
const visibleAdminNav = computed(() => {
  if (!isAuthenticated.value) return []

  if (isSuperadmin.value) {
    return [
      { name: 'User/Admin', icon: Users, path: '/admin/users' },
      { name: 'Kelola Kategori', icon: FolderTree, path: '/admin/parents' },
      { name: 'Kelola Dashboard', icon: FolderKanban, path: '/admin/dashboards' },
      { name: 'Superset', icon: Database, path: '/admin/superset' },
      { name: 'Preferensi', icon: Sliders, path: '/admin/preferences' },
      { name: 'Hak Akses', icon: ShieldCheck, path: '/admin/roles' },
      { name: 'Log Aktivitas', icon: History, path: '/admin/logs' },
    ]
  }

  if (isAdmin.value) {
    return [
      { name: 'Kelola Kategori', icon: FolderTree, path: '/admin/parents' },
      { name: 'Kelola Dashboard', icon: FolderKanban, path: '/admin/dashboards' },
      { name: 'Superset', icon: Database, path: '/admin/superset' },
      { name: 'Log Aktivitas', icon: History, path: '/admin/logs' },
    ]
  }

  // Regular user has no admin nav
  return []
})

function isCurrentRoute(path: string): boolean {
  if (path === '/') return route.path === '/'
  if (path === '/dashboard') return route.path === '/dashboard' || route.path.startsWith('/dashboard/')
  return route.path.startsWith(path)
}

async function handleLogout() {
  await authService.logout()
  clearAuth()
  router.push('/login')
}
</script>

<template>
  <div class="min-h-screen flex flex-col bg-[#f8fafc] text-slate-800 antialiased font-sans">
    <!-- Topbar (Figma: Navy 900 #0f2260, h-[64px], px-[32px]) -->
    <header class="h-[64px] bg-[#0f2260] text-white flex items-center justify-between px-[32px] sticky top-0 z-40 select-none border-b border-[#183278]">
      <!-- Left: Logo & Brand -->
      <div
          @click="router.push('/dashboard')"
          class="flex items-center gap-[12px] cursor-pointer hover:opacity-95 transition"
      >
        <img :src="logoUrl" alt="Jogja Center" class="h-[36px] w-[36px] object-contain shrink-0" />
        <span class="font-semibold text-[16px] leading-[24px] text-white whitespace-nowrap">Jogja Center</span>
      </div>

      <!-- Right: User Profile Pill (Figma: bg-[#183278], rounded-[20px], pl-[6px] pr-[12px] py-[6px]) -->
      <div v-if="isAuthenticated && currentUser" class="relative">
        <button
            type="button"
            @click="isUserMenuOpen = !isUserMenuOpen"
            class="bg-[#183278] hover:bg-[#1f3f96] content-stretch cursor-pointer flex gap-[8px] items-center overflow-clip pl-[6px] pr-[12px] py-[6px] relative rounded-[20px] shrink-0 transition focus:outline-none"
        >
          <!-- Initials Bubble (Figma: size-[28px], rounded-[14px], bg-[#fbf3dc], text-[#7a5600] text-[12px]) -->
          <div class="bg-[#fbf3dc] content-stretch flex items-center justify-center overflow-clip relative rounded-[14px] shrink-0 size-[28px]">
            <span class="font-normal text-[12px] leading-[18px] text-[#7a5600] whitespace-nowrap">
              {{ currentUser.initials }}
            </span>
          </div>
          <!-- Username (Figma: text-[14px] font-medium text-white) -->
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
          <!-- Pengaturan Akun: Superadmin only -->
          <button
              v-if="canManagePreferences"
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

      <!-- Guest / Not Logged In: Show Login Button -->
      <div v-else class="flex items-center gap-3">
        <button
            type="button"
            @click="router.push('/login')"
            class="rounded-[8px] bg-[#2952cc] hover:bg-blue-700 px-[20px] py-[8px] text-[14px] font-medium text-white transition cursor-pointer"
        >
          Login
        </button>
      </div>
    </header>

    <!-- Main Workspace Area -->
    <div class="flex-1 flex overflow-hidden">
      <!-- Admin Sidebar (Figma: w-[240px], p-[12px], bg-white, border-r border-[#e2e8f0], gap-[4px]) -->
      <aside class="w-[240px] bg-white border-r border-[#e2e8f0] flex flex-col shrink-0 p-[12px] gap-[4px] select-none">
        <!-- Group 1: Umum (Homepage & Dashboard) -->
        <div class="flex flex-col gap-[4px] items-start w-full">
          <router-link
              v-for="item in generalNav"
              :key="item.path"
              :to="item.path"
              :class="[
              isCurrentRoute(item.path)
                ? 'bg-[#fbf3dc] text-[#7a5600]'
                : 'bg-white hover:bg-slate-50 text-[#475569]',
              'flex items-center gap-[10px] h-[40px] pr-[12px] rounded-[8px] w-full text-[14px] font-medium leading-[20px] transition cursor-pointer relative overflow-hidden'
            ]"
          >
            <!-- Active Indicator Pill (w-[3px] h-[24px] rounded-[2px] bg-[#c9971c]) -->
            <div
                class="w-[3px] h-[24px] rounded-[2px] bg-[#c9971c] shrink-0 transition-opacity"
                :class="isCurrentRoute(item.path) ? 'opacity-100' : 'opacity-0'"
            />
            <component
                :is="item.icon"
                class="size-[20px] shrink-0"
                :class="isCurrentRoute(item.path) ? 'text-[#7a5600]' : 'text-[#475569]'"
            />
            <span class="truncate">{{ item.name }}</span>
          </router-link>
        </div>

        <!-- Administrasi Section -->
        <div v-if="canViewAdministration && visibleAdminNav.length > 0" class="flex flex-col gap-[4px] items-start w-full">
          <!-- Divider (h-[25px]) -->
          <div class="flex flex-col h-[25px] items-start justify-center w-full">
            <div class="bg-[#e2e8f0] h-px w-full" />
          </div>

          <!-- Section Label Padding -->
          <div class="flex h-[18px] items-center pl-[12px] w-full">
            <span class="font-semibold text-[12px] leading-[18px] text-[#64748b] tracking-[0.48px] uppercase">
              ADMINISTRASI
            </span>
          </div>

          <!-- Group 2: Admin Nav Items -->
          <div class="flex flex-col gap-[4px] items-start w-full">
            <router-link
                v-for="item in visibleAdminNav"
                :key="item.path"
                :to="item.path"
                :class="[
                isCurrentRoute(item.path)
                  ? 'bg-[#fbf3dc] text-[#7a5600]'
                  : 'bg-white hover:bg-slate-50 text-[#475569]',
                'flex items-center gap-[10px] h-[40px] pr-[12px] rounded-[8px] w-full text-[14px] font-medium leading-[20px] transition cursor-pointer relative overflow-hidden'
              ]"
            >
              <!-- Active Indicator Pill -->
              <div
                  class="w-[3px] h-[24px] rounded-[2px] bg-[#c9971c] shrink-0 transition-opacity"
                  :class="isCurrentRoute(item.path) ? 'opacity-100' : 'opacity-0'"
              />
              <component
                  :is="item.icon"
                  class="size-[20px] shrink-0"
                  :class="isCurrentRoute(item.path) ? 'text-[#7a5600]' : 'text-[#475569]'"
              />
              <span class="truncate">{{ item.name }}</span>
            </router-link>
          </div>
        </div>

        <!-- Fill Spacer (Figma: flex-1) -->
        <div class="flex-1 min-h-[20px]" />
      </aside>

      <!-- Active Content View Port -->
      <main class="flex-1 overflow-y-auto p-[32px] w-full bg-[#f8fafc]">
        <router-view />
      </main>
    </div>
  </div>
</template>
