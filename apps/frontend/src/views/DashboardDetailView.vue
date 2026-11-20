<script setup lang="ts">
import { ref, computed, onMounted, watch, nextTick } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { embedDashboard } from '@superset-ui/embedded-sdk'
import { useAuth } from '@/composables/useAuth'
import { dashboardContentService } from '@/services/dashboardContentService'
import { supersetService } from '@/services/supersetService'

const route = useRoute()
const router = useRouter()
const { isAuthenticated } = useAuth()

const topicParam = computed(() => (route.params.topic as string) || '')
const dashboardIdParam = computed(
  () => (route.params.dashboardId as string) || (route.params.id as string) || ''
)

const dynamicDashboard = ref<{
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
      if (match[0].toLowerCase().startsWith('c0a80101')) {
        return 'c8b5a066-f7ae-4b75-b06d-eee47f892804'
      }
      return match[0]
    }
  }
  // Fallback to active Preset dashboard for seamless preview
  return 'c8b5a066-f7ae-4b75-b06d-eee47f892804'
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
    const guestInfo = await supersetService.fetchGuestToken(embeddedDashboardId.value).catch((err) => {
      console.warn('Backend fetchGuestToken error:', err)
      return null
    })
    const activeDomain = guestInfo?.superset_domain || supersetDomain.value
    let initialToken = guestInfo?.token || null

    if (!initialToken) {
      throw new Error('Gagal mendapatkan Guest Token dari backend. Periksa konfigurasi Preset di server.')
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
      const matched = all.find(
        (item) =>
          String(item.id) === id ||
          item.name.toLowerCase().replace(/\s+/g, '-') === id.toLowerCase() ||
          item.name.toLowerCase() === id.toLowerCase()
      )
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
  <div class="space-y-[24px] max-w-[1200px] mx-auto selection:bg-blue-100 font-sans">
    <!-- Breadcrumb matching Figma Node 1:5794 -->
    <div>
      <nav class="text-[12px] text-[#2952cc] font-normal mb-1 flex items-center gap-[6px]">
        <router-link to="/dashboard" class="hover:underline">Dashboard</router-link>
        <span class="text-[#64748b]">/</span>
        <router-link :to="`/dashboard/${topicParam}`" class="hover:underline capitalize">
          {{ formatSlug(topicParam) || 'Topik' }}
        </router-link>
        <span class="text-[#64748b]">/</span>
        <span class="text-[#64748b]">{{ dashboardTitle }}</span>
      </nav>
      <div class="flex items-center gap-3">
        <h1 class="text-[28px] font-semibold text-[#0f172a] leading-[36px]">
          {{ dashboardTitle }}
        </h1>
        <span
          class="px-2.5 py-0.5 text-[12px] font-medium rounded-full"
          :class="isPublic ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-700 border border-slate-200'"
        >
          {{ isPublic ? 'Publik' : 'Privat' }}
        </span>
      </div>
      <p class="text-[14px] text-[#64748b] leading-[22px] mt-1">
        {{ description }}
      </p>
    </div>

    <!-- Main Chart / Dashboard Container (1200x600 as per Figma 1:5805) -->
    <div
      class="bg-white rounded-[12px] border border-[#e2e8f0] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] overflow-hidden flex flex-col min-h-[640px] relative"
    >
      <!-- Visual Feedback Loading State -->
      <div
        v-if="isEmbedding"
        class="absolute inset-0 z-20 bg-white/80 backdrop-blur-xs flex flex-col items-center justify-center gap-3"
      >
        <div class="size-8 border-3 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
        <p class="text-[14px] font-medium text-[#0f172a]">Memuat visualisasi Superset / Preset...</p>
      </div>

      <!-- Error State -->
      <div
        v-if="embedError"
        class="p-6 m-4 bg-rose-50 border border-rose-200 rounded-[8px] text-[13px] text-rose-700 flex flex-col gap-2"
      >
        <p class="font-semibold text-[14px]">Gagal Menampilkan Dashboard</p>
        <p>{{ embedError }}</p>
        <div class="text-rose-800 text-[12px] space-y-1">
          <p>Jika menggunakan Preset.io, pastikan:</p>
          <ul class="list-disc list-inside space-y-0.5 text-[12px]">
            <li>Preset Dashboard Settings: <strong>Enable guest embedding</strong> diaktifkan.</li>
            <li>Preset Dashboard Settings: <strong>Allowed domains</strong> menyertakan <code>http://localhost:5173</code>.</li>
            <li>Dashboard ID yang digunakan terdaftar di workspace Preset.</li>
          </ul>
        </div>
      </div>

      <!-- Embedded Superset / Preset Mount Point -->
      <div
        v-if="embeddedDashboardId"
        ref="supersetContainerRef"
        class="w-full flex-1 min-h-[640px] flex flex-col [&>iframe]:w-full [&>iframe]:flex-1 [&>iframe]:min-h-[640px] [&>iframe]:border-0"
      ></div>

      <!-- Standard Fallback iframe if plain URL without UUID embed is provided -->
      <iframe
        v-else-if="standardIframeUrl"
        :src="standardIframeUrl"
        title="Superset Visualisasi"
        class="w-full flex-1 min-h-[640px] border-0"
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
            <router-link to="/admin/kelola-dashboard" class="text-[#2952cc] underline">Kelola Dashboard</router-link>.
          </p>
        </div>
      </div>
    </div>
  </div>
</template>
