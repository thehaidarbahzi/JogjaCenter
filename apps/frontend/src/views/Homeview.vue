<script setup lang="ts">
import { useRouter } from 'vue-router'
import monitoringPanelSvg from '@/assets/monitoring-panel.svg'

const router = useRouter()

function handleGoToDashboard() {
  router.push('/dashboard')
}
</script>

<template>
  <div class="flex-1 flex items-center bg-[#f8fafc] w-full min-h-[calc(100vh-64px-316px)]">
    <!-- Hero Container (Figma 1:4631: px-[80px] py-[96px], gap-[80px]) -->
    <div class="w-full max-w-[1440px] mx-auto px-6 sm:px-12 lg:px-[80px] py-12 lg:py-[96px] flex flex-col lg:flex-row items-center justify-between gap-12 lg:gap-[80px]">
      <!-- Hero Copy (w-[560px], gap-[24px]) -->
      <div class="flex flex-col gap-[24px] items-start w-full lg:w-[560px] shrink-0">
        <h1 class="font-semibold text-[28px] leading-[36px] text-[#0f172a] tracking-tight">
          Pusat Monitoring dan Informasi Jogja Center
        </h1>
        <p class="font-normal text-[16px] leading-[26px] text-[#475569]">
          Pantau perkembangan Daerah Istimewa Yogyakarta dan temukan informasi publik yang akurat, terintegrasi, serta mudah dipahami dalam satu pusat data.
        </p>
        <button
          type="button"
          @click="handleGoToDashboard"
          class="w-[196px] h-[48px] rounded-[8px] bg-[#2952cc] hover:bg-[#1d449e] active:bg-[#183884] text-white font-medium text-[14px] leading-[20px] transition cursor-pointer flex items-center justify-center shadow-xs"
        >
          Lihat Dashboard &nbsp;→
        </button>
      </div>

      <!-- Hero Illustration (Figma 1:4640: Monitoring panel) -->
      <div class="flex-1 w-full flex items-center justify-center lg:justify-end min-w-px">
        <img
          :src="monitoringPanelSvg"
          alt="Monitoring Panel"
          class="w-full max-w-[406px] h-auto select-none"
        />
      </div>
    </div>
  </div>
</template>
