<script setup lang="ts">
import { Mail, Phone, MapPin } from 'lucide-vue-next'
</script>

<template>
  <footer class="bg-[#0f2260] text-white flex flex-col items-start w-full mt-auto">
    <!-- Footer Content (Figma: h-[228px] px-[80px] pt-[40px] pb-[32px]) -->
    <div class="flex flex-col md:flex-row justify-between items-start px-6 lg:px-[80px] pt-[40px] pb-[32px] w-full gap-8">
      <!-- Footer Brand -->
      <div class="flex flex-col gap-[12px] items-start w-full max-w-[430px]">
        <p class="font-semibold text-[16px] leading-[24px] text-white whitespace-nowrap">
          Jogja Center
        </p>
        <p class="font-normal text-[14px] leading-[22px] text-white">
          Pusat monitoring dan informasi
        </p>
        <p class="font-normal text-[12px] leading-[18px] text-[#e2e8f0] max-w-[410px]">
          Mendukung layanan publik yang transparan, responsif, dan berbasis data untuk masyarakat Daerah Istimewa Yogyakarta.
        </p>
      </div>

      <!-- Footer / Kontak -->
      <div class="flex flex-col gap-[12px] items-start w-full max-w-[600px]">
        <p class="font-semibold text-[16px] leading-[24px] text-white whitespace-nowrap">
          Informasi Kontak
        </p>
        <div class="flex gap-[12px] items-center w-full">
          <Mail class="size-[20px] text-white shrink-0" />
          <span class="font-normal text-[12px] leading-[18px] text-white">
            jogjacenter@jogjaprov.go.id
          </span>
        </div>
        <div class="flex gap-[12px] items-center w-full">
          <Phone class="size-[20px] text-white shrink-0" />
          <span class="font-normal text-[12px] leading-[18px] text-white">
            (0274) 562811
          </span>
        </div>
        <div class="flex gap-[12px] items-start w-full">
          <MapPin class="size-[20px] text-white shrink-0 mt-0.5" />
          <span class="font-normal text-[12px] leading-[18px] text-white">
            Kompleks Kepatihan, Danurejan, Kota Yogyakarta, DIY 55213
          </span>
        </div>
      </div>
    </div>

    <!-- Divider (bg-[#183278] h-px w-full) -->
    <div class="bg-[#183278] h-px w-full" />

    <!-- Footer Legal (h-[87px] px-[80px]) -->
    <div class="flex h-[87px] items-center px-6 lg:px-[80px] w-full">
      <p class="font-normal text-[12px] leading-[18px] text-white">
        © 2026 Jogja Center
      </p>
    </div>
  </footer>
</template>
