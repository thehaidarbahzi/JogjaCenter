<script setup lang="ts">
import Navbar from '@/components/common/Navbar.vue'
import Footer from '@/components/common/Footer.vue'
import { usePreferencesStore } from '@/stores/preferencesStore'

const preferencesStore = usePreferencesStore()
</script>

<template>
  <div
    class="min-h-screen flex flex-col antialiased font-sans transition-colors"
    :style="{ backgroundColor: preferencesStore.warna.bgColor || '#ffffff', color: preferencesStore.warna.textColor || '#0f172a' }"
  >
    <Navbar />
    <main class="flex-1 flex flex-col">
      <router-view />
    </main>
    <Footer />
  </div>
</template>
