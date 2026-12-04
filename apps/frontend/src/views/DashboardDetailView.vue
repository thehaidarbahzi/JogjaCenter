<script setup lang="ts">
import { ref, computed, onMounted, watch, nextTick } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { embedDashboard } from '@superset-ui/embedded-sdk'
import { RefreshCw } from 'lucide-vue-next'
import { useAuth } from '@/composables/useAuth'
import { dashboardContentService } from '@/services/dashboardContentService'
import { supersetService } from '@/services/supersetService'
import errorCircleIcon from '@/assets/error-circle.svg'

const route = useRoute()
const router = useRouter()
const { isAuthenticated } = useAuth()

const topicParam = computed(() => (route.params.topic as string) || '')
const dashboardIdParam = computed(
  () => (route.params.dashboardId as string) || (route.params.id as string) || ''
)

const dynamicDashboard = ref<{
  id?: number
  name?: string
  description?: string
  visibility?: string
  superset_id?: string
} | null>(null)

function formatSlug(slug: string): string {
  if (!slug) return ''
  return slug
    .split('-')
    .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
    .join(' ')
}

const isKnownPrivateSlug = computed(() => {
  const p = dashboardIdParam.value.toLowerCase()
  return (
    p === 'evaluasi-kinerja' ||
    p === 'evaluasi-kinerja-pariwisata' ||
    p.includes('kinerja') ||
    p.includes('internal') ||
    p.includes('private')
  )
})

const isPublic = computed(() => {
  if (dynamicDashboard.value?.visibility) {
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
  if (raw) {
    const match = raw.match(/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i)
    if (match) {
      return match[0]
    }
  }
  return ''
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
  return 'https://superset-production-72b1d701.up.railway.app'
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
    const guestInfo = await supersetService
      .fetchGuestToken(embeddedDashboardId.value, dynamicDashboard.value?.id)
      .catch((err) => {
        console.warn('Backend fetchGuestToken error:', err)
        return null
      })
    const activeDomain = guestInfo?.superset_domain || supersetDomain.value
    let initialToken = guestInfo?.token || null

    if (!initialToken) {
      throw new Error('Gagal mendapatkan Guest Token dari backend. Periksa konfigurasi Superset di server.')
    }

    await embedDashboard({
      id: embeddedDashboardId.value,
      supersetDomain: activeDomain,
      mountPoint: supersetContainerRef.value,
      fetchGuestToken: async () => {
        if (initialToken) {
          const t = initialToken
          initialToken = null
          return t
        }
        const res = await supersetService.fetchGuestToken(embeddedDashboardId.value!, dynamicDashboard.value?.id)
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
      debug: false,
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

  let accessDenied = false

  try {
    const isNum = !isNaN(Number(id))
    if (isNum) {
      const item = await dashboardContentService.getById(id)
      if (item) {
        dynamicDashboard.value = {
          id: item.id,
          name: item.name,
          description: item.description,
          visibility: item.visibility,
          superset_id: item.superset_id,
        }
      }
    } else {
      const all = await dashboardContentService.getAll().catch(() => [])
      const matched = all.find(
        (item) =>
          String(item.id) === id ||
          item.name.toLowerCase().replace(/\s+/g, '-') === id.toLowerCase() ||
          item.name.toLowerCase() === id.toLowerCase()
      )
      if (matched) {
        dynamicDashboard.value = {
          id: matched.id,
          name: matched.name,
          description: matched.description,
          visibility: matched.visibility,
          superset_id: matched.superset_id,
        }
      }
    }
  } catch (err: any) {
    const status = err?.response?.status
    if (status === 401) {
      accessDenied = true
      router.replace({
        path: '/login',
        query: { redirect: route.fullPath },
      })
      return
    }
    if (status === 403) {
      accessDenied = true
      router.replace('/dashboard')
      return
    }
  }

  if (accessDenied) return
  if (!isPublic.value && !isAuthenticated.value) {
    enforceAuthForPrivate()
    return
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

watch(
  () => route.fullPath,
  async () => {
    await loadDynamicContent()
  }
)

onMounted(async () => {
  await loadDynamicContent()
  enforceAuthForPrivate()
})
</script>

<template>
  <div class="flex flex-col gap-[12px] max-w-[1200px] mx-auto selection:bg-blue-100 font-sans">
    <!-- Breadcrumb & Detail Heading (Figma 353:51630 - 353:51645) -->
    <div class="flex flex-col gap-[12px]">
      <nav class="text-[14px] leading-[20px] font-medium flex items-center gap-[8px] flex-wrap">
        <router-link to="/dashboard" class="text-[#64748b] hover:underline">Dashboard</router-link>
        <span class="text-[#64748b]">/</span>
        <router-link :to="`/dashboard/${topicParam}`" class="text-[#64748b] hover:underline capitalize">
          {{ formatSlug(topicParam) || 'Topik' }}
        </router-link>
        <span class="text-[#64748b]">/</span>
        <span class="text-[#0775c5]">{{ dashboardTitle }}</span>
      </nav>
      <div class="flex flex-col gap-[8px]">
        <div class="flex items-center gap-[8px] flex-wrap">
          <h1 class="text-[28px] font-semibold text-[#0f172a] leading-[36px]">
            {{ dashboardTitle }}
          </h1>
          <span
            class="inline-flex items-center px-[8px] py-[4px] text-[12px] font-normal leading-[18px] rounded-full"
            :class="isPublic ? 'bg-[#d6e9fd] text-[#0775c5]' : 'bg-[#f1f5f9] text-[#475569]'"
          >
            {{ isPublic ? 'Publik' : 'Privat' }}
          </span>
        </div>
        <p class="text-[14px] text-[#64748b] leading-[22px]">
          {{ description }}
        </p>
      </div>
    </div>

    <!-- Main Chart / Dashboard Container (Figma 353:51646: 750px min-height, 12px radius) -->
    <div
      class="bg-white rounded-[12px] border border-[#e2e8f0] overflow-hidden flex flex-col min-h-[750px] relative"
    >
      <!-- Visual Feedback Loading State -->
      <div
        v-if="isEmbedding"
        class="absolute inset-0 z-20 bg-white/80 backdrop-blur-xs flex flex-col items-center justify-center gap-3"
      >
        <div class="size-8 border-3 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
        <p class="text-[14px] font-medium text-[#0f172a]">Memuat visualisasi Superset / Preset...</p>
      </div>

      <!-- Superset Error State (Figma 353:51646 - 353:51654) -->
      <div
        v-if="embedError"
        class="flex-1 flex flex-col items-center justify-center gap-[16px] p-8 text-center"
      >
        <div class="size-[72px] rounded-full bg-[#ffdfdb] flex items-center justify-center shrink-0">
          <img :src="errorCircleIcon" alt="" width="32" height="32" class="shrink-0" />
        </div>
        <div class="flex flex-col items-center gap-[8px]">
          <h2 class="text-[16px] font-semibold leading-[24px] text-[#0f172a]">
            Dashboard tidak dapat dimuat
          </h2>
          <p class="text-[14px] font-normal leading-[22px] text-[#64748b] max-w-[545px]">
            Maaf, dashboard sedang tidak dapat ditampilkan. Silakan coba beberapa saat lagi.
          </p>
        </div>
        <button
          type="button"
          @click="mountEmbeddedSuperset"
          :disabled="isEmbedding"
          class="mt-1 inline-flex items-center gap-2 h-[44px] px-5 rounded-[8px] bg-[#2952cc] hover:bg-blue-700 text-white text-[14px] font-medium transition cursor-pointer disabled:opacity-60"
        >
          <RefreshCw class="size-4" :class="{ 'animate-spin': isEmbedding }" />
          <span>Muat Ulang</span>
        </button>
      </div>

      <!-- Embedded Superset / Preset Mount Point -->
      <div
        v-if="embeddedDashboardId"
        v-show="!embedError"
        ref="supersetContainerRef"
        class="w-full flex-1 min-h-[750px] flex flex-col [&>iframe]:w-full [&>iframe]:flex-1 [&>iframe]:min-h-[750px] [&>iframe]:border-0"
      ></div>

      <!-- Standard Fallback iframe if plain URL without UUID embed is provided -->
      <iframe
        v-else-if="standardIframeUrl"
        :src="standardIframeUrl"
        title="Superset Visualisasi"
        class="w-full flex-1 min-h-[750px] border-0"
        allowfullscreen
      ></iframe>

      <!-- Fallback Mock / Placeholder State (Matching Figma Chart Card) -->
      <div
        v-else
        class="flex-1 flex flex-col items-center justify-center p-8 text-center bg-slate-50/50"
      >
        <div class="max-w-md space-y-3">
          <div class="size-12 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center mx-auto">
            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
          </div>
          <h3 class="font-semibold text-[16px] text-[#0f172a]">Visualisasi Belum Dihubungkan</h3>
          <p class="text-[13px] text-[#64748b]">
            ID visualisasi Superset atau Preset belum disematkan pada data konten menu ini. Anda dapat mengaturnya melalui menu
            <router-link to="/admin/dashboards" class="text-[#2952cc] underline">Kelola Dashboard</router-link>.
          </p>
        </div>
      </div>
    </div>
  </div>
</template>
