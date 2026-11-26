import { defineStore } from 'pinia'
import { ref } from 'vue'
import { preferenceService, type PreferenceItem } from '@/services/preferenceService'

export interface IdentitasSettings {
  appName: string
  institutionName?: string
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
  ctaLink?: string
  isEnabled: boolean
  imageUrl?: string
  imageName?: string
  imageSize?: string
}

export interface FooterSettings {
  title: string
  description: string
  address: string
  phone: string
  email: string
  copyright: string
  instagram?: string
  youtube?: string
}

export interface MetadataSettings {
  title: string
  description: string
  keywords: string
}

export function resolveAssetUrl(url?: string): string {
  if (!url) return ''
  if (
    url.startsWith('http://') ||
    url.startsWith('https://') ||
    url.startsWith('data:') ||
    url.startsWith('blob:')
  ) {
    return url
  }
  if (url.startsWith('/storage/')) {
    const apiBase = (import.meta.env.VITE_API_BASE_URL as string) || 'http://localhost:8000/api'
    const origin = apiBase.replace(/\/api\/?$/, '')
    return `${origin}${url}`
  }
  return url
}

export const usePreferencesStore = defineStore('preferences', () => {
  const isLoaded = ref(false)

  const identitas = ref<IdentitasSettings>({
    appName: 'Jogja Center',
    institutionName: 'Pemerintah Daerah Daerah Istimewa Yogyakarta',
    logoUrl: '',
    logoName: 'logo-jogjacenter.svg',
    logoSize: '184 KB',
    faviconUrl: '',
    faviconName: 'favicon.ico',
    faviconSize: '12 KB',
  })

  const warna = ref<WarnaSettings>({
    primary: '#0F2260',
    secondary: '#2952CC',
    textColor: '#0f172a',
    bgColor: '#F8FAFC',
  })

  const banner = ref<BannerSettings>({
    title: 'Pusat Monitoring dan Informasi Jogja Center',
    description:
      'Pantau perkembangan Daerah Istimewa Yogyakarta dan temukan informasi publik yang akurat, terintegrasi, serta mudah dipahami dalam satu pusat data.',
    ctaText: 'Lihat Dashboard',
    ctaLink: '/dashboard',
    isEnabled: true,
    imageUrl: '',
    imageName: 'tugu.jpg',
    imageSize: '37 KB',
  })

  const footer = ref<FooterSettings>({
    title: 'Jogja Center',
    description:
      'Portal data terpadu untuk mendukung transparansi dan layanan publik Daerah Istimewa Yogyakarta.',
    address:
      'Kompleks Kepatihan, Danurejan, Kota Yogyakarta, Daerah Istimewa Yogyakarta 55213',
    phone: '(0274) 562811',
    email: 'jogjacenter@jogjaprov.go.id',
    copyright: '© 2026 Pemerintah Daerah Daerah Istimewa Yogyakarta',
  })

  const metadata = ref<MetadataSettings>({
    title: 'Jogja Center — Portal Data Terpadu DIY',
    description:
      'Portal data terpadu Pemerintah Daerah Daerah Istimewa Yogyakarta untuk mengakses dashboard dan informasi publik terkini.',
    keywords: 'data jogja, dashboard publik, pemda diy',
  })

  function setOrUpdateMetaTag(nameOrProperty: string, content: string) {
    if (!content) return
    const isOg = nameOrProperty.startsWith('og:')
    const selector = isOg
      ? `meta[property="${nameOrProperty}"]`
      : `meta[name="${nameOrProperty}"], meta[property="${nameOrProperty}"]`
    let meta = document.querySelector(selector) as HTMLMetaElement
    if (!meta) {
      meta = document.createElement('meta')
      if (isOg) {
        meta.setAttribute('property', nameOrProperty)
      } else {
        meta.setAttribute('name', nameOrProperty)
      }
      document.head.appendChild(meta)
    }
    meta.content = content
  }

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
      document.body.style.color = warna.value.textColor
    }
    if (warna.value.bgColor) {
      root.style.setProperty('--color-bg', warna.value.bgColor)
      document.body.style.backgroundColor = warna.value.bgColor
    }

    // 2. Apply Favicon directly to link[rel='icon']
    const rawFavicon = identitas.value.faviconUrl
    const faviconHref = rawFavicon ? resolveAssetUrl(rawFavicon) : '/favicon.svg'

    let existingLink = document.querySelector("link[rel='icon']") as HTMLLinkElement
    if (existingLink) {
      existingLink.remove()
    }
    const newLink = document.createElement('link')
    newLink.rel = 'icon'
    newLink.href = faviconHref
    if (faviconHref.includes('.ico') || faviconHref.startsWith('data:image/x-icon')) {
      newLink.type = 'image/x-icon'
    } else if (faviconHref.includes('.png') || faviconHref.startsWith('data:image/png')) {
      newLink.type = 'image/png'
    } else if (faviconHref.includes('.svg') || faviconHref.startsWith('data:image/svg')) {
      newLink.type = 'image/svg+xml'
    }
    document.head.appendChild(newLink)

    // Also update shortcut icon if present
    let shortcutLink = document.querySelector("link[rel='shortcut icon']") as HTMLLinkElement
    if (shortcutLink) {
      shortcutLink.href = faviconHref
    }

    // 3. Apply Document Title
    const pageTitle = metadata.value.title || identitas.value.appName || 'Jogja Center'
    if (pageTitle) {
      document.title = pageTitle
    }

    // 4. Apply Metadata (meta description, meta keywords, OpenGraph & Twitter Cards)
    if (metadata.value.description) {
      setOrUpdateMetaTag('description', metadata.value.description)
      setOrUpdateMetaTag('og:description', metadata.value.description)
      setOrUpdateMetaTag('twitter:description', metadata.value.description)
    }
    if (metadata.value.keywords) {
      setOrUpdateMetaTag('keywords', metadata.value.keywords)
    }
    if (pageTitle) {
      setOrUpdateMetaTag('title', pageTitle)
      setOrUpdateMetaTag('og:title', pageTitle)
      setOrUpdateMetaTag('twitter:title', pageTitle)
    }

    const appName = identitas.value.appName || 'Jogja Center'
    setOrUpdateMetaTag('og:site_name', appName)
    setOrUpdateMetaTag('og:type', 'website')

    const socialImage = banner.value.imageUrl || identitas.value.logoUrl
    if (socialImage) {
      const fullImgUrl =
        socialImage.startsWith('http://') ||
        socialImage.startsWith('https://') ||
        socialImage.startsWith('data:') ||
        socialImage.startsWith('blob:')
          ? socialImage
          : `${window.location.origin}${socialImage.startsWith('/') ? '' : '/'}${socialImage}`
      setOrUpdateMetaTag('og:image', fullImgUrl)
      setOrUpdateMetaTag('twitter:image', fullImgUrl)
    }
  }

  async function loadPreferences() {
    try {
      const list = await preferenceService.getAll()
      const loadedSections = new Set<string>()

      for (const item of list) {
        // 1. JSON-encoded section keys
        try {
          const parsed = JSON.parse(item.value)
          if (typeof parsed === 'object' && parsed !== null) {
            if (item.key === 'identitas') {
              identitas.value = { ...identitas.value, ...parsed }
              if (identitas.value.logoUrl) identitas.value.logoUrl = resolveAssetUrl(identitas.value.logoUrl)
              if (identitas.value.faviconUrl) identitas.value.faviconUrl = resolveAssetUrl(identitas.value.faviconUrl)
              loadedSections.add('identitas')
              continue
            } else if (item.key === 'warna') {
              warna.value = { ...warna.value, ...parsed }
              loadedSections.add('warna')
              continue
            } else if (item.key === 'banner') {
              banner.value = { ...banner.value, ...parsed }
              if (banner.value.imageUrl) banner.value.imageUrl = resolveAssetUrl(banner.value.imageUrl)
              loadedSections.add('banner')
              continue
            } else if (item.key === 'footer') {
              footer.value = { ...footer.value, ...parsed }
              loadedSections.add('footer')
              continue
            } else if (item.key === 'metadata') {
              metadata.value = { ...metadata.value, ...parsed }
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
          if (item.key === 'banner_title' && item.value) banner.value.title = item.value
          else if (item.key === 'banner_description' && item.value) banner.value.description = item.value
          else if (item.key === 'banner_ctaText' && item.value) banner.value.ctaText = item.value
          else if (item.key === 'banner_ctaLink' && item.value) banner.value.ctaLink = item.value
          else if (item.key === 'banner_imageUrl' && item.value) banner.value.imageUrl = resolveAssetUrl(item.value)
          else if (item.key === 'banner_isEnabled') banner.value.isEnabled = item.value === '1' || item.value === 'true'
        }

        if (!loadedSections.has('identitas')) {
          if (item.key === 'identitas_appName' && item.value) identitas.value.appName = item.value
          else if (item.key === 'identitas_institutionName' && item.value !== undefined) identitas.value.institutionName = item.value
          else if (item.key === 'identitas_logoUrl' && item.value) identitas.value.logoUrl = resolveAssetUrl(item.value)
          else if (item.key === 'identitas_faviconUrl' && item.value) identitas.value.faviconUrl = resolveAssetUrl(item.value)
        }

        if (!loadedSections.has('warna')) {
          if (item.key === 'warna_primary' && item.value) warna.value.primary = item.value
          else if (item.key === 'warna_secondary' && item.value) warna.value.secondary = item.value
          else if (item.key === 'warna_textColor' && item.value) warna.value.textColor = item.value
          else if (item.key === 'warna_bgColor' && item.value) warna.value.bgColor = item.value
        }

        if (!loadedSections.has('footer')) {
          if (item.key === 'footer_title' && item.value) footer.value.title = item.value
          else if (item.key === 'footer_description' && item.value) footer.value.description = item.value
          else if (item.key === 'footer_address' && item.value) footer.value.address = item.value
          else if (item.key === 'footer_phone' && item.value) footer.value.phone = item.value
          else if (item.key === 'footer_email' && item.value) footer.value.email = item.value
          else if (item.key === 'footer_copyright' && item.value) footer.value.copyright = item.value
          else if (item.key === 'footer_instagram' && item.value !== undefined) footer.value.instagram = item.value
          else if (item.key === 'footer_youtube' && item.value !== undefined) footer.value.youtube = item.value
        }

        if (!loadedSections.has('metadata')) {
          if (item.key === 'metadata_metaTitle' && item.value) metadata.value.title = item.value
          else if (item.key === 'metadata_metaDescription' && item.value) metadata.value.description = item.value
          else if (item.key === 'metadata_keywords' && item.value) metadata.value.keywords = item.value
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
    if (key === 'identitas') {
      identitas.value = { ...identitas.value, ...data }
      if (identitas.value.logoUrl) identitas.value.logoUrl = resolveAssetUrl(identitas.value.logoUrl)
      if (identitas.value.faviconUrl) identitas.value.faviconUrl = resolveAssetUrl(identitas.value.faviconUrl)
    } else if (key === 'warna') {
      warna.value = { ...warna.value, ...data }
    } else if (key === 'banner') {
      banner.value = { ...banner.value, ...data }
      if (banner.value.imageUrl) banner.value.imageUrl = resolveAssetUrl(banner.value.imageUrl)
    } else if (key === 'footer') {
      footer.value = { ...footer.value, ...data }
    } else if (key === 'metadata') {
      metadata.value = { ...metadata.value, ...data }
    }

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
