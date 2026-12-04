<script setup lang="ts">
withDefaults(
  defineProps<{
    isOpen: boolean
    title: string
    message: string
    confirmText?: string
    cancelText?: string
    confirmVariant?: 'danger' | 'primary'
    isLoading?: boolean
  }>(),
  {
    confirmText: 'Hapus',
    cancelText: 'Batal',
    confirmVariant: 'danger',
    isLoading: false,
  }
)

const emit = defineEmits<{
  (e: 'confirm'): void
  (e: 'cancel'): void
}>()

function onBackdropClick(e: MouseEvent) {
  if (e.target === e.currentTarget) {
    emit('cancel')
  }
}
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="isOpen"
        class="fixed inset-0 bg-slate-900/50 z-50 flex items-center justify-center p-4"
        @click="onBackdropClick"
        role="dialog"
        aria-modal="true"
      >
        <div
          class="theme-surface-bg bg-white border border-slate-200 flex flex-col items-start overflow-hidden rounded-[12px] shadow-[0px_12px_32px_0px_rgba(15,23,42,0.1)] w-full max-w-[409px]"
          @click.stop
        >
          <!-- Modal Header (Figma 68px height) -->
          <div class="border-b border-slate-200 h-[68px] flex items-center justify-center w-full px-6">
            <h2 class="font-['Plus_Jakarta_Sans',sans-serif] font-semibold text-[25px] leading-[32px] text-slate-900 text-center">
              {{ title }}
            </h2>
          </div>

          <!-- Modal Body (Figma 82px min-height) -->
          <div class="min-h-[82px] py-4 flex items-center justify-center w-full px-6">
            <p class="font-normal text-[16px] leading-[26px] text-slate-900 text-center">
              {{ message }}
            </p>
          </div>

          <!-- Modal Footer (Figma 68px height) -->
          <div class="border-t border-slate-200 h-[68px] flex items-center justify-between px-6 w-full gap-4">
            <button
              type="button"
              :disabled="isLoading"
              @click="emit('cancel')"
              class="theme-surface-bg bg-white border border-[#ccd4e0] rounded-[8px] h-[48px] w-[120px] text-[#334054] text-[14px] font-medium hover:brightness-95 transition cursor-pointer flex items-center justify-center disabled:opacity-50"
            >
              {{ cancelText }}
            </button>
            <button
              type="button"
              :disabled="isLoading"
              @click="emit('confirm')"
              :class="[
                'rounded-[8px] h-[48px] w-[120px] text-white text-[14px] font-medium transition cursor-pointer flex items-center justify-center disabled:opacity-50',
                confirmVariant === 'primary'
                  ? 'bg-[#2952cc] hover:bg-blue-700'
                  : 'bg-[#d33027] hover:bg-[#b8261e]',
              ]"
            >
              <span v-if="isLoading">Memproses...</span>
              <span v-else>{{ confirmText }}</span>
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
