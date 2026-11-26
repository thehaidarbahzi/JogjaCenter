<script setup lang="ts">
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { usePreferencesStore } from '@/stores/preferencesStore'
import tuguJpg from '@/assets/tugu.jpg'

const router = useRouter()
const preferencesStore = usePreferencesStore()

const isBannerEnabled = computed(() => preferencesStore.banner.isEnabled !== false)

const heroTitle = computed(() => {
  return preferencesStore.banner.title || 'Pusat Monitoring dan Informasi Jogja Center'
})

const heroDescription = computed(() => {
  return (
    preferencesStore.banner.description ||
    'Pantau perkembangan Daerah Istimewa Yogyakarta dan temukan informasi publik yang akurat, terintegrasi, serta mudah dipahami dalam satu pusat data.'
  )
})

const heroCtaText = computed(() => {
  return preferencesStore.banner.ctaText || 'Lihat Dashboard'
})

const heroImage = computed(() => {
  return preferencesStore.banner.imageUrl || tuguJpg
})

const buttonColor = computed(() => {
  return preferencesStore.warna.secondary || '#2952cc'
})

function handleGoToDashboard() {
  const link = (preferencesStore.banner.ctaLink || '/dashboard').trim()
  if (link.startsWith('http://') || link.startsWith('https://')) {
    window.open(link, '_blank', 'noopener,noreferrer')
    return
  }
  router.push(link.startsWith('/') ? link : `/${link}`)
}
</script>

<template>
  <div
    class="flex-1 flex items-center w-full min-h-[calc(100vh-64px-316px)] transition-colors"
    :style="{ backgroundColor: preferencesStore.warna.bgColor || '#f8fafc' }"
  >
    <!-- Hero Container (Figma 1:4631: px-[80px] py-[96px], gap-[80px]) -->
    <div
      v-if="isBannerEnabled"
      class="w-full max-w-[1440px] mx-auto px-6 sm:px-12 lg:px-[80px] py-12 lg:py-[96px] flex flex-col lg:flex-row items-center justify-between gap-12 lg:gap-[80px]"
    >
      <!-- Hero Copy (w-[560px], gap-[24px]) -->
      <div class="flex flex-col gap-[24px] items-start w-full lg:w-[560px] shrink-0">
        <h1
          class="font-semibold text-[28px] leading-[36px] transition-colors"
          :style="{ color: preferencesStore.warna.textColor || '#0f172a' }"
        >
          {{ heroTitle }}
        </h1>
        <p
          class="font-normal text-[16px] leading-[26px] transition-colors"
          :style="{ color: preferencesStore.warna.textColor || '#475569', opacity: preferencesStore.warna.textColor ? 0.85 : 1 }"
        >
          {{ heroDescription }}
        </p>
        <button
          type="button"
          @click="handleGoToDashboard"
          class="w-[196px] h-[48px] rounded-[8px] text-white font-medium text-[14px] leading-[20px] transition cursor-pointer flex items-center justify-center shadow-xs hover:brightness-110 active:brightness-95"
          :style="{ backgroundColor: buttonColor }"
        >
          {{ heroCtaText }} &nbsp;→
        </button>
      </div>

      <!-- Hero Illustration (tugu.jpg / custom uploaded banner image) -->
      <div class="flex-1 w-full flex items-center justify-center min-w-px">
        <img
          :src="heroImage"
          alt="Banner Jogja Center"
          class="w-full max-w-[560px] h-[444px] rounded-[16px] object-cover shadow-md select-none border border-[#e2e8f0]"
        />
      </div>
    </div>

    <!-- Fallback when Hero Banner is disabled (keeps / and Footer reachable) -->
    <div
      v-else
      class="w-full max-w-[1440px] mx-auto px-6 sm:px-12 lg:px-[80px] py-16 flex flex-col items-start gap-[20px]"
    >
      <h1
        class="font-semibold text-[28px] leading-[36px] transition-colors"
        :style="{ color: preferencesStore.warna.textColor || '#0f172a' }"
      >
        {{ preferencesStore.identitas.appName || 'Jogja Center' }}
      </h1>
      <p
        class="font-normal text-[16px] leading-[26px] max-w-[640px] transition-colors"
        :style="{ color: preferencesStore.warna.textColor || '#475569', opacity: preferencesStore.warna.textColor ? 0.85 : 1 }"
      >
        {{ preferencesStore.identitas.institutionName || heroDescription }}
      </p>
      <button
        type="button"
        @click="handleGoToDashboard"
        class="w-[196px] h-[48px] rounded-[8px] text-white font-medium text-[14px] leading-[20px] transition cursor-pointer flex items-center justify-center shadow-xs hover:brightness-110 active:brightness-95"
        :style="{ backgroundColor: buttonColor }"
      >
        {{ heroCtaText }} &nbsp;→
      </button>
    </div>
  </div>
</template>
