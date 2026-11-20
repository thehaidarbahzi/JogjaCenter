<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import {
  AlertCircle,
  CheckCircle2,
  UploadCloud,
  ShieldCheck,
  ChevronDown,
  RotateCcw,
  Loader2,
  AlertTriangle,
} from 'lucide-vue-next'
import logoDefault from '@/assets/logo.svg'
import tuguDefault from '@/assets/tugu.jpg'
import { preferenceService, type PreferenceItem } from '@/services/preferenceService'
import { usePreferencesStore, resolveAssetUrl } from '@/stores/preferencesStore'

type PreferenceTab = 'identitas' | 'warna' | 'banner' | 'footer' | 'metadata'
const activeTab = ref<PreferenceTab>('identitas')

const isSaving = ref(false)
const saveSuccess = ref(false)
const saveError = ref('')
const uploadErrorMessage = ref('')
const isDirty = ref(false)
const prefList = ref<PreferenceItem[]>([])
const preferencesStore = usePreferencesStore()

const logoInputRef = ref<HTMLInputElement | null>(null)
const faviconInputRef = ref<HTMLInputElement | null>(null)
const bannerInputRef = ref<HTMLInputElement | null>(null)

const pendingLogoFile = ref<File | null>(null)
const pendingFaviconFile = ref<File | null>(null)
const pendingBannerFile = ref<File | null>(null)

const isUploadingLogo = ref(false)
const isUploadingFavicon = ref(false)
const isUploadingBanner = ref(false)
const isUploadingAny = computed(
  () => isUploadingLogo.value || isUploadingFavicon.value || isUploadingBanner.value
)

// 1. Identitas Form
const initialIdentitas = {
  appName: 'Jogja Center',
  institutionName: 'Pemerintah Daerah Daerah Istimewa Yogyakarta',
  logoUrl: '',
  logoName: 'logo-jogjacenter.svg',
  logoSize: '184 KB',
  faviconUrl: '',
  faviconName: 'favicon.ico',
  faviconSize: '12 KB',
}
const identitasForm = ref({ ...initialIdentitas })

// 2. Warna Form
const initialWarna = {
  primary: '#0F2260',
  secondary: '#2952CC',
  textColor: '#0f172a',
  bgColor: '#F8FAFC',
}
const warnaForm = ref({ ...initialWarna })

const suggestedPalettes = [
  { name: 'Navy Jogja', hex: '#0F2260' },
  { name: 'Biru Utama', hex: '#2952CC' },
  { name: 'Gold Keraton', hex: '#C9971C' },
  { name: 'Hijau Layanan', hex: '#16815D' },
  { name: 'Merah Aksen', hex: '#D33027' },
  { name: 'Slate Netral', hex: '#64748B' },
]

function applySuggestedPrimary(colorHex: string) {
  warnaForm.value.primary = colorHex
  markDirty()
}

const colorHexValid = computed(() => {
  const hexRegex = /^#([0-9A-Fa-f]{6})$/
  return (
    hexRegex.test(warnaForm.value.primary) &&
    hexRegex.test(warnaForm.value.secondary) &&
    hexRegex.test(warnaForm.value.textColor) &&
    hexRegex.test(warnaForm.value.bgColor)
  )
})

// 3. Banner Form (Tab 'Home')
const initialBanner = {
  title: 'Pusat Monitoring dan Informasi Jogja Center',
  description:
    'Pantau perkembangan Daerah Istimewa Yogyakarta dan temukan informasi publik yang akurat, terintegrasi, serta mudah dipahami dalam satu pusat data.',
  ctaText: 'Lihat Dashboard',
  isEnabled: true,
  imageUrl: '',
  imageName: 'tugu.jpg',
  imageSize: '37 KB',
}
const bannerForm = ref({ ...initialBanner })

// 4. Footer Form
const initialFooter = {
  title: 'Jogja Center',
  description:
    'Portal data terpadu untuk mendukung transparansi dan layanan publik Daerah Istimewa Yogyakarta.',
  instagram: 'instagram.com/humas_jogja',
  youtube: 'youtube.com/@PemdaDIY',
  address:
    'Kompleks Kepatihan, Danurejan, Kota Yogyakarta, Daerah Istimewa Yogyakarta 55213',
  phone: '(0274) 562811',
  email: 'jogjacenter@jogjaprov.go.id',
  copyright: '© 2026 Pemerintah Daerah Daerah Istimewa Yogyakarta',
}
const footerForm = ref({ ...initialFooter })

// 5. Metadata Form
const initialMetadata = {
  title: 'Jogja Center — Portal Data Terpadu DIY',
  description:
    'Portal data terpadu Pemerintah Daerah Daerah Istimewa Yogyakarta untuk mengakses dashboard dan informasi publik terkini.',
  keywords: 'data jogja, dashboard publik, pemda diy',
}
const metadataForm = ref({ ...initialMetadata })

function populateFromList(list: PreferenceItem[]) {
  const loadedSections = new Set<string>()

  for (const item of list) {
    // 1. JSON-based keys (saved by PreferencesView)
    try {
      const parsed = JSON.parse(item.value)
      if (typeof parsed === 'object' && parsed !== null) {
        if (item.key === 'identitas') {
          identitasForm.value = { ...identitasForm.value, ...parsed }
          if (identitasForm.value.logoUrl) identitasForm.value.logoUrl = resolveAssetUrl(identitasForm.value.logoUrl)
          if (identitasForm.value.faviconUrl) identitasForm.value.faviconUrl = resolveAssetUrl(identitasForm.value.faviconUrl)
          loadedSections.add('identitas')
          continue
        } else if (item.key === 'warna') {
          warnaForm.value = { ...warnaForm.value, ...parsed }
          loadedSections.add('warna')
          continue
        } else if (item.key === 'banner') {
          bannerForm.value = { ...bannerForm.value, ...parsed }
          if (bannerForm.value.imageUrl) bannerForm.value.imageUrl = resolveAssetUrl(bannerForm.value.imageUrl)
          loadedSections.add('banner')
          continue
        } else if (item.key === 'footer') {
          footerForm.value = { ...footerForm.value, ...parsed }
          loadedSections.add('footer')
          continue
        } else if (item.key === 'metadata') {
          metadataForm.value = { ...metadataForm.value, ...parsed }
          loadedSections.add('metadata')
          continue
        }
      }
    } catch {
      // not JSON, fallback to flat keys below
    }
  }

  // 2. Flat legacy keys fallback only if section was not loaded via JSON
  for (const item of list) {
    if (!loadedSections.has('banner')) {
      if (item.key === 'banner_title' && item.value) bannerForm.value.title = item.value
      else if (item.key === 'banner_description' && item.value) bannerForm.value.description = item.value
      else if (item.key === 'banner_ctaText' && item.value) bannerForm.value.ctaText = item.value
      else if (item.key === 'banner_imageUrl' && item.value) bannerForm.value.imageUrl = resolveAssetUrl(item.value)
    }

    if (!loadedSections.has('identitas')) {
      if (item.key === 'identitas_appName' && item.value) identitasForm.value.appName = item.value
      else if (item.key === 'identitas_logoUrl' && item.value) identitasForm.value.logoUrl = resolveAssetUrl(item.value)
      else if (item.key === 'identitas_faviconUrl' && item.value) identitasForm.value.faviconUrl = resolveAssetUrl(item.value)
    }

    if (!loadedSections.has('warna')) {
      if (item.key === 'warna_primary' && item.value) warnaForm.value.primary = item.value
      else if (item.key === 'warna_secondary' && item.value) warnaForm.value.secondary = item.value
      else if (item.key === 'warna_textColor' && item.value) warnaForm.value.textColor = item.value
      else if (item.key === 'warna_bgColor' && item.value) warnaForm.value.bgColor = item.value
    }

    if (!loadedSections.has('footer')) {
      if (item.key === 'footer_title' && item.value) footerForm.value.title = item.value
      else if (item.key === 'footer_description' && item.value) footerForm.value.description = item.value
      else if (item.key === 'footer_address' && item.value) footerForm.value.address = item.value
      else if (item.key === 'footer_phone' && item.value) footerForm.value.phone = item.value
      else if (item.key === 'footer_email' && item.value) footerForm.value.email = item.value
      else if (item.key === 'footer_copyright' && item.value) footerForm.value.copyright = item.value
    }

    if (!loadedSections.has('metadata')) {
      if (item.key === 'metadata_metaTitle' && item.value) metadataForm.value.title = item.value
      else if (item.key === 'metadata_metaDescription' && item.value) metadataForm.value.description = item.value
      else if (item.key === 'metadata_keywords' && item.value) metadataForm.value.keywords = item.value
    }
  }
}

function resetToSaved() {
  // Revert all form data to fresh initial copy
  identitasForm.value = JSON.parse(JSON.stringify(initialIdentitas))
  warnaForm.value = JSON.parse(JSON.stringify(initialWarna))
  bannerForm.value = JSON.parse(JSON.stringify(initialBanner))
  footerForm.value = JSON.parse(JSON.stringify(initialFooter))
  metadataForm.value = JSON.parse(JSON.stringify(initialMetadata))

  // Re-apply database records if available
  if (prefList.value.length > 0) {
    populateFromList(prefList.value)
  }

  // Clear native file input selections & pending uploads
  if (logoInputRef.value) logoInputRef.value.value = ''
  if (faviconInputRef.value) faviconInputRef.value.value = ''
  if (bannerInputRef.value) bannerInputRef.value.value = ''
  pendingLogoFile.value = null
  pendingFaviconFile.value = null
  pendingBannerFile.value = null

  uploadErrorMessage.value = ''
  saveError.value = ''
  isDirty.value = false
}

onMounted(async () => {
  try {
    const list = await preferenceService.getAll()
    prefList.value = list
    populateFromList(list)
  } catch {
    // Keep initial fallback values
  }
})

function triggerLogoUpload() {
  logoInputRef.value?.click()
}

function triggerFaviconUpload() {
  faviconInputRef.value?.click()
}

function triggerBannerUpload() {
  bannerInputRef.value?.click()
}

async function handleLogoChange(event: Event) {
  const target = event.target as HTMLInputElement
  const file = target.files?.[0]
  if (!file) return

  // Format PNG/JPG/JPEG/SVG, maks. 2 MB
  const validTypes = ['image/png', 'image/jpeg', 'image/jpg', 'image/svg+xml']
  if (!validTypes.includes(file.type) && !/\.(png|jpe?g|svg)$/i.test(file.name)) {
    uploadErrorMessage.value = 'Format file logo harus berupa PNG, JPG, JPEG, atau SVG.'
    target.value = ''
    return
  }
  if (file.size > 2 * 1024 * 1024) {
    uploadErrorMessage.value = 'Ukuran file logo maksimal 2 MB.'
    target.value = ''
    return
  }

  uploadErrorMessage.value = ''
  identitasForm.value.logoName = file.name
  identitasForm.value.logoSize = `${Math.round(file.size / 1024)} KB`

  // 1. Instant local preview
  const reader = new FileReader()
  reader.onload = (e) => {
    identitasForm.value.logoUrl = e.target?.result as string
    markDirty()
  }
  reader.readAsDataURL(file)

  // 2. Direct upload to server immediately
  try {
    isUploadingLogo.value = true
    const res = await preferenceService.upload(file, 'logo')
    identitasForm.value.logoUrl = res.url
    pendingLogoFile.value = null
    markDirty()
  } catch (err: any) {
    console.error('Failed to upload logo:', err)
    uploadErrorMessage.value =
      err?.response?.data?.message || 'Gagal mengunggah logo ke server. Silakan coba lagi.'
  } finally {
    isUploadingLogo.value = false
    target.value = ''
  }
}

async function handleFaviconChange(event: Event) {
  const target = event.target as HTMLInputElement
  const file = target.files?.[0]
  if (!file) return

  // Format ICO/PNG/SVG, maks. 512 KB
  const validTypes = ['image/x-icon', 'image/vnd.microsoft.icon', 'image/ico', 'image/png', 'image/svg+xml']
  if (!validTypes.includes(file.type) && !/\.(ico|png|svg)$/i.test(file.name)) {
    uploadErrorMessage.value = 'Format file favicon harus berupa ICO, PNG, atau SVG.'
    target.value = ''
    return
  }
  if (file.size > 512 * 1024) {
    uploadErrorMessage.value = 'Ukuran file favicon maksimal 512 KB.'
    target.value = ''
    return
  }

  uploadErrorMessage.value = ''
  identitasForm.value.faviconName = file.name
  identitasForm.value.faviconSize = `${Math.round(file.size / 1024)} KB`

  // 1. Instant local preview
  const reader = new FileReader()
  reader.onload = (e) => {
    identitasForm.value.faviconUrl = e.target?.result as string
    markDirty()
  }
  reader.readAsDataURL(file)

  // 2. Direct upload to server immediately
  try {
    isUploadingFavicon.value = true
    const res = await preferenceService.upload(file, 'favicon')
    identitasForm.value.faviconUrl = res.url
    pendingFaviconFile.value = null
    markDirty()
  } catch (err: any) {
    console.error('Failed to upload favicon:', err)
    uploadErrorMessage.value =
      err?.response?.data?.message || 'Gagal mengunggah favicon ke server. Silakan coba lagi.'
  } finally {
    isUploadingFavicon.value = false
    target.value = ''
  }
}

async function handleBannerChange(event: Event) {
  const target = event.target as HTMLInputElement
  const file = target.files?.[0]
  if (!file) return

  // Format JPG/JPEG/PNG/WEBP, maks. 2 MB
  const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp']
  if (!validTypes.includes(file.type) && !/\.(jpe?g|png|webp)$/i.test(file.name)) {
    uploadErrorMessage.value = 'Format foto banner harus berupa JPG, JPEG, PNG, atau WebP.'
    target.value = ''
    return
  }
  if (file.size > 2 * 1024 * 1024) {
    uploadErrorMessage.value = 'Ukuran foto banner maksimal 2 MB.'
    target.value = ''
    return
  }

  uploadErrorMessage.value = ''
  bannerForm.value.imageName = file.name
  bannerForm.value.imageSize = `${(file.size / 1024).toFixed(0)} KB`

  // 1. Instant local preview
  const reader = new FileReader()
  reader.onload = (e) => {
    bannerForm.value.imageUrl = e.target?.result as string
    markDirty()
  }
  reader.readAsDataURL(file)

  // 2. Direct upload to server immediately
  try {
    isUploadingBanner.value = true
    const res = await preferenceService.upload(file, 'banner')
    bannerForm.value.imageUrl = res.url
    pendingBannerFile.value = null
    markDirty()
  } catch (err: any) {
    console.error('Failed to upload banner:', err)
    uploadErrorMessage.value =
      err?.response?.data?.message || 'Gagal mengunggah gambar banner ke server. Silakan coba lagi.'
  } finally {
    isUploadingBanner.value = false
    target.value = ''
  }
}

function markDirty() {
  isDirty.value = true
}

function handleResetCurrentTab() {
  if (activeTab.value === 'identitas') {
    identitasForm.value = JSON.parse(JSON.stringify(initialIdentitas))
    pendingLogoFile.value = null
    pendingFaviconFile.value = null
  } else if (activeTab.value === 'warna') {
    warnaForm.value = JSON.parse(JSON.stringify(initialWarna))
  } else if (activeTab.value === 'banner') {
    bannerForm.value = JSON.parse(JSON.stringify(initialBanner))
    pendingBannerFile.value = null
  } else if (activeTab.value === 'footer') {
    footerForm.value = JSON.parse(JSON.stringify(initialFooter))
  } else if (activeTab.value === 'metadata') {
    metadataForm.value = JSON.parse(JSON.stringify(initialMetadata))
  }
  uploadErrorMessage.value = ''
  saveError.value = ''
  markDirty()
}

function handleCancel() {
  resetToSaved()
}

async function handleSave() {
  if (!colorHexValid.value && activeTab.value === 'warna') return
  if (isUploadingAny.value) return

  isSaving.value = true
  saveError.value = ''
  uploadErrorMessage.value = ''

  try {
    if (activeTab.value === 'identitas') {
      if (pendingLogoFile.value) {
        const res = await preferenceService.upload(pendingLogoFile.value, 'logo')
        identitasForm.value.logoUrl = res.url
        pendingLogoFile.value = null
      }
      if (pendingFaviconFile.value) {
        const res = await preferenceService.upload(pendingFaviconFile.value, 'favicon')
        identitasForm.value.faviconUrl = res.url
        pendingFaviconFile.value = null
      }
      await preferencesStore.saveSection('identitas', identitasForm.value)
    } else if (activeTab.value === 'warna') {
      await preferencesStore.saveSection('warna', warnaForm.value)
    } else if (activeTab.value === 'banner') {
      if (pendingBannerFile.value) {
        const res = await preferenceService.upload(pendingBannerFile.value, 'banner')
        bannerForm.value.imageUrl = res.url
        pendingBannerFile.value = null
      }
      await preferencesStore.saveSection('banner', bannerForm.value)
    } else if (activeTab.value === 'footer') {
      await preferencesStore.saveSection('footer', footerForm.value)
    } else if (activeTab.value === 'metadata') {
      await preferencesStore.saveSection('metadata', metadataForm.value)
    }

    try {
      prefList.value = await preferenceService.getAll()
    } catch {
      // cache refresh
    }

    isDirty.value = false
    saveSuccess.value = true
    setTimeout(() => {
      saveSuccess.value = false
    }, 2500)
  } catch (err: any) {
    console.error('Failed to save preference:', err)
    saveError.value =
      err?.response?.data?.message || 'Gagal menyimpan preferensi. Silakan periksa kembali isian formulir.'
  } finally {
    isSaving.value = false
  }
}
</script>

<template>
  <div class="space-y-6 max-w-7xl mx-auto selection:bg-blue-100 font-sans">
    <!-- Header & Breadcrumbs (Figma: Administrasi / Preferensi) -->
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
      <div>
        <p class="text-[12px] text-slate-500 font-normal leading-[18px]">
          Administrasi / Preferensi
        </p>
        <h1 class="text-[28px] font-bold text-slate-900 leading-[36px] mt-0.5">
          Preferensi
        </h1>
        <p class="text-[14px] text-slate-600 leading-[22px] mt-1">
          <template v-if="activeTab === 'identitas'">
            Kelola nama, logo, dan identitas visual yang tampil di seluruh situs.
          </template>
          <template v-else-if="activeTab === 'warna'">
            Sesuaikan palet merek dan periksa kontrasnya sebelum diterapkan.
          </template>
          <template v-else-if="activeTab === 'banner'">
            Atur konten hero yang menyambut pengunjung pada halaman utama.
          </template>
          <template v-else-if="activeTab === 'footer'">
            Lengkapi informasi kontak dan tautan yang tampil pada bagian bawah situs.
          </template>
          <template v-else-if="activeTab === 'metadata'">
            Optimalkan tampilan situs pada mesin pencari dan saat tautan dibagikan.
          </template>
        </p>
      </div>

      <!-- Right Header Indicators (Figma unsaved changes badge / Save success toast) -->
      <div class="flex items-center gap-3">
        <div
          v-if="isDirty"
          class="bg-[#fff7d6] text-[#9a6700] px-[12px] py-[8px] rounded-[8px] flex items-center gap-[8px] text-[12px] leading-[18px] shrink-0 border border-[#fde68a]"
        >
          <AlertCircle class="w-4 h-4 text-[#9a6700] shrink-0" />
          <span>Perubahan belum disimpan</span>
        </div>
        <div
          v-if="saveSuccess"
          class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-medium shrink-0"
        >
          <CheckCircle2 class="h-4 w-4 text-emerald-600" />
          <span>Pengaturan preferensi tersimpan.</span>
        </div>
      </div>
    </div>

    <!-- Error Alert Banner (if upload or save failed) -->
    <div
      v-if="uploadErrorMessage || saveError"
      class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-[8px] flex items-start gap-3 text-[14px]"
    >
      <AlertTriangle class="size-5 text-rose-600 shrink-0 mt-0.5" />
      <div class="flex-1">
        <span class="font-semibold block mb-0.5">Terjadi kesalahan</span>
        <p class="text-[13px] text-rose-700">{{ uploadErrorMessage || saveError }}</p>
      </div>
      <button
        type="button"
        @click="uploadErrorMessage = ''; saveError = ''"
        class="text-rose-500 hover:text-rose-700 text-xs font-medium cursor-pointer"
      >
        Tutup
      </button>
    </div>

    <!-- Preference Tabs (Exact Hi-Fi v2 segmented tabs bar: Identitas, Warna, Home, Footer, Metadata) -->
    <div class="h-[48px] rounded-[8px] border border-slate-200 bg-white flex overflow-hidden w-full shrink-0">
      <button
        type="button"
        @click="activeTab = 'identitas'"
        :class="[
          'flex-1 h-full flex flex-col items-center justify-center relative cursor-pointer font-medium text-[14px] transition-colors',
          activeTab === 'identitas'
            ? 'bg-[#eef4ff] text-[#2952cc]'
            : 'bg-white text-slate-600 hover:text-slate-900 hover:bg-slate-50',
        ]"
      >
        <span>Identitas</span>
        <div
          :class="[
            'h-[3px] absolute bottom-0 inset-x-0 transition-colors',
            activeTab === 'identitas' ? 'bg-[#2952cc]' : 'bg-transparent',
          ]"
        />
      </button>

      <button
        type="button"
        @click="activeTab = 'warna'"
        :class="[
          'flex-1 h-full flex flex-col items-center justify-center relative cursor-pointer font-medium text-[14px] transition-colors',
          activeTab === 'warna'
            ? 'bg-[#eef4ff] text-[#2952cc]'
            : 'bg-white text-slate-600 hover:text-slate-900 hover:bg-slate-50',
        ]"
      >
        <span>Warna</span>
        <div
          :class="[
            'h-[3px] absolute bottom-0 inset-x-0 transition-colors',
            activeTab === 'warna' ? 'bg-[#2952cc]' : 'bg-transparent',
          ]"
        />
      </button>

      <button
        type="button"
        @click="activeTab = 'banner'"
        :class="[
          'flex-1 h-full flex flex-col items-center justify-center relative cursor-pointer font-medium text-[14px] transition-colors',
          activeTab === 'banner'
            ? 'bg-[#eef4ff] text-[#2952cc]'
            : 'bg-white text-slate-600 hover:text-slate-900 hover:bg-slate-50',
        ]"
      >
        <span>Home</span>
        <div
          :class="[
            'h-[3px] absolute bottom-0 inset-x-0 transition-colors',
            activeTab === 'banner' ? 'bg-[#2952cc]' : 'bg-transparent',
          ]"
        />
      </button>

      <button
        type="button"
        @click="activeTab = 'footer'"
        :class="[
          'flex-1 h-full flex flex-col items-center justify-center relative cursor-pointer font-medium text-[14px] transition-colors',
          activeTab === 'footer'
            ? 'bg-[#eef4ff] text-[#2952cc]'
            : 'bg-white text-slate-600 hover:text-slate-900 hover:bg-slate-50',
        ]"
      >
        <span>Footer</span>
        <div
          :class="[
            'h-[3px] absolute bottom-0 inset-x-0 transition-colors',
            activeTab === 'footer' ? 'bg-[#2952cc]' : 'bg-transparent',
          ]"
        />
      </button>

      <button
        type="button"
        @click="activeTab = 'metadata'"
        :class="[
          'flex-1 h-full flex flex-col items-center justify-center relative cursor-pointer font-medium text-[14px] transition-colors',
          activeTab === 'metadata'
            ? 'bg-[#eef4ff] text-[#2952cc]'
            : 'bg-white text-slate-600 hover:text-slate-900 hover:bg-slate-50',
        ]"
      >
        <span>Metadata</span>
        <div
          :class="[
            'h-[3px] absolute bottom-0 inset-x-0 transition-colors',
            activeTab === 'metadata' ? 'bg-[#2952cc]' : 'bg-transparent',
          ]"
        />
      </button>
    </div>

    <!-- TAB 1: IDENTITAS (Exact Hi-Fi v2 node 159:52901) -->
    <div v-if="activeTab === 'identitas'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <!-- Left Column: Identity Form -->
      <div class="lg:col-span-7 bg-white border border-slate-200 rounded-[12px] p-6 shadow-[0px_4px_16px_0px_rgba(15,23,42,0.05)] flex flex-col gap-4">
        <!-- Section heading -->
        <div class="flex items-start justify-between">
          <div>
            <h2 class="text-[16px] font-semibold text-slate-900 leading-[24px]">
              Identitas aplikasi
            </h2>
            <p class="text-[12px] text-slate-500 leading-[18px] mt-0.5">
              Informasi ini digunakan pada navbar, judul halaman, dan komunikasi publik.
            </p>
          </div>
          <span class="bg-[#eaf8f2] text-[#16815d] text-[12px] px-[8px] py-[4px] rounded-full font-normal shrink-0">
            Aktif
          </span>
        </div>

        <!-- Identity fields -->
        <div class="flex flex-col gap-3 mt-1">
          <div>
            <label class="block text-[14px] font-medium text-slate-900 mb-1">Nama aplikasi</label>
            <input
              v-model="identitasForm.appName"
              @input="markDirty"
              type="text"
              required
              maxlength="60"
              placeholder="Jogja Center"
              class="w-full h-[48px] px-4 rounded-[8px] border border-slate-200 bg-white text-[14px] text-slate-900 focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc] placeholder:text-slate-400"
            />
            <span class="text-[12px] text-slate-500 mt-1 block">Maksimal 60 karakter.</span>
          </div>
        </div>

        <!-- Section divider -->
        <div class="h-px bg-slate-200 w-full my-1"></div>

        <!-- Brand assets section -->
        <div>
          <h2 class="text-[16px] font-semibold text-slate-900 leading-[24px]">
            Aset merek
          </h2>
          <p class="text-[12px] text-slate-500 leading-[18px] mt-0.5">
            Gunakan berkas transparan agar logo tetap tajam pada latar terang dan gelap.
          </p>
        </div>

        <!-- Brand upload tiles -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <!-- Logo Tile -->
          <div class="flex flex-col gap-2">
            <input
              type="file"
              ref="logoInputRef"
              @change="handleLogoChange"
              class="hidden"
              accept="image/png,image/jpeg,image/jpg,image/svg+xml"
            />
            <div
              @click="triggerLogoUpload"
              class="h-[116px] rounded-[8px] border border-dashed border-slate-200 bg-[#f8fafc] flex flex-col items-center justify-center p-4 gap-2 cursor-pointer hover:bg-slate-100/70 transition relative"
            >
              <div v-if="isUploadingLogo" class="flex flex-col items-center justify-center gap-1.5">
                <Loader2 class="size-6 text-[#2952cc] animate-spin" />
                <span class="text-[11px] text-slate-500">Mengunggah...</span>
              </div>
              <template v-else>
                <div class="size-9 rounded-full bg-[#eef4ff] flex items-center justify-center text-[#2952cc] shrink-0">
                  <UploadCloud class="size-[18px]" />
                </div>
                <p class="text-[14px] font-medium text-slate-900 leading-[20px]">
                  Logo utama
                </p>
                <p class="text-[12px] text-slate-500 leading-[18px] text-center">
                  PNG/SVG • maks. 2 MB
                </p>
              </template>
            </div>
            <p class="text-[12px] text-slate-500 leading-[18px] truncate">
              {{ identitasForm.logoName }} • {{ identitasForm.logoSize }}
            </p>
          </div>

          <!-- Favicon Tile -->
          <div class="flex flex-col gap-2">
            <input
              type="file"
              ref="faviconInputRef"
              @change="handleFaviconChange"
              class="hidden"
              accept="image/x-icon,image/vnd.microsoft.icon,image/ico,image/png,image/svg+xml"
            />
            <div
              @click="triggerFaviconUpload"
              class="h-[116px] rounded-[8px] border border-dashed border-slate-200 bg-[#f8fafc] flex flex-col items-center justify-center p-4 gap-2 cursor-pointer hover:bg-slate-100/70 transition relative"
            >
              <div v-if="isUploadingFavicon" class="flex flex-col items-center justify-center gap-1.5">
                <Loader2 class="size-6 text-[#2952cc] animate-spin" />
                <span class="text-[11px] text-slate-500">Mengunggah...</span>
              </div>
              <template v-else>
                <div class="size-9 rounded-full bg-[#eef4ff] flex items-center justify-center text-[#2952cc] shrink-0">
                  <UploadCloud class="size-[18px]" />
                </div>
                <p class="text-[14px] font-medium text-slate-900 leading-[20px]">
                  Favicon
                </p>
                <p class="text-[12px] text-slate-500 leading-[18px] text-center">
                  PNG/ICO • 32×32 px
                </p>
              </template>
            </div>
            <p class="text-[12px] text-slate-500 leading-[18px] truncate">
              {{ identitasForm.faviconName }} • {{ identitasForm.faviconSize }}
            </p>
          </div>
        </div>
      </div>

      <!-- Right Column: Brand Preview (Figma 159:52964) -->
      <div class="lg:col-span-5 bg-white border border-slate-200 rounded-[12px] p-6 shadow-[0px_4px_16px_0px_rgba(15,23,42,0.05)] flex flex-col gap-4">
        <div>
          <h2 class="text-[16px] font-semibold text-slate-900 leading-[24px]">
            Preview branding
          </h2>
          <p class="text-[12px] text-slate-500 leading-[18px] mt-0.5">
            Pratinjau tampilan identitas pada navigasi utama dan tab browser.
          </p>
        </div>

        <!-- Preview 1: Navbar & Welcome Card -->
        <div class="rounded-[12px] overflow-hidden border border-slate-200 flex flex-col bg-[#0f2260]">
          <!-- Mini Navbar -->
          <div class="h-[64px] px-6 bg-[#0f2260] flex items-center justify-between text-white shrink-0">
            <div class="flex items-center gap-3 min-w-0">
              <div class="size-10 rounded-[8px] bg-white flex items-center justify-center p-1 shrink-0 overflow-hidden">
                <img
                  :src="identitasForm.logoUrl || logoDefault"
                  alt="Logo"
                  class="max-h-full max-w-full object-contain"
                />
              </div>
              <div class="flex flex-col min-w-0">
                <span class="text-[16px] font-semibold text-white leading-[24px] truncate">
                  {{ identitasForm.appName || 'Jogja Center' }}
                </span>
              </div>
            </div>

            <div class="bg-[#183278] rounded-full px-3 py-1.5 flex items-center gap-2 text-[14px] font-medium text-white shrink-0">
              <span>Superadmin123</span>
              <ChevronDown class="size-3.5 text-white shrink-0" />
            </div>
          </div>

          <!-- Mini Welcome Banner -->
          <div class="bg-[#eef4ff] p-6 flex flex-col gap-2">
            <span class="text-[12px] font-medium text-[#2952cc] leading-[18px]">
              PORTAL DATA TERPADU
            </span>
            <h3 class="text-[22px] font-bold text-slate-900 leading-tight">
              Selamat datang di {{ identitasForm.appName || 'Jogja Center' }}
            </h3>
            <p class="text-[14px] text-slate-600 leading-[22px]">
              Temukan dashboard dan informasi layanan publik dalam satu tempat.
            </p>
          </div>
        </div>

        <!-- Preview 2: Tab browser -->
        <div class="flex flex-col gap-3 mt-1">
          <span class="text-[14px] font-medium text-slate-900">
            Tab browser
          </span>
          <div class="bg-[#f1f5f9] rounded-[8px] p-3 flex items-center gap-3">
            <div class="size-6 rounded flex items-center justify-center shrink-0 overflow-hidden">
              <img
                :src="identitasForm.faviconUrl || identitasForm.logoUrl || logoDefault"
                alt="Favicon"
                class="max-h-full max-w-full object-contain"
              />
            </div>
            <div class="flex flex-col min-w-0">
              <span class="text-[14px] font-medium text-slate-900 truncate">
                {{ identitasForm.appName || 'Jogja Center' }} — Portal Data Terpadu
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 2: WARNA (Exact Hi-Fi v2 node 159:51742) -->
    <div v-else-if="activeTab === 'warna'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <!-- Left: Form Warna -->
      <div class="lg:col-span-7 bg-white border border-slate-200 rounded-[12px] p-6 shadow-[0px_4px_16px_0px_rgba(15,23,42,0.05)] flex flex-col gap-4">
        <div>
          <h2 class="text-[16px] font-semibold text-slate-900 leading-[24px]">Warna aplikasi</h2>
          <p class="text-[12px] text-slate-500 leading-[18px] mt-0.5">
            Pilih warna primer dan sekunder untuk navigasi, tombol, dan elemen utama.
          </p>
        </div>

        <div class="space-y-4">
          <!-- Primer -->
          <div>
            <label class="block text-[14px] font-medium text-slate-900 mb-1.5">Warna utama</label>
            <div class="flex items-center gap-3">
              <input
                v-model="warnaForm.primary"
                type="color"
                class="w-12 h-12 p-1 rounded-[8px] border border-slate-200 cursor-pointer"
              />
              <input
                v-model="warnaForm.primary"
                @input="markDirty"
                type="text"
                maxlength="7"
                placeholder="#0F2260"
                class="w-full h-[48px] px-4 bg-white border border-slate-200 rounded-[8px] text-[14px] font-mono text-slate-900 focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc]"
              />
            </div>
            <span class="text-[12px] text-slate-500 mt-1 block">Digunakan pada header/navbar dan identitas utama.</span>
          </div>

          <!-- Sekunder -->
          <div>
            <label class="block text-[14px] font-medium text-slate-900 mb-1.5">Warna sekunder</label>
            <div class="flex items-center gap-3">
              <input
                v-model="warnaForm.secondary"
                type="color"
                class="w-12 h-12 p-1 rounded-[8px] border border-slate-200 cursor-pointer"
              />
              <input
                v-model="warnaForm.secondary"
                @input="markDirty"
                type="text"
                maxlength="7"
                placeholder="#2952CC"
                class="w-full h-[48px] px-4 bg-white border border-slate-200 rounded-[8px] text-[14px] font-mono text-slate-900 focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc]"
              />
            </div>
            <span class="text-[12px] text-slate-500 mt-1 block">Digunakan untuk tombol aksi, tautan, dan elemen aksen.</span>
          </div>

          <!-- Warna Teks -->
          <div>
            <label class="block text-[14px] font-medium text-slate-900 mb-1.5">Warna teks</label>
            <div class="flex items-center gap-3">
              <input
                v-model="warnaForm.textColor"
                type="color"
                class="w-12 h-12 p-1 rounded-[8px] border border-slate-200 cursor-pointer"
              />
              <input
                v-model="warnaForm.textColor"
                @input="markDirty"
                type="text"
                maxlength="7"
                placeholder="#0f172a"
                class="w-full h-[48px] px-4 bg-white border border-slate-200 rounded-[8px] text-[14px] font-mono text-slate-900 focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc]"
              />
            </div>
            <span class="text-[12px] text-slate-500 mt-1 block">Digunakan untuk warna teks di dalam website.</span>
          </div>

          <!-- Background -->
          <div>
            <label class="block text-[14px] font-medium text-slate-900 mb-1.5">Warna background</label>
            <div class="flex items-center gap-3">
              <input
                v-model="warnaForm.bgColor"
                type="color"
                class="w-12 h-12 p-1 rounded-[8px] border border-slate-200 cursor-pointer"
              />
              <input
                v-model="warnaForm.bgColor"
                @input="markDirty"
                type="text"
                maxlength="7"
                placeholder="#F8FAFC"
                class="w-full h-[48px] px-4 bg-white border border-slate-200 rounded-[8px] text-[14px] font-mono text-slate-900 focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc]"
              />
            </div>
            <span class="text-[12px] text-slate-500 mt-1 block">Latar belakang halaman utama.</span>
          </div>

          <!-- Suggested palette (Figma 159:51797) -->
          <div class="space-y-2 pt-2 border-t border-slate-200">
            <label class="block text-[14px] font-medium text-slate-900">
              Palet warna yang disarankan
            </label>
            <div class="grid grid-cols-6 gap-2">
              <button
                v-for="swatch in suggestedPalettes"
                :key="swatch.hex"
                type="button"
                @click="applySuggestedPrimary(swatch.hex)"
                :title="`${swatch.name} (${swatch.hex})`"
                class="h-8 rounded-[6px] border border-slate-300 transition-transform hover:scale-105 cursor-pointer relative shadow-xs"
                :style="{ backgroundColor: swatch.hex }"
              >
                <span
                  v-if="warnaForm.primary.toUpperCase() === swatch.hex.toUpperCase()"
                  class="absolute inset-0 flex items-center justify-center text-white text-xs font-bold"
                >
                  ✓
                </span>
              </button>
            </div>
            <span class="text-[12px] text-slate-500 block">
              Pilih salah satu warna rekomendasi untuk warna utama.
            </span>
          </div>
        </div>
      </div>

      <!-- Right: Preview Komponen UI -->
      <div class="lg:col-span-5 bg-white border border-slate-200 rounded-[12px] p-6 shadow-[0px_4px_16px_0px_rgba(15,23,42,0.05)] flex flex-col gap-4">
        <div>
          <h2 class="text-[16px] font-semibold text-slate-900 leading-[24px]">Preview komponen UI</h2>
          <p class="text-[12px] text-slate-500 leading-[18px] mt-0.5">
            Contoh tampilan warna pada elemen yang paling sering digunakan.
          </p>
        </div>

        <!-- Dynamic Live Card -->
        <div
          class="p-4 rounded-[12px] border border-slate-200 space-y-3"
          :style="{ backgroundColor: warnaForm.bgColor, color: warnaForm.textColor }"
        >
          <div
            class="px-3 py-2 rounded-lg text-white flex items-center justify-between text-xs"
            :style="{ backgroundColor: warnaForm.primary }"
          >
            <span class="font-bold">{{ identitasForm.appName || 'Jogja Center' }}</span>
            <span class="text-[10px] opacity-80">Dashboard publik</span>
          </div>

          <div class="bg-white p-3.5 rounded-lg border border-slate-200 space-y-2">
            <div class="text-xs font-bold text-slate-900">Ringkasan layanan publik</div>
            <p class="text-[11px] text-slate-500">Data diperbarui 5 menit lalu</p>
            <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-100 text-center">
              <div>
                <div class="text-xs font-bold text-slate-900">24</div>
                <div class="text-[10px] text-slate-400">Dashboard</div>
              </div>
              <div>
                <div class="text-xs font-bold text-slate-900">18</div>
                <div class="text-[10px] text-slate-400">Sumber data</div>
              </div>
              <div>
                <div class="text-xs font-bold text-slate-900">12,4K</div>
                <div class="text-[10px] text-slate-400">Kunjungan</div>
              </div>
            </div>
          </div>

          <!-- Dynamic Button States -->
          <div class="space-y-1.5 pt-1">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">State tombol</span>
            <div class="flex items-center gap-2">
              <button
                type="button"
                class="px-3 py-1.5 rounded-md text-white text-xs font-semibold shadow-xs"
                :style="{ backgroundColor: warnaForm.secondary }"
              >
                Aksi utama
              </button>
              <button
                type="button"
                class="px-3 py-1.5 rounded-md text-xs font-semibold border border-slate-200 bg-white text-slate-600"
              >
                Hover
              </button>
              <button
                type="button"
                disabled
                class="px-3 py-1.5 rounded-md text-xs font-medium bg-slate-100 text-slate-400 cursor-not-allowed"
              >
                Disabled
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 3: HOME (Banner) (Exact Hi-Fi v2 node 159:51622) -->
    <div v-else-if="activeTab === 'banner'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <!-- Left: Form Konten Home Banner -->
      <div class="lg:col-span-7 bg-white border border-slate-200 rounded-[12px] p-6 shadow-[0px_4px_16px_0px_rgba(15,23,42,0.05)] flex flex-col gap-4">
        <div>
          <h2 class="text-[16px] font-semibold text-slate-900 leading-[24px]">Banner halaman utama</h2>
          <p class="text-[12px] text-slate-500 leading-[18px] mt-0.5">
            Pastikan pesan singkat, jelas, dan relevan dengan layanan publik.
          </p>
        </div>

        <!-- Banner Image Upload -->
        <div
          @click="triggerBannerUpload"
          class="p-4 rounded-[8px] border border-dashed border-slate-200 bg-[#f8fafc] text-center space-y-2 cursor-pointer hover:bg-slate-100/70 transition relative"
        >
          <input
            type="file"
            ref="bannerInputRef"
            @change="handleBannerChange"
            class="hidden"
            accept="image/jpeg,image/jpg,image/png,image/webp"
          />
          <div v-if="isUploadingBanner" class="flex flex-col items-center justify-center gap-1.5 py-4">
            <Loader2 class="size-6 text-[#2952cc] animate-spin" />
            <span class="text-[12px] text-slate-500">Mengunggah gambar...</span>
          </div>
          <template v-else>
            <div class="size-9 rounded-full bg-[#eef4ff] flex items-center justify-center text-[#2952cc] mx-auto">
              <UploadCloud class="size-[18px]" />
            </div>
            <div class="text-[14px] font-medium text-slate-900">Gambar banner</div>
            <p class="text-[12px] text-slate-500">
              Format PNG, JPG, WebP. Maksimal 2 MB. Rasio rekomendasi 16:9 atau 1200×675 px.
            </p>
            <div class="text-[12px] font-mono text-[#2952cc] font-medium">
              {{ bannerForm.imageName }} • {{ bannerForm.imageSize }}
            </div>
          </template>
        </div>

        <div>
          <div class="flex items-center justify-between mb-1">
            <label class="block text-[14px] font-medium text-slate-900">Judul banner</label>
            <span class="text-[12px] text-slate-500">{{ bannerForm.title?.length ?? 0 }}/100 karakter</span>
          </div>
          <input
            v-model="bannerForm.title"
            @input="markDirty"
            type="text"
            required
            maxlength="100"
            class="w-full h-[48px] px-4 bg-white border border-slate-200 rounded-[8px] text-[14px] text-slate-900 focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc]"
          />
        </div>

        <div>
          <div class="flex items-center justify-between mb-1">
            <label class="block text-[14px] font-medium text-slate-900">Deskripsi banner</label>
            <span class="text-[12px] text-slate-500">{{ bannerForm.description?.length ?? 0 }}/300 karakter</span>
          </div>
          <textarea
            v-model="bannerForm.description"
            @input="markDirty"
            rows="3"
            maxlength="300"
            class="w-full p-4 bg-white border border-slate-200 rounded-[8px] text-[14px] text-slate-900 focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc]"
          ></textarea>
        </div>

        <div>
          <label class="block text-[14px] font-medium text-slate-900 mb-1">Label tombol aksi</label>
          <input
            v-model="bannerForm.ctaText"
            @input="markDirty"
            type="text"
            maxlength="30"
            placeholder="Lihat Dashboard"
            class="w-full h-[48px] px-4 bg-white border border-slate-200 rounded-[8px] text-[14px] text-slate-900 focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc]"
          />
        </div>

        <div class="pt-3 border-t border-slate-200 flex items-center justify-between">
          <div>
            <span class="text-[14px] font-medium text-slate-900 block">Tampilkan banner di halaman utama</span>
            <span class="text-[12px] text-slate-500">Nonaktifkan jika ingin menyembunyikan banner dari pengunjung.</span>
          </div>
          <button
            type="button"
            @click="bannerForm.isEnabled = !bannerForm.isEnabled; markDirty()"
            :class="[
              'w-11 h-6 rounded-full transition-colors relative cursor-pointer shrink-0',
              bannerForm.isEnabled ? 'bg-[#2952cc]' : 'bg-slate-200',
            ]"
          >
            <span
              :class="[
                'w-4 h-4 rounded-full bg-white transition-transform block absolute top-1',
                bannerForm.isEnabled ? 'left-6' : 'left-1',
              ]"
            ></span>
          </button>
        </div>
      </div>

      <!-- Right: Preview Desktop Banner -->
      <div class="lg:col-span-5 bg-white border border-slate-200 rounded-[12px] p-6 shadow-[0px_4px_16px_0px_rgba(15,23,42,0.05)] flex flex-col gap-4">
        <div class="flex items-center justify-between">
          <div>
            <h2 class="text-[16px] font-semibold text-slate-900 leading-[24px]">Preview desktop</h2>
            <p class="text-[12px] text-slate-500 leading-[18px] mt-0.5">Rasio pratinjau 16:9 pada layar 1440 px.</p>
          </div>
          <span
            :class="[
              'px-2.5 py-1 rounded-full text-[12px] font-normal shrink-0',
              bannerForm.isEnabled ? 'bg-[#eaf8f2] text-[#16815d]' : 'bg-slate-100 text-slate-500',
            ]"
          >
            {{ bannerForm.isEnabled ? 'Ditampilkan' : 'Disembunyikan' }}
          </span>
        </div>

        <div class="rounded-[12px] border border-slate-200 overflow-hidden shadow-xs bg-slate-900 text-white">
          <div class="px-3 py-2 bg-slate-800 text-[11px] text-slate-400 font-mono flex items-center gap-1.5 border-b border-slate-700">
            <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
            <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
            <span class="ml-2">jogjacenter.jogjaprov.go.id</span>
          </div>

          <!-- Mini Hero Area with preview of the banner image -->
          <div class="p-6 bg-gradient-to-r from-[#0f2260] via-blue-900 to-indigo-900 space-y-4">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
              <div class="space-y-2 min-w-0 flex-1">
                <span class="inline-block px-2 py-0.5 rounded text-[10px] font-semibold tracking-wider uppercase bg-blue-500/20 text-blue-300 border border-blue-400/30">
                  PORTAL DATA TERPADU
                </span>
                <h4 class="text-base font-extrabold leading-tight tracking-tight">{{ bannerForm.title }}</h4>
                <p class="text-xs text-blue-100/80 leading-relaxed max-w-sm">{{ bannerForm.description }}</p>
                <div>
                  <button
                    type="button"
                    class="px-4 py-2 rounded-lg bg-[#2952cc] text-white text-xs font-semibold shadow-xs"
                  >
                    {{ bannerForm.ctaText }}
                  </button>
                </div>
              </div>
              <div class="w-28 h-20 rounded-lg overflow-hidden shrink-0 border border-white/20 shadow-xs bg-slate-800">
                <img
                  :src="bannerForm.imageUrl || tuguDefault"
                  alt="Banner"
                  class="size-full object-cover"
                />
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 4: FOOTER (Exact Hi-Fi v2 node 159:51519) -->
    <div v-else-if="activeTab === 'footer'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <!-- Left: Form Footer (Figma node 159:51551) -->
      <div class="lg:col-span-7 bg-white border border-slate-200 rounded-[12px] p-6 shadow-[0px_4px_16px_0px_rgba(15,23,42,0.05)] flex flex-col gap-4">
        <div>
          <h2 class="text-[16px] font-semibold text-slate-900 leading-[24px]">Informasi footer</h2>
          <p class="text-[12px] text-slate-500 leading-[18px] mt-0.5">
            Pastikan detail instansi selalu terkini dan dapat dihubungi.
          </p>
        </div>

        <div>
          <label class="block text-[14px] font-medium text-slate-900 mb-1">Judul</label>
          <input
            v-model="footerForm.title"
            @input="markDirty"
            type="text"
            placeholder="Jogja Center"
            maxlength="100"
            class="w-full h-[48px] px-4 bg-white border border-slate-200 rounded-[8px] text-[14px] text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc]"
          />
        </div>

        <div>
          <label class="block text-[14px] font-medium text-slate-900 mb-1">Deskripsi</label>
          <textarea
            v-model="footerForm.description"
            @input="markDirty"
            rows="2"
            maxlength="500"
            placeholder="Portal data terpadu untuk mendukung transparansi dan layanan publik Daerah Istimewa Yogyakarta."
            class="w-full h-[70px] p-4 bg-white border border-slate-200 rounded-[8px] text-[14px] text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc] resize-none"
          ></textarea>
        </div>

        <div>
          <label class="block text-[14px] font-medium text-slate-900 mb-1">Alamat</label>
          <textarea
            v-model="footerForm.address"
            @input="markDirty"
            rows="2"
            maxlength="500"
            placeholder="Kompleks Kepatihan, Danurejan, Kota Yogyakarta, Daerah Istimewa Yogyakarta 55213"
            class="w-full h-[70px] p-4 bg-white border border-slate-200 rounded-[8px] text-[14px] text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc] resize-none"
          ></textarea>
          <p class="text-[12px] text-slate-500 leading-[18px] mt-1">
            Alamat akan ditampilkan dalam dua baris pada desktop.
          </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-[14px] font-medium text-slate-900 mb-1">Nomor kontak</label>
            <input
              v-model="footerForm.phone"
              @input="markDirty"
              type="text"
              placeholder="(0274) 562811"
              maxlength="20"
              class="w-full h-[48px] px-4 bg-white border border-slate-200 rounded-[8px] text-[14px] text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc]"
            />
          </div>

          <div>
            <label class="block text-[14px] font-medium text-slate-900 mb-1">Email</label>
            <input
              v-model="footerForm.email"
              @input="markDirty"
              type="email"
              placeholder="jogjacenter@jogjaprov.go.id"
              maxlength="255"
              class="w-full h-[48px] px-4 bg-white border border-slate-200 rounded-[8px] text-[14px] text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc]"
            />
          </div>
        </div>

        <div class="bg-slate-200 h-px w-full my-1"></div>

        <div>
          <label class="block text-[14px] font-medium text-slate-900 mb-1">Hak cipta</label>
          <input
            v-model="footerForm.copyright"
            @input="markDirty"
            type="text"
            placeholder="© 2026 Pemerintah Daerah Daerah Istimewa Yogyakarta"
            maxlength="150"
            class="w-full h-[48px] px-4 bg-white border border-slate-200 rounded-[8px] text-[14px] text-slate-900 placeholder:text-slate-400 focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc]"
          />
          <p class="text-[12px] text-slate-500 leading-[18px] mt-1">
            Tahun akan diperbarui otomatis setiap Januari.
          </p>
        </div>
      </div>

      <!-- Right: Preview Footer (Exact Hi-Fi v2 node 159:51570) -->
      <div class="lg:col-span-5 bg-white border border-slate-200 rounded-[12px] p-6 shadow-[0px_4px_16px_0px_rgba(15,23,42,0.05)] flex flex-col gap-4">
        <div class="flex items-center justify-between">
          <div>
            <h2 class="text-[16px] font-semibold text-slate-900 leading-[24px]">Preview footer</h2>
            <p class="text-[12px] text-slate-500 leading-[18px] mt-0.5">Tampilan pada desktop dengan konten dan tautan aktif.</p>
          </div>
          <span class="px-2.5 py-1 rounded-full text-[12px] font-normal bg-[#eaf8f2] text-[#16815d] shrink-0">
            Semua tautan valid
          </span>
        </div>

        <!-- Website footer preview (Figma node 159:51577) -->
        <div
          class="flex flex-col items-start overflow-hidden rounded-[12px] w-full text-white transition-colors"
          :style="{ backgroundColor: warnaForm.primary || '#0f2260' }"
        >
          <div class="flex flex-col gap-6 items-start pb-6 pt-7 px-7 w-full">
            <!-- Brand -->
            <div class="flex flex-col gap-3 items-start w-full">
              <div class="flex gap-3 items-center">
                <div class="bg-[#c9971c] flex items-center justify-center rounded-full size-10 shrink-0">
                  <span class="text-[#0f2260] text-[12px] font-bold">JC</span>
                </div>
                <p class="font-bold text-[18px] text-white whitespace-nowrap">
                  {{ footerForm.title || 'Jogja Center' }}
                </p>
              </div>
              <p class="text-[12px] text-[#e2e8f0] leading-[18px]">
                {{ footerForm.description || 'Portal data terpadu untuk mendukung transparansi dan layanan publik Daerah Istimewa Yogyakarta.' }}
              </p>
            </div>

            <!-- Contact -->
            <div class="flex flex-col gap-2 items-start w-full">
              <p class="font-semibold text-[16px] text-white leading-[24px]">
                Hubungi kami
              </p>
              <div class="flex gap-2 items-start w-full text-[#e2e8f0]">
                <MapPin class="size-4 shrink-0 mt-0.5 text-slate-300" />
                <p class="text-[12px] leading-[18px]">
                  {{ footerForm.address || 'Kompleks Kepatihan, Danurejan, Yogyakarta 55213' }}
                </p>
              </div>
              <div class="flex gap-2 items-center w-full text-[#e2e8f0]">
                <Phone class="size-4 shrink-0 text-slate-300" />
                <p class="text-[12px] leading-[18px]">
                  {{ footerForm.phone || '(0274) 562811' }}
                </p>
              </div>
              <div class="flex gap-2 items-center w-full text-[#e2e8f0]">
                <Mail class="size-4 shrink-0 text-slate-300" />
                <p class="text-[12px] leading-[18px]">
                  {{ footerForm.email || 'jogjacenter@jogjaprov.go.id' }}
                </p>
              </div>
            </div>
          </div>

          <!-- Divider -->
          <div class="bg-[#183278] h-px w-full"></div>

          <!-- Legal -->
          <div class="px-7 py-4 w-full">
            <p class="text-[12px] text-[#e2e8f0]">
              {{ footerForm.copyright || '© 2026 Pemerintah Daerah Daerah Istimewa Yogyakarta' }}
            </p>
          </div>
        </div>

        <!-- Accessibility banner (Figma node 159:51609) -->
        <div class="bg-[#eaf8f2] flex gap-2 items-center p-3 rounded-[8px] w-full text-[#16815d]">
          <CheckCircle2 class="size-4 shrink-0 text-[#16815d]" />
          <p class="text-[12px]">Kontras teks footer memenuhi standar WCAG AA.</p>
        </div>
      </div>
    </div>

    <!-- TAB 5: METADATA (Exact Hi-Fi v2 node 159:51438) -->
    <div v-else-if="activeTab === 'metadata'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <!-- Left: Form Metadata -->
      <div class="lg:col-span-7 bg-white border border-slate-200 rounded-[12px] p-6 shadow-[0px_4px_16px_0px_rgba(15,23,42,0.05)] flex flex-col gap-4">
        <div>
          <h2 class="text-[16px] font-semibold text-slate-900 leading-[24px]">Metadata website</h2>
          <p class="text-[12px] text-slate-500 leading-[18px] mt-0.5">
            Gunakan judul dan deskripsi yang ringkas untuk meningkatkan keterbacaan hasil pencarian.
          </p>
        </div>

        <div>
          <div class="flex items-center justify-between mb-1">
            <label class="block text-[14px] font-medium text-slate-900">Judul (Title)</label>
            <span class="text-[12px] text-slate-500">{{ metadataForm.title?.length ?? 0 }}/60 karakter</span>
          </div>
          <input
            v-model="metadataForm.title"
            @input="markDirty"
            type="text"
            maxlength="60"
            class="w-full h-[48px] px-4 bg-white border border-slate-200 rounded-[8px] text-[14px] text-slate-900 focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc]"
          />
        </div>

        <div>
          <div class="flex items-center justify-between mb-1">
            <label class="block text-[14px] font-medium text-slate-900">Deskripsi (Description)</label>
            <span class="text-[12px] text-slate-500">{{ metadataForm.description?.length ?? 0 }}/160 karakter</span>
          </div>
          <textarea
            v-model="metadataForm.description"
            @input="markDirty"
            rows="3"
            maxlength="160"
            class="w-full p-4 bg-white border border-slate-200 rounded-[8px] text-[14px] text-slate-900 focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc]"
          ></textarea>
        </div>

        <div>
          <label class="block text-[14px] font-medium text-slate-900 mb-1">Kata Kunci (Keywords)</label>
          <input
            v-model="metadataForm.keywords"
            @input="markDirty"
            type="text"
            maxlength="255"
            class="w-full h-[48px] px-4 bg-white border border-slate-200 rounded-[8px] text-[14px] text-slate-900 focus:outline-none focus:border-[#2952cc] focus:ring-1 focus:ring-[#2952cc]"
          />
          <span class="text-[12px] text-slate-500 mt-1 block">Pisahkan setiap kata kunci dengan koma (maks. 255 karakter).</span>
        </div>
      </div>

      <!-- Right: Previews (Google SERP & Social Share) -->
      <div class="lg:col-span-5 bg-white border border-slate-200 rounded-[12px] p-6 shadow-[0px_4px_16px_0px_rgba(15,23,42,0.05)] flex flex-col gap-4">
        <div>
          <h2 class="text-[16px] font-semibold text-slate-900 leading-[24px]">Preview hasil pencarian</h2>
          <p class="text-[12px] text-slate-500 leading-[18px] mt-0.5">Perkiraan tampilan di Google pada perangkat desktop.</p>
        </div>

        <div class="p-4 rounded-[8px] border border-slate-200 bg-white space-y-1">
          <div class="flex items-center gap-2 text-[11px] text-slate-600">
            <div class="size-4 rounded bg-[#2952cc] text-white flex items-center justify-center font-bold text-[8px]">JC</div>
            <span class="font-semibold text-slate-800">Jogja Center</span>
            <span class="text-slate-400">› https://jogjacenter.jogjaprov.go.id</span>
          </div>
          <h4 class="text-sm font-semibold text-blue-700 hover:underline cursor-pointer">
            {{ metadataForm.title }}
          </h4>
          <p class="text-[12px] text-slate-600 leading-relaxed">
            {{ metadataForm.description }}
          </p>
        </div>

        <div class="pt-2">
          <h2 class="text-[16px] font-semibold text-slate-900 leading-[24px]">Preview saat dibagikan</h2>
          <p class="text-[12px] text-slate-500 leading-[18px] mt-0.5">Tampilan tautan OpenGraph saat dibagikan ke media sosial.</p>
        </div>

        <div class="rounded-[12px] border border-slate-200 overflow-hidden bg-slate-50">
          <div class="h-24 bg-gradient-to-r from-blue-700 to-indigo-800 flex items-center justify-center text-white text-xs font-bold">
            DATA TERBUKA DIY • Jogja Center
          </div>
          <div class="p-3 bg-white space-y-1">
            <span class="text-[10px] font-bold text-slate-400 uppercase">JOGJACENTER.JOGJAPROV.GO.ID</span>
            <div class="text-xs font-bold text-slate-900 truncate">{{ metadataForm.title }}</div>
            <p class="text-[11px] text-slate-500 line-clamp-2">{{ metadataForm.description }}</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Bottom Form Actions Bar (Exact Figma: Reset default / Batal / Simpan) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pt-4">
      <div class="flex items-center gap-2 text-slate-500 text-[12px] leading-[18px]">
        <ShieldCheck class="size-4 text-slate-500 shrink-0" />
        <span>Perubahan diterapkan ke situs publik setelah disimpan.</span>
      </div>

      <div class="flex items-center gap-3 justify-end">
        <button
          type="button"
          @click="handleResetCurrentTab"
          class="h-[48px] px-6 rounded-[8px] bg-[#183278] hover:bg-[#0f2260] text-white text-[14px] font-medium transition cursor-pointer flex items-center justify-center shadow-xs"
        >
          Reset default
        </button>
        <button
          type="button"
          @click="handleCancel"
          class="h-[48px] px-6 rounded-[8px] bg-[#d33027] hover:bg-[#b8261e] text-white text-[14px] font-medium transition cursor-pointer flex items-center justify-center shadow-xs"
        >
          Batal
        </button>
        <button
          type="button"
          @click="handleSave"
          :disabled="isSaving || isUploadingAny || (!colorHexValid && activeTab === 'warna')"
          class="h-[48px] px-7 rounded-[8px] bg-[#2952cc] hover:bg-blue-700 text-white text-[14px] font-medium transition cursor-pointer flex items-center justify-center disabled:opacity-50 shadow-xs"
        >
          <Loader2 v-if="isSaving" class="size-4 animate-spin mr-2" />
          <span>{{ isSaving ? 'Menyimpan...' : 'Simpan' }}</span>
        </button>
      </div>
    </div>
  </div>
</template>
