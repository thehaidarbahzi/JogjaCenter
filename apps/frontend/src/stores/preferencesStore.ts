import { defineStore } from 'pinia'
import { ref } from 'vue'
import { preferenceService, type PreferenceItem } from '@/services/preferenceService'

export interface IdentitasSettings {
  appName: string
  logoUrl?: string
  logoName?: string
  logoSize?: string
  faviconUrl?: string
  faviconName?: string
  faviconSize?: string
}

export interface WarnaSettings {
  primary: string
  secondary: string
  textColor: string
  bgColor: string
}

export interface BannerSettings {
  title: string
  description: string
  ctaText: string
  isEnabled: boolean
  imageUrl?: string
  imageName?: string
  imageSize?: string
}

export interface FooterSettings {
  title: string
  description: string
  instagram: string
  youtube: string
  address: string
  phone: string
  email: string
  copyright: string
}

export interface MetadataSettings {
  title: string
  description: string
  keywords: string
}

export const usePreferencesStore = defineStore('preferences', () => {
  const isLoaded = ref(false)

  const identitas = ref<IdentitasSettings>({
    appName: 'Jogja Center',
    logoUrl: '',
    logoName: 'logo-jogjacenter.svg',
    logoSize: '184 KB',
    faviconUrl: '',
    faviconName: 'favicon.ico',
    faviconSize: '12 KB',
  })

  const warna = ref<WarnaSettings>({
    primary: '#2952CC',
    secondary: '#0F2260',
    textColor: '#000000',
    bgColor: '#F8FAFC',
  })

  const banner = ref<BannerSettings>({
    title: 'Pusat Monitoring dan Informasi Jogja Center',
    description: 'Pantau perkembangan Daerah Istimewa Yogyakarta dan temukan informasi publik yang akurat, terintegrasi, serta mudah dipahami dalam satu pusat data.',
    ctaText: 'Lihat Dashboard',
    isEnabled: true,
    imageUrl: '',
    imageName: 'banner-hero-diy.webp',
    imageSize: '1.4 MB',
  })

  const footer = ref<FooterSettings>({
    title: 'Jogja Center',
    description: 'Mendukung layanan publik yang transparan, responsif, dan berbasis data untuk masyarakat Daerah Istimewa Yogyakarta.',
    instagram: 'instagram.com/humas_jogja',
    youtube: 'youtube.com/@PemdaDIY',
    address: 'Kompleks Kepatihan, Danurejan, Kota Yogyakarta, DIY 55213',
    phone: '(0274) 562811',
    email: 'jogjacenter@jogjaprov.go.id',
    copyright: '© 2026 Jogja Center',
  })

  const metadata = ref<MetadataSettings>({
    title: 'Jogja Center — Portal Data Terpadu DIY',
    description: 'Portal data terpadu Pemerintah Daerah Daerah Istimewa Yogyakarta untuk mengakses dashboard dan informasi publik terkini.',
    keywords: 'data jogja, dashboard publik, pemda diy',
  })

  function applyToDOM() {
    // 1. Apply CSS Custom Properties
    const root = document.documentElement
    if (warna.value.primary) {
      root.style.setProperty('--color-primary', warna.value.primary)
      root.style.setProperty('--brand-primary', warna.value.primary)
    }
    if (warna.value.secondary) {
      root.style.setProperty('--color-secondary', warna.value.secondary)
      root.style.setProperty('--brand-secondary', warna.value.secondary)
    }
    if (warna.value.textColor) {
      root.style.setProperty('--color-text', warna.value.textColor)
    }
    if (warna.value.bgColor) {
      root.style.setProperty('--color-bg', warna.value.bgColor)
    }

    // 2. Apply Favicon
    if (identitas.value.faviconUrl) {
      let link = document.querySelector("link[rel~='icon']") as HTMLLinkElement
      if (!link) {
        link = document.createElement('link')
        link.rel = 'icon'
        document.head.appendChild(link)
      }
      link.href = identitas.value.faviconUrl
    }

    // 3. Apply Document Title
    const pageTitle = metadata.value.title || identitas.value.appName || 'Jogja Center'
    if (pageTitle) {
      document.title = pageTitle
    }
  }

  async function loadPreferences() {
    try {
      const list = await preferenceService.getAll()
      for (const item of list) {
        try {
          const parsed = JSON.parse(item.value)
          if (item.key === 'identitas' && typeof parsed === 'object') {
            identitas.value = { ...identitas.value, ...parsed }
          } else if (item.key === 'warna' && typeof parsed === 'object') {
            warna.value = { ...warna.value, ...parsed }
          } else if (item.key === 'banner' && typeof parsed === 'object') {
            banner.value = { ...banner.value, ...parsed }
          } else if (item.key === 'footer' && typeof parsed === 'object') {
            footer.value = { ...footer.value, ...parsed }
          } else if (item.key === 'metadata' && typeof parsed === 'object') {
            metadata.value = { ...metadata.value, ...parsed }
          }
        } catch {
          // ignore plain string fallback
        }
      }
      applyToDOM()
      isLoaded.value = true
    } catch (err) {
      console.warn('Gagal memuat preferensi dari backend:', err)
      applyToDOM()
    }
  }

  async function saveSection(key: string, data: any) {
    if (key === 'identitas') identitas.value = { ...identitas.value, ...data }
    else if (key === 'warna') warna.value = { ...warna.value, ...data }
    else if (key === 'banner') banner.value = { ...banner.value, ...data }
    else if (key === 'footer') footer.value = { ...footer.value, ...data }
    else if (key === 'metadata') metadata.value = { ...metadata.value, ...data }

    applyToDOM()

    // Persist to backend
    await preferenceService.upsert(key, data)
  }

  return {
    isLoaded,
    identitas,
    warna,
    banner,
    footer,
    metadata,
    loadPreferences,
    applyToDOM,
    saveSection,
  }
})
