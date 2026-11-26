<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { Check, ChevronDown } from 'lucide-vue-next'

export interface SelectOption {
  label: string
  value: string | number | null
  disabled?: boolean
}

const props = withDefaults(
  defineProps<{
    modelValue: string | number | null | undefined
    options: Array<SelectOption | string>
    placeholder?: string
    disabled?: boolean
    error?: boolean
    id?: string
    ariaLabel?: string
    triggerClass?: string
    menuClass?: string
  }>(),
  {
    placeholder: 'Pilih opsi',
    disabled: false,
    error: false,
    id: undefined,
    ariaLabel: undefined,
    triggerClass: '',
    menuClass: '',
  }
)

const emit = defineEmits<{
  (e: 'update:modelValue', value: string | number | null): void
  (e: 'change', value: string | number | null): void
}>()

const uid = `base-select-${Math.random().toString(36).slice(2, 9)}`
const listboxId = `${uid}-listbox`

const triggerRef = ref<HTMLButtonElement | null>(null)
const menuRef = ref<HTMLDivElement | null>(null)
const isOpen = ref(false)
const highlightedIndex = ref(-1)
const menuStyle = ref<Record<string, string>>({})

const normalizedOptions = computed<SelectOption[]>(() =>
  props.options.map((opt) =>
    typeof opt === 'string' ? { label: opt, value: opt } : opt
  )
)

const selectedIndex = computed(() =>
  normalizedOptions.value.findIndex((opt) => opt.value === props.modelValue)
)

const selectedOption = computed(() =>
  selectedIndex.value >= 0 ? normalizedOptions.value[selectedIndex.value] : null
)

const activeOptionId = computed(() =>
  isOpen.value && highlightedIndex.value >= 0
    ? `${uid}-opt-${highlightedIndex.value}`
    : undefined
)

const getFirstEnabledIndex = (from = 0, step: 1 | -1 = 1) => {
  const opts = normalizedOptions.value
  if (!opts.length) return -1
  for (let i = 0; i < opts.length; i++) {
    const idx = (from + i * step + opts.length) % opts.length
    if (!opts[idx].disabled) return idx
  }
  return -1
}

const updatePosition = () => {
  if (!triggerRef.value) return
  const rect = triggerRef.value.getBoundingClientRect()
  const gap = 4
  const maxMenuHeight = 260
  const spaceBelow = window.innerHeight - rect.bottom - gap
  const spaceAbove = rect.top - gap
  const openUpwards = spaceBelow < 180 && spaceAbove > spaceBelow
  const maxHeight = Math.max(
    120,
    Math.min(maxMenuHeight, (openUpwards ? spaceAbove : spaceBelow) - 8)
  )

  menuStyle.value = {
    left: `${rect.left}px`,
    width: `${rect.width}px`,
    maxHeight: `${maxHeight}px`,
    ...(openUpwards
      ? { bottom: `${window.innerHeight - rect.top + gap}px`, top: 'auto' }
      : { top: `${rect.bottom + gap}px`, bottom: 'auto' }),
  }
}

const scrollHighlightedIntoView = () => {
  if (!menuRef.value || highlightedIndex.value < 0) return
  const el = menuRef.value.querySelector<HTMLElement>(
    `#${uid}-opt-${highlightedIndex.value}`
  )
  el?.scrollIntoView({ block: 'nearest' })
}

const openMenu = async () => {
  if (props.disabled || !normalizedOptions.value.length) return
  isOpen.value = true
  highlightedIndex.value =
    selectedIndex.value >= 0 && !normalizedOptions.value[selectedIndex.value]?.disabled
      ? selectedIndex.value
      : getFirstEnabledIndex(0, 1)
  await nextTick()
  updatePosition()
  scrollHighlightedIntoView()
}

const closeMenu = (restoreFocus = false) => {
  isOpen.value = false
  highlightedIndex.value = -1
  if (restoreFocus) {
    triggerRef.value?.focus()
  }
}

const toggleMenu = () => {
  if (isOpen.value) {
    closeMenu()
  } else {
    void openMenu()
  }
}

const selectOption = (option: SelectOption) => {
  if (option.disabled) return
  emit('update:modelValue', option.value)
  emit('change', option.value)
  closeMenu(true)
}

const moveHighlight = (step: 1 | -1) => {
  const start =
    highlightedIndex.value >= 0
      ? highlightedIndex.value + step
      : step === 1
      ? 0
      : normalizedOptions.value.length - 1
  const next = getFirstEnabledIndex(start, step)
  if (next >= 0) {
    highlightedIndex.value = next
    scrollHighlightedIntoView()
  }
}

const handleKeydown = (e: KeyboardEvent) => {
  if (props.disabled) return

  switch (e.key) {
    case 'ArrowDown':
      e.preventDefault()
      if (!isOpen.value) {
        void openMenu()
      } else {
        moveHighlight(1)
      }
      break
    case 'ArrowUp':
      e.preventDefault()
      if (!isOpen.value) {
        void openMenu()
      } else {
        moveHighlight(-1)
      }
      break
    case 'Home':
      if (isOpen.value) {
        e.preventDefault()
        const first = getFirstEnabledIndex(0, 1)
        if (first >= 0) {
          highlightedIndex.value = first
          scrollHighlightedIntoView()
        }
      }
      break
    case 'End':
      if (isOpen.value) {
        e.preventDefault()
        const last = getFirstEnabledIndex(normalizedOptions.value.length - 1, -1)
        if (last >= 0) {
          highlightedIndex.value = last
          scrollHighlightedIntoView()
        }
      }
      break
    case 'Enter':
    case ' ':
      e.preventDefault()
      if (!isOpen.value) {
        void openMenu()
      } else if (
        highlightedIndex.value >= 0 &&
        normalizedOptions.value[highlightedIndex.value]
      ) {
        selectOption(normalizedOptions.value[highlightedIndex.value])
      }
      break
    case 'Escape':
      if (isOpen.value) {
        e.preventDefault()
        closeMenu(true)
      }
      break
    case 'Tab':
      if (isOpen.value) {
        closeMenu(false)
      }
      break
  }
}

const handlePointerDownOutside = (e: MouseEvent) => {
  if (!isOpen.value) return
  const target = e.target as Node | null
  if (
    target &&
    !triggerRef.value?.contains(target) &&
    !menuRef.value?.contains(target)
  ) {
    closeMenu(false)
  }
}

const handleViewportChange = () => {
  if (isOpen.value) {
    updatePosition()
  }
}

watch(isOpen, (open) => {
  if (open) {
    window.addEventListener('mousedown', handlePointerDownOutside, true)
    window.addEventListener('scroll', handleViewportChange, true)
    window.addEventListener('resize', handleViewportChange)
  } else {
    window.removeEventListener('mousedown', handlePointerDownOutside, true)
    window.removeEventListener('scroll', handleViewportChange, true)
    window.removeEventListener('resize', handleViewportChange)
  }
})

onBeforeUnmount(() => {
  window.removeEventListener('mousedown', handlePointerDownOutside, true)
  window.removeEventListener('scroll', handleViewportChange, true)
  window.removeEventListener('resize', handleViewportChange)
})
</script>

<template>
  <div class="relative w-full">
    <button
      ref="triggerRef"
      :id="id"
      type="button"
      role="combobox"
      :aria-label="ariaLabel"
      :aria-expanded="isOpen"
      :aria-controls="listboxId"
      aria-haspopup="listbox"
      :aria-activedescendant="activeOptionId"
      :disabled="disabled"
      @click="toggleMenu"
      @keydown="handleKeydown"
      :class="[
        'w-full h-[48px] rounded-[8px] border bg-white px-[16px] pr-[38px] text-left text-[14px] leading-[22px] transition flex items-center justify-between shadow-xs focus:outline-none relative',
        disabled
          ? 'bg-[#f8fafc] border-[#e2e8f0] text-[#94a3b8] cursor-not-allowed opacity-75'
          : 'cursor-pointer',
        !disabled && isOpen
          ? 'border-[#2952cc] ring-2 ring-[#2952cc]/15'
          : !disabled && error
          ? 'border-[#d33027]'
          : !disabled
          ? 'border-[#e2e8f0] hover:border-[#cbd5e1] focus:border-[#2952cc]'
          : '',
        selectedOption ? 'text-[#0f172a]' : 'text-[#64748b]',
        triggerClass,
      ]"
    >
      <span class="truncate">
        {{ selectedOption ? selectedOption.label : placeholder }}
      </span>
      <ChevronDown
        :class="[
          'size-[16px] absolute right-[14px] top-1/2 -translate-y-1/2 pointer-events-none transition-transform duration-150',
          isOpen ? 'rotate-180 text-[#2952cc]' : 'text-[#64748b]',
        ]"
      />
    </button>

    <Teleport to="body">
      <div
        v-if="isOpen"
        ref="menuRef"
        :id="listboxId"
        role="listbox"
        :aria-label="ariaLabel"
        :style="menuStyle"
        :class="[
          'fixed z-[100] rounded-[10px] border border-[#e2e8f0] bg-white py-1.5 shadow-[0px_10px_28px_rgba(15,23,42,0.12)] overflow-y-auto focus:outline-none',
          menuClass,
        ]"
      >
        <div
          v-for="(option, index) in normalizedOptions"
          :key="`${String(option.value)}-${index}`"
          :id="`${uid}-opt-${index}`"
          role="option"
          :aria-selected="option.value === modelValue"
          :aria-disabled="option.disabled ? 'true' : undefined"
          @mouseenter="!option.disabled && (highlightedIndex = index)"
          @mousedown.prevent
          @click="selectOption(option)"
          :class="[
            'px-[14px] py-[9px] text-[14px] leading-[20px] flex items-center justify-between gap-2 transition select-none',
            option.disabled
              ? 'opacity-45 cursor-not-allowed text-[#94a3b8]'
              : 'cursor-pointer',
            option.value === modelValue
              ? 'bg-[#eaf0ff] text-[#0f2260] font-medium'
              : highlightedIndex === index && !option.disabled
              ? 'bg-[#f8fafc] text-[#0f172a]'
              : !option.disabled
              ? 'text-[#334155]'
              : '',
          ]"
        >
          <span class="truncate">{{ option.label }}</span>
          <Check
            v-if="option.value === modelValue"
            class="size-[16px] text-[#2952cc] shrink-0 stroke-[2.25]"
          />
        </div>
      </div>
    </Teleport>
  </div>
</template>
