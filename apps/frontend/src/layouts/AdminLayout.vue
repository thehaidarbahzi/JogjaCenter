<script setup lang="ts">
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import logoDefault from '@/assets/logo.svg'
import ConfirmDeleteModal from '@/components/common/ConfirmDeleteModal.vue'
import { authService } from '@/services/authService'
import { useAuth } from '@/composables/useAuth'
import { usePreferencesStore } from '@/stores/preferencesStore'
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
  ArrowLeft,
} from 'lucide-vue-next'

const router = useRouter()
const route = useRoute()
const preferencesStore = usePreferencesStore()

const {
  currentUser,
  isAuthenticated,
  canManageUsers,
  canViewParents,
  canManageDashboards,
  canManageSuperset,
  canManagePreferences,
  canManageRoles,
  canViewLogs,
  canViewDashboardCatalog,
  canViewAdministration,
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
const isLogoutModalOpen = ref(false)
const IDLE_TIMEOUT_MS = 30 * 60 * 1000
let idleTimer: ReturnType<typeof setTimeout> | null = null

async function handleIdleTimeout() {
  if (!isAuthenticated.value) return
  try {
    await authService.logout()
  } catch {
    // ignore
  }
  clearAuth()
  router.push('/login?reason=idle')
}

function resetIdleTimer() {
  if (idleTimer) clearTimeout(idleTimer)
  if (!isAuthenticated.value) return
  idleTimer = setTimeout(handleIdleTimeout, IDLE_TIMEOUT_MS)
}

const activityEvents = ['mousemove', 'keydown', 'click', 'scroll'] as const
onMounted(() => {
  activityEvents.forEach((evt) => window.addEventListener(evt, resetIdleTimer, { passive: true }))
  resetIdleTimer()
})
onBeforeUnmount(() => {
  activityEvents.forEach((evt) => window.removeEventListener(evt, resetIdleTimer))
  if (idleTimer) clearTimeout(idleTimer)
})

// Top navigation items (Menu Utama)
const visibleGeneralNav = computed(() => [
  { name: 'Homepage', icon: Home, path: '/', allowed: true },
  { name: 'Dashboard', icon: LayoutDashboard, path: '/dashboard', allowed: canViewDashboardCatalog.value },
].filter((item) => item.allowed))

// Administrasi group filtered dynamically by effective permissions from role_permissions matrix
const visibleAdminNav = computed(() => {
  if (!isAuthenticated.value) return []

  const items = [
    { name: 'Kelola Pengguna', icon: Users, path: '/admin/users', allowed: canManageUsers.value },
    { name: 'Kelola Kategori', icon: FolderTree, path: '/admin/parents', allowed: canViewParents.value },
    { name: 'Kelola Dashboard', icon: FolderKanban, path: '/admin/dashboards', allowed: canManageDashboards.value },
    { name: 'Superset', icon: Database, path: '/admin/superset', allowed: canManageSuperset.value },
    { name: 'Preferensi', icon: Sliders, path: '/admin/preferences', allowed: canManagePreferences.value },
    { name: 'Hak Akses', icon: ShieldCheck, path: '/admin/roles', allowed: canManageRoles.value },
    { name: 'Log Aktivitas', icon: History, path: '/admin/logs', allowed: canViewLogs.value },
  ]

  return items.filter((item) => item.allowed)
})

// Halaman detail variant detection for sidebar back button
const isDetailPage = computed(() => {
  return !!(
    route.params.topic ||
    route.params.dashboardId ||
    route.params.id ||
    route.meta.isDetail ||
    route.path.includes('/create') ||
    route.path.includes('/edit') ||
    route.path.includes('/invite')
  )
})

function handleBack() {
  if (window.history.length > 1) {
    router.back()
  } else {
    router.push('/dashboard')
  }
}

function isCurrentRoute(path: string): boolean {
  if (path === '/') return route.path === '/'
  if (path === '/dashboard') return route.path === '/dashboard' || route.path.startsWith('/dashboard/')
  return route.path === path || route.path.startsWith(path + '/')
}

async function handleLogout() {
  await authService.logout()
  clearAuth()
  router.push('/login')
}
</script>

<template>
  <div
    class="h-screen overflow-hidden flex flex-col bg-[#f8fafc] text-slate-800 antialiased font-sans transition-colors"
    :style="{ backgroundColor: preferencesStore.warna.bgColor || '#f8fafc' }"
  >
    <!-- Topbar -->
    <header
      class="h-[64px] text-white flex items-center justify-between px-[32px] sticky top-0 z-40 select-none border-b border-black/10 transition-colors"
      :style="{ backgroundColor: preferencesStore.warna.primary || '#0f2260' }"
    >
      <!-- Left: Logo & Brand -->
      <div
        @click="router.push('/dashboard')"
        class="flex items-center gap-[12px] cursor-pointer hover:opacity-95 transition"
      >
        <img
          :src="preferencesStore.identitas.logoUrl || logoDefault"
          :alt="preferencesStore.identitas.appName || 'Jogja Center'"
          class="h-[36px] w-[36px] object-contain shrink-0"
        />
        <span class="font-semibold text-[16px] leading-[24px] text-white whitespace-nowrap">
          {{ preferencesStore.identitas.appName || 'Jogja Center' }}
        </span>
      </div>

      <!-- Right: User Profile Pill -->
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
                {{ currentUser.email }}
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
            @click="isUserMenuOpen = false; isLogoutModalOpen = true"
            class="w-full text-left px-[12px] h-[40px] rounded-[8px] text-[14px] font-medium text-[#d33027] hover:bg-[#ffece9] flex items-center gap-[8px] cursor-pointer transition"
          >
            <LogOut class="size-[20px] text-[#d33027] shrink-0" />
            <span>Keluar</span>
          </button>
        </div>
      </div>

      <!-- Guest / Not Logged In: Show Login Button -->
      <div v-else class="flex items-center gap-3">
        <button
          type="button"
          @click="router.push('/login')"
          class="rounded-[8px] px-[20px] py-[8px] text-[14px] font-medium text-white transition cursor-pointer shadow-xs hover:brightness-110 active:brightness-95"
          :style="{ backgroundColor: preferencesStore.warna.secondary || '#2952cc' }"
        >
          Login
        </button>
      </div>
    </header>

    <!-- Main Workspace Area -->
    <div class="flex-1 flex overflow-hidden">
      <!-- Admin Sidebar -->
      <aside
        class="w-[240px] border-r border-[#e2e8f0] flex flex-col shrink-0 p-[12px] gap-[4px] select-none transition-colors overflow-y-auto"
        :style="{ backgroundColor: preferencesStore.warna.bgColor || '#ffffff' }"
      >
        <!-- Back Section -->
        <div v-if="isDetailPage" class="flex flex-col gap-[8px] items-start w-full mb-[4px]">
          <button
            type="button"
            @click="handleBack"
            class="flex items-center gap-[10px] h-[40px] pr-[12px] rounded-[8px] w-full text-[14px] font-medium leading-[20px] hover:bg-slate-200/50 text-[#475569] transition cursor-pointer relative overflow-hidden"
          >
            <div class="w-[3px] h-[24px] rounded-[2px] bg-[#c9971c] shrink-0 opacity-0" />
            <ArrowLeft class="size-[20px] shrink-0 text-[#475569]" />
            <span class="truncate">Kembali</span>
          </button>
          <div class="bg-[#e2e8f0] h-px w-full" />
        </div>

        <!-- Group 1: Umum (Homepage & Dashboard) -->
        <div class="flex flex-col gap-[4px] items-start w-full">
          <router-link
            v-for="item in visibleGeneralNav"
            :key="item.path"
            :to="item.path"
            :class="[
              isCurrentRoute(item.path)
                ? 'bg-[#fbf3dc] text-[#7a5600]'
                : 'hover:bg-slate-200/50 text-[#475569]',
              'flex items-center gap-[10px] h-[40px] pr-[12px] rounded-[8px] w-full text-[14px] font-medium leading-[20px] transition cursor-pointer relative overflow-hidden'
            ]"
          >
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
          <!-- Divider -->
          <div class="flex flex-col h-[25px] items-start justify-center w-full">
            <div class="bg-[#e2e8f0] h-px w-full" />
          </div>

          <!-- Section Label Padding -->
          <div class="flex h-[18px] items-center pl-[12px] w-full">
            <span class="font-semibold text-[12px] leading-[18px] text-[#64748b] tracking-[0.48px] uppercase">
              ADMINISTRASI
            </span>
          </div>

          <!-- Administrasi Nav Items -->
          <router-link
            v-for="item in visibleAdminNav"
            :key="item.path"
            :to="item.path"
            :class="[
              isCurrentRoute(item.path)
                ? 'bg-[#fbf3dc] text-[#7a5600]'
                : 'hover:bg-slate-200/50 text-[#475569]',
              'flex items-center gap-[10px] h-[40px] pr-[12px] rounded-[8px] w-full text-[14px] font-medium leading-[20px] transition cursor-pointer relative overflow-hidden'
            ]"
          >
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
      </aside>

      <!-- Content View Container -->
      <main
        class="admin-theme-cards flex-1 overflow-y-auto p-[24px] sm:p-[32px] transition-colors"
        :style="{ backgroundColor: preferencesStore.warna.bgColor || '#f8fafc' }"
      >
        <router-view />
      </main>
    </div>

    <ConfirmDeleteModal
      :is-open="isLogoutModalOpen"
      title="Keluar dari Akun?"
      message="Apakah Anda yakin ingin mengakhiri sesi dan keluar dari sistem?"
      confirm-text="Keluar"
      cancel-text="Batal"
      @confirm="isLogoutModalOpen = false; handleLogout()"
      @cancel="isLogoutModalOpen = false"
    />
  </div>
</template>
