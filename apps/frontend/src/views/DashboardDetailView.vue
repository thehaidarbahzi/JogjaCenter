<script setup lang="ts">
import { ref, computed, onMounted, watch, nextTick } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Lock, Loader2 } from 'lucide-vue-next'
import { embedDashboard } from '@superset-ui/embedded-sdk'
import { useAuth } from '@/composables/useAuth'
import { dashboardContentService } from '@/services/dashboardContentService'
import { supersetService } from '@/services/supersetService'

const route = useRoute()
const router = useRouter()
const { isAuthenticated } = useAuth()

const topicParam = computed(() => (route.params.topic as string) || 'pariwisata')
const dashboardIdParam = computed(() => (route.params.dashboardId as string) || 'kunjungan-wisatawan')

function formatSlug(slug: string): string {
  return slug
    .split('-')
    .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
    .join(' ')
}

const topicTitle = computed(() => formatSlug(topicParam.value))

const dynamicDashboard = ref<{
  name?: string
  description?: string
  visibility?: 'public' | 'private' | 'off'
  superset_id?: string
} | null>(null)

const isKnownPrivateSlug = computed(() => {
  const privates = [
    'okupansi-hotel',
    'retribusi-wisata',
    'audit-pajak-wisata',
    'kerjasama-swasta',
    'internal-dinas',
    'farmasi-obat',
    'anggaran',
  ]
  return privates.some((p) => dashboardIdParam.value.toLowerCase().includes(p))
})

const isPublic = computed(() => {
  if (dynamicDashboard.value) {
    return dynamicDashboard.value.visibility === 'public'
  }
  return !isKnownPrivateSlug.value
})

const dashboardTitle = computed(() => {
  if (dynamicDashboard.value?.name) {
    return dynamicDashboard.value.name
  }
  if (dashboardIdParam.value === 'kunjungan-wisatawan' || dashboardIdParam.value === 'wisata-kunjungan') {
    return 'Kunjungan Wisatawan'
  }
  return formatSlug(dashboardIdParam.value)
})

const description = computed(() => {
  if (dynamicDashboard.value?.description) {
    return dynamicDashboard.value.description
  }
  if (dashboardTitle.value === 'Kunjungan Wisatawan') {
    return 'Pantau tren kunjungan wisatawan dan lama tinggal di Daerah Istimewa Yogyakarta.'
  }
  return `Pantau visualisasi dan metrik analitik ${dashboardTitle.value} di Daerah Istimewa Yogyakarta.`
})

// Extract UUID from superset_id if it's an embedded dashboard
const embeddedDashboardId = computed(() => {
  const raw = dynamicDashboard.value?.superset_id?.trim()
  if (!raw) return null
  const match = raw.match(/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i)
  return match ? match[0] : null
})

const supersetDomain = computed(() => {
  const raw = dynamicDashboard.value?.superset_id?.trim()
  if (raw && (raw.startsWith('http://') || raw.startsWith('https://'))) {
    try {
      return new URL(raw).origin
    } catch {
      // ignore
    }
  }
  return 'https://e393148c.us2a.app.preset.io'
})

const standardIframeUrl = computed(() => {
  // Only use standard iframe if it's NOT an embedded guest SDK dashboard
  if (embeddedDashboardId.value) return ''
  const sid = dynamicDashboard.value?.superset_id?.trim()
  if (sid && (sid.startsWith('http://') || sid.startsWith('https://'))) {
    const separator = sid.includes('?') ? '&' : '?'
    return sid.includes('standalone=') ? sid : `${sid}${separator}standalone=true`
  }
  return ''
})

const supersetContainerRef = ref<HTMLElement | null>(null)
const isEmbedding = ref(false)
const embedError = ref<string | null>(null)

async function mountEmbeddedSuperset() {
  if (!embeddedDashboardId.value) return
  await nextTick()
  if (!supersetContainerRef.value) return

  supersetContainerRef.value.innerHTML = ''
  isEmbedding.value = true
  embedError.value = null

  try {
    const guestInfo = await supersetService.fetchGuestToken(embeddedDashboardId.value!).catch(() => null)
    const activeDomain = guestInfo?.superset_domain || supersetDomain.value

    await embedDashboard({
      id: embeddedDashboardId.value,
      supersetDomain: activeDomain,
      mountPoint: supersetContainerRef.value,
      fetchGuestToken: async () => {
        if (guestInfo?.token) return guestInfo.token
        const res = await supersetService.fetchGuestToken(embeddedDashboardId.value!)
        return res.token
      },
      dashboardUiConfig: {
        hideTitle: true,
        hideTab: false,
        hideChartControls: false,
        filters: {
          expanded: false,
        },
      },
    })
  } catch (err: any) {
    console.error('Failed to embed Superset dashboard:', err)
    embedError.value = err?.message || 'Gagal memuat visualisasi dashboard.'
  } finally {
    isEmbedding.value = false
  }
}

async function loadDynamicContent() {
  const id = dashboardIdParam.value
  if (!id) return

  try {
    const isNum = !isNaN(Number(id))
    if (isNum) {
      const item = await dashboardContentService.getById(id)
      if (item) {
        dynamicDashboard.value = {
          name: item.name,
          description: item.description,
          visibility: item.visibility,
          superset_id: item.superset_id,
        }
      }
    } else {
      const all = await dashboardContentService.getAll().catch(() => [])
      const matched = all.find((item) => String(item.id) === id || item.name.toLowerCase().replace(/\s+/g, '-') === id.toLowerCase())
      if (matched) {
        dynamicDashboard.value = {
          name: matched.name,
          description: matched.description,
          visibility: matched.visibility,
          superset_id: matched.superset_id,
        }
      }
    }
  } catch {
    // Rely on fallback slug
  }

  if (embeddedDashboardId.value) {
    await mountEmbeddedSuperset()
  }
}

function enforceAuthForPrivate() {
  if (!isPublic.value && !isAuthenticated.value) {
    router.replace({
      path: '/login',
      query: { redirect: route.fullPath },
    })
  }
}

watch(
  [() => isAuthenticated.value, () => isPublic.value],
  () => {
    enforceAuthForPrivate()
  },
  { immediate: true }
)

watch(embeddedDashboardId, async (newVal) => {
  if (newVal) {
    await mountEmbeddedSuperset()
  }
})

onMounted(async () => {
  await loadDynamicContent()
  enforceAuthForPrivate()
})
</script>

<template>
  <div class="space-y-[24px] max-w-[1200px] mx-auto selection:bg-blue-100 font-sans">
    <!-- Breadcrumb matching Figma Node 1:5794 -->
    <div>
      <nav class="text-[12px] text-[#2952cc] font-normal mb-1 flex items-center gap-[6px]">
        <router-link to="/dashboard" class="hover:underline">Dashboard</router-link>
        <span class="text-[#64748b]">/</span>
        <router-link :to="`/dashboard/${topicParam}`" class="hover:underline capitalize">
          {{ topicTitle }}
        </router-link>
        <span class="text-[#64748b]">/</span>
        <span class="text-[#64748b]">{{ dashboardTitle }}</span>
      </nav>

      <!-- Detail Heading matching Figma Node 1:5803 -->
      <div class="flex items-center gap-[12px] mt-2 flex-wrap">
        <h1 class="text-[28px] font-bold leading-[36px] tracking-tight text-[#0f172a]">
          {{ dashboardTitle }}
        </h1>
        <span
          v-if="isPublic"
          class="bg-[#d6e9fd] text-[#0775c5] text-[12px] leading-[18px] px-[8px] py-[4px] rounded-full font-normal"
        >
          Publik
        </span>
        <span
          v-else
          class="bg-[#f1f5f9] text-[#475569] text-[12px] leading-[18px] px-[8px] py-[4px] rounded-full font-normal inline-flex items-center gap-[4px]"
        >
          <Lock class="size-[12px]" />
          <span>Privat</span>
        </span>
      </div>
      <p class="text-[14px] leading-[22px] text-[#475569] mt-1">
        {{ description }}
      </p>
    </div>

    <!-- Private Access Restricted State for Non-logged In Users -->
    <div
      v-if="!isPublic && !isAuthenticated"
      class="w-full bg-white rounded-[12px] border border-[#e2e8f0] p-12 text-center shadow-xs flex flex-col items-center justify-center space-y-4"
    >
      <div class="size-[56px] rounded-full bg-amber-50 text-amber-600 flex items-center justify-center">
        <Lock class="size-[28px]" />
      </div>
      <div>
        <h2 class="text-[18px] font-bold text-[#0f172a]">Dashboard Privat Memerlukan Login</h2>
        <p class="text-[14px] text-[#64748b] mt-1 max-w-md mx-auto">
          Dashboard ini hanya dapat diakses oleh pengguna yang telah masuk ke dalam sistem Jogja Center.
        </p>
      </div>
      <button
        type="button"
        @click="router.push({ path: '/login', query: { redirect: route.fullPath } })"
        class="rounded-[8px] bg-[#2952cc] hover:bg-[#1d449e] px-[20px] py-[10px] text-[14px] font-medium text-white transition cursor-pointer shadow-xs"
      >
        Masuk ke Akun
      </button>
    </div>

    <!-- Embedded Dashboard Container matching Figma Node 1:5810 -->
    <div
      v-else
      class="w-full bg-white rounded-[12px] border border-[#e2e8f0] overflow-hidden shadow-xs flex flex-col relative"
    >
      <!-- Loading state during guest embedding handshake -->
      <div
        v-if="isEmbedding"
        class="absolute inset-0 bg-white/80 backdrop-blur-xs flex flex-col items-center justify-center z-10 space-y-2"
      >
        <Loader2 class="size-8 text-[#2952cc] animate-spin" />
        <span class="text-[13px] text-[#64748b] font-medium">Menghubungkan visualisasi Superset...</span>
      </div>

      <!-- Error notice if embedding failed -->
      <div
        v-if="embedError"
        class="p-4 bg-amber-50 border-b border-amber-200 text-amber-800 text-[13px] flex items-center justify-between"
      >
        <span>{{ embedError }}</span>
        <button
          type="button"
          @click="mountEmbeddedSuperset"
          class="underline hover:text-amber-900 font-medium ml-4 cursor-pointer"
        >
          Coba Lagi
        </button>
      </div>

      <!-- Superset Embedded SDK mount point -->
      <div
        v-if="embeddedDashboardId"
        ref="supersetContainerRef"
        class="w-full min-h-[820px] bg-white superset-embed-wrapper"
      ></div>

      <!-- Fallback standard iframe for non-guest-token URLs -->
      <iframe
        v-else-if="standardIframeUrl"
        :src="standardIframeUrl"
        class="w-full h-[820px] border-0 bg-white"
        loading="lazy"
        allowfullscreen
      ></iframe>

      <!-- Blank container when no superset ID / URL is provided -->
      <div
        v-else
        class="w-full h-[820px] bg-white"
      ></div>
    </div>
  </div>
</template>

<style scoped>
.superset-embed-wrapper :deep(iframe) {
  width: 100% !important;
  height: 820px !important;
  border: 0 !important;
  display: block;
}
</style>
