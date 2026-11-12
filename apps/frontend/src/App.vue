<script setup lang="ts">
import { onMounted } from 'vue'
import { usePreferencesStore } from '@/stores/preferencesStore'

const preferencesStore = usePreferencesStore()

onMounted(async () => {
  await preferencesStore.loadPreferences()
})
</script>

<template>
  <RouterView />
</template>
