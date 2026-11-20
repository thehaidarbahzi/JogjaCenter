<script setup lang="ts">
import { computed, watchEffect } from 'vue'
import { useRouter } from 'vue-router'
import { usePreferencesStore } from '@/stores/preferencesStore'
import tuguJpg from '@/assets/tugu.jpg'

const router = useRouter()
const preferencesStore = usePreferencesStore()

watchEffect(() => {
  if (preferencesStore.isLoaded && preferencesStore.banner.isEnabled === false) {
    router.replace('/dashboard')
  }
})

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
  router.push('/dashboard')
}
</script>

<template>
  <div
    class="flex-1 flex items-center w-full min-h-[calc(100vh-64px-316px)] transition-colors"
    :style="{ backgroundColor: preferencesStore.warna.bgColor || '#f8fafc' }"
  >
    <!-- Hero Container (Figma 1:4631: px-[80px] py-[96px], gap-[80px]) -->
    <div class="w-full max-w-[1440px] mx-auto px-6 sm:px-12 lg:px-[80px] py-12 lg:py-[96px] flex flex-col lg:flex-row items-center justify-between gap-12 lg:gap-[80px]">
      <!-- Hero Copy (w-[560px], gap-[24px]) -->
      <div class="flex flex-col gap-[24px] items-start w-full lg:w-[560px] shrink-0">
        <h1
          class="font-semibold text-[28px] leading-[36px] tracking-tight transition-colors"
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
      <div class="flex-1 w-full flex items-center justify-center lg:justify-end min-w-px">
        <img
          :src="heroImage"
          alt="Banner Jogja Center"
          class="w-full max-w-[480px] h-auto rounded-[16px] object-cover shadow-md select-none border border-slate-200"
        />
      </div>
    </div>
  </div>
</template>
