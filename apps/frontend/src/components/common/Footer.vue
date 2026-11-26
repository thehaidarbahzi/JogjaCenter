<script setup lang="ts">
import { computed } from 'vue'
import { Mail, Phone, MapPin, Instagram, Youtube } from 'lucide-vue-next'
import { usePreferencesStore } from '@/stores/preferencesStore'

const preferencesStore = usePreferencesStore()

function normalizeSocialHref(raw?: string): string {
  const val = (raw || '').trim()
  if (!val) return ''
  return val.startsWith('http://') || val.startsWith('https://') ? val : `https://${val}`
}

const instagramHref = computed(() => normalizeSocialHref(preferencesStore.footer.instagram))
const youtubeHref = computed(() => normalizeSocialHref(preferencesStore.footer.youtube))
</script>

<template>
  <footer
    class="text-white flex flex-col items-start w-full mt-auto transition-colors"
    :style="{ backgroundColor: preferencesStore.warna.primary || '#0f2260' }"
  >
    <!-- Footer Content (Figma: h-[228px] px-[80px] pt-[40px] pb-[32px]) -->
    <div class="flex flex-col md:flex-row justify-between items-start px-6 lg:px-[80px] pt-[40px] pb-[32px] w-full gap-8">
      <!-- Footer Brand -->
      <div class="flex flex-col gap-[12px] items-start w-full max-w-[430px]">
        <p class="font-semibold text-[16px] leading-[24px] text-white whitespace-nowrap">
          {{ preferencesStore.footer.title || preferencesStore.identitas.appName || 'Jogja Center' }}
        </p>
        <p class="font-normal text-[14px] leading-[22px] text-white">
          {{ preferencesStore.identitas.institutionName || 'Pusat monitoring dan informasi' }}
        </p>
        <p class="font-normal text-[12px] leading-[18px] text-[#e2e8f0] max-w-[410px]">
          {{ preferencesStore.footer.description || 'Mendukung layanan publik yang transparan, responsif, dan berbasis data untuk masyarakat Daerah Istimewa Yogyakarta.' }}
        </p>
        <div v-if="instagramHref || youtubeHref" class="flex gap-[8px] items-center pt-1">
          <a
            v-if="instagramHref"
            :href="instagramHref"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="Instagram"
            class="bg-[#183278] hover:bg-white/20 flex items-center justify-center rounded-full size-[32px] transition shrink-0"
          >
            <Instagram class="size-[15px] text-white" />
          </a>
          <a
            v-if="youtubeHref"
            :href="youtubeHref"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="YouTube"
            class="bg-[#183278] hover:bg-white/20 flex items-center justify-center rounded-full size-[32px] transition shrink-0"
          >
            <Youtube class="size-[15px] text-white" />
          </a>
        </div>
      </div>

      <!-- Footer / Kontak -->
      <div class="flex flex-col gap-[12px] items-start w-full max-w-[600px]">
        <p class="font-semibold text-[16px] leading-[24px] text-white whitespace-nowrap">
          Informasi Kontak
        </p>
        <div class="flex gap-[12px] items-center w-full">
          <Mail class="size-[20px] text-white shrink-0" />
          <a
            :href="`mailto:${preferencesStore.footer.email || 'jogjacenter@jogjaprov.go.id'}`"
            class="font-normal text-[12px] leading-[18px] text-white hover:underline truncate"
          >
            {{ preferencesStore.footer.email || 'jogjacenter@jogjaprov.go.id' }}
          </a>
        </div>
        <div class="flex gap-[12px] items-center w-full">
          <Phone class="size-[20px] text-white shrink-0" />
          <a
            :href="`tel:${preferencesStore.footer.phone || '(0274) 562811'}`"
            class="font-normal text-[12px] leading-[18px] text-white hover:underline"
          >
            {{ preferencesStore.footer.phone || '(0274) 562811' }}
          </a>
        </div>
        <div class="flex gap-[12px] items-start w-full">
          <MapPin class="size-[20px] text-white shrink-0 mt-0.5" />
          <span class="font-normal text-[12px] leading-[18px] text-white">
            {{ preferencesStore.footer.address || 'Kompleks Kepatihan, Danurejan, Kota Yogyakarta, DIY 55213' }}
          </span>
        </div>
      </div>
    </div>

    <!-- Divider (h-px w-full, Figma: #183278) -->
    <div class="bg-[#183278] h-px w-full" />

    <!-- Footer Legal (h-[87px] px-[80px]) -->
    <div class="flex h-[87px] items-center px-6 lg:px-[80px] w-full">
      <p class="font-normal text-[12px] leading-[18px] text-white">
        {{ preferencesStore.footer.copyright || `© 2026 ${preferencesStore.identitas.appName || 'Jogja Center'}` }}
      </p>
    </div>
  </footer>
</template>
