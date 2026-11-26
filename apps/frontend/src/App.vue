<script setup lang="ts">
import { onMounted } from 'vue'
import { usePreferencesStore } from '@/stores/preferencesStore'
import { refreshAuthPermissions } from '@/composables/useAuth'

const preferencesStore = usePreferencesStore()

onMounted(async () => {
  await Promise.all([
    preferencesStore.loadPreferences(),
    refreshAuthPermissions(true),
  ])
})
</script>

<template>
  <RouterView />
</template>
