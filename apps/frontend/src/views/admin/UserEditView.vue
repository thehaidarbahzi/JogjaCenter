<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { UserCog, ChevronDown, CheckCircle2, AlertCircle } from 'lucide-vue-next'
import { userService } from '@/services/userServices'

const router = useRouter()
const route = useRoute()

const userId = route.params.id as string

const form = ref({
  name: '',
  username: '',
  email: '',
  role: 'User',
  statusInvite: 'Aktif',
})

const isLoading = ref(false)
const isLoaded = ref(false)
const errorMessage = ref('')
const successMessage = ref('')

onMounted(async () => {
  if (userId) {
    try {
      const user = await userService.getUserById(userId)

      if (user) {
        form.value.name = user.fullname || user.name || ''
        form.value.username = user.username || ''
        form.value.email = user.email || ''

        const rolesArr = user.roles || []
        const roleStr = (
          Array.isArray(rolesArr) && rolesArr.length > 0
            ? (typeof rolesArr[0] === 'string' ? rolesArr[0] : rolesArr[0].name)
            : (user.role || '')
        ).toLowerCase()

        form.value.role = roleStr.includes('super')
          ? 'Superadmin'
          : roleStr.includes('admin')
            ? 'Admin'
            : 'User'
        form.value.statusInvite = user.status || 'Aktif'
      }
    } catch (e: any) {
      console.warn('Gagal memuat data pengguna:', e)
      errorMessage.value = e?.response?.data?.message || 'Gagal memuat data pengguna.'
    } finally {
      isLoaded.value = true
    }
  } else {
    isLoaded.value = true
  }
})

function handleBack() {
  router.push('/admin/users')
}

async function handleSave() {
  if (!userId) return
  isLoading.value = true
  errorMessage.value = ''
  successMessage.value = ''

  try {
    await userService.updateUser(userId, {
      fullname: form.value.name.trim(),
      username: form.value.username?.trim() ? form.value.username.trim() : null,
      email: form.value.email.trim(),
      role: form.value.role,
    })
    successMessage.value = 'Perubahan data pengguna berhasil disimpan!'
    setTimeout(() => {
      router.push('/admin/users')
    }, 800)
  } catch (err: any) {
    console.error('Gagal memperbarui pengguna:', err)
    const errors = err.response?.data?.errors
    if (errors && typeof errors === 'object') {
      const firstErr = Object.values(errors).flat()[0]
      if (typeof firstErr === 'string' && firstErr) {
        errorMessage.value = firstErr
        return
      }
    }
    errorMessage.value =
      err.response?.data?.message || 'Gagal menyimpan perubahan data pengguna.'
  } finally {
    isLoading.value = false
  }
}
</script>

<template>
  <div class="flex flex-col gap-[24px] w-full max-w-[1200px] font-sans">
    <!-- Header & Breadcrumbs (Figma: Edit Pengguna 353:50581) -->
    <div class="flex flex-col gap-[4px] items-start w-full">
      <nav class="text-[12px] leading-[18px] font-normal flex items-center gap-[6px]">
        <router-link to="/admin/users" class="text-[#2952cc] hover:underline">Pengguna</router-link>
        <span class="text-[#2952cc]">/</span>
        <span class="text-[#2952cc]">{{ form.name || 'Edit User' }}</span>
      </nav>
      <h1 class="font-bold text-[28px] leading-[36px] text-[#0f172a] w-full">
        Edit Pengguna
      </h1>
      <p class="font-normal text-[14px] leading-[22px] text-[#64748b] w-full">
        Perbarui identitas, peran, dan keamanan akun pengguna.
      </p>
    </div>

    <!-- Error Alert -->
    <div
      v-if="errorMessage"
      class="p-[14px] bg-rose-50 border border-rose-200 rounded-[8px] text-[13px] text-rose-700 flex items-center gap-2"
    >
      <AlertCircle class="size-4 shrink-0 text-rose-600" />
      <span>{{ errorMessage }}</span>
    </div>

    <!-- Success Alert -->
    <div
      v-if="successMessage"
      class="p-[14px] bg-emerald-50 border border-emerald-200 rounded-[8px] text-[13px] text-emerald-800 flex items-center gap-2"
    >
      <CheckCircle2 class="size-4 shrink-0 text-emerald-600" />
      <span>{{ successMessage }}</span>
    </div>

    <!-- Edit User Form Card (Figma: Edit user form card) -->
    <form
      @submit.prevent="handleSave"
      class="bg-white rounded-[12px] border border-[#e2e8f0] p-[24px] sm:p-[32px] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] flex flex-col gap-[20px] w-full"
    >
      <!-- Form section header -->
      <div class="flex items-center gap-[12px] w-full">
        <div class="size-[40px] rounded-[8px] bg-[#eaf0ff] flex items-center justify-center shrink-0">
          <UserCog class="size-[20px] text-[#2952cc]" />
        </div>
        <div class="flex flex-col gap-[2px]">
          <h2 class="font-semibold text-[16px] leading-[24px] text-[#0f172a]">
            Data pengguna
          </h2>
          <p class="font-normal text-[12px] leading-[18px] text-[#64748b]">
            Perubahan peran akan berlaku pada sesi masuk berikutnya.
          </p>
        </div>
      </div>

      <!-- User fields -->
      <div class="flex flex-col gap-[16px] w-full">
        <!-- Row 1: Nama Lengkap & Username -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-[16px] w-full">
          <!-- Nama Lengkap -->
          <div class="flex flex-col gap-[4px] items-start w-full">
            <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
              Nama Lengkap
            </label>
            <input
              v-model="form.name"
              type="text"
              required
              maxlength="100"
              placeholder="Masukkan nama lengkap"
              :class="[
                'w-full h-[48px] rounded-[8px] border bg-white px-[16px] text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#64748b] focus:outline-none transition shadow-xs',
                isLoaded && !form.name.trim()
                  ? 'border-[#d33027] focus:border-[#d33027]'
                  : 'border-[#e2e8f0] focus:border-[#2952cc]',
              ]"
            />
            <p v-if="isLoaded && !form.name.trim()" class="text-[12px] leading-[18px] text-[#d33027]">
              Nama lengkap tidak boleh kosong.
            </p>
          </div>

          <!-- Username -->
          <div class="flex flex-col gap-[4px] items-start w-full">
            <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
              Username
            </label>
            <input
              v-model="form.username"
              type="text"
              maxlength="30"
              placeholder="Masukkan username (opsional)"
              :class="[
                'w-full h-[48px] rounded-[8px] border bg-white px-[16px] text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#64748b] focus:outline-none transition shadow-xs',
                errorMessage && !form.username.trim()
                  ? 'border-[#d33027] focus:border-[#d33027]'
                  : 'border-[#e2e8f0] focus:border-[#2952cc]',
              ]"
            />
            <p v-if="errorMessage && !form.username.trim()" class="text-[12px] leading-[18px] text-[#d33027]">
              Username tidak boleh kosong
            </p>
          </div>
        </div>

        <!-- Row 2: Email & Role -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-[16px] w-full">
          <!-- Email -->
          <div class="flex flex-col gap-[4px] items-start w-full">
            <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
              Email
            </label>
            <input
              v-model="form.email"
              type="email"
              required
              maxlength="255"
              placeholder="contoh@jogjakota.go.id"
              :class="[
                'w-full h-[48px] rounded-[8px] border bg-white px-[16px] text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#64748b] focus:outline-none transition shadow-xs',
                !form.email.trim() || (errorMessage && errorMessage.toLowerCase().includes('email'))
                  ? 'border-[#d33027] focus:border-[#d33027]'
                  : 'border-[#e2e8f0] focus:border-[#2952cc]',
              ]"
            />
            <p
              v-if="!form.email.trim() || (errorMessage && errorMessage.toLowerCase().includes('email'))"
              class="text-[12px] leading-[18px] text-[#d33027]"
            >
              {{ !form.email.trim() ? 'Alamat email wajib diisi.' : errorMessage }}
            </p>
          </div>

          <!-- Role -->
          <div class="flex flex-col gap-[4px] items-start w-full">
            <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
              Role
            </label>
            <div class="relative w-full">
              <select
                v-model="form.role"
                required
                class="w-full h-[48px] appearance-none rounded-[8px] border border-[#e2e8f0] bg-white px-[16px] pr-[40px] text-[14px] leading-[22px] text-[#0f172a] focus:border-[#2952cc] focus:outline-none transition shadow-xs cursor-pointer"
              >
                <option value="Superadmin">Super Admin</option>
                <option value="Admin">Admin</option>
                <option value="User">User</option>
              </select>
              <ChevronDown class="size-[16px] text-[#64748b] absolute right-[16px] top-1/2 -translate-y-1/2 pointer-events-none" />
            </div>
          </div>
        </div>

        <!-- Row 3: Status Invite -->
        <div class="flex flex-col gap-[4px] items-start w-full">
          <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
            Status Invite
          </label>
          <input
            v-model="form.statusInvite"
            type="text"
            readonly
            class="w-full h-[48px] rounded-[8px] border border-[#e2e8f0] bg-slate-50 px-[16px] text-[14px] leading-[22px] text-[#475569] font-medium cursor-not-allowed shadow-xs"
          />
        </div>
      </div>

      <!-- Form actions (Figma: Form actions) -->
      <div class="flex items-center justify-end gap-[12px] pt-[4px] w-full">
        <button
          type="button"
          @click="handleBack"
          class="h-[48px] w-full sm:w-[136px] rounded-[8px] bg-[#d33027] hover:bg-red-700 active:bg-red-800 text-white font-medium text-[14px] leading-[20px] shadow-xs transition flex items-center justify-center cursor-pointer"
        >
          Batal
        </button>
        <button
          type="submit"
          :disabled="isLoading"
          class="h-[48px] w-full sm:w-[184px] rounded-[8px] bg-[#2952cc] hover:bg-blue-700 active:bg-blue-800 text-white font-medium text-[14px] leading-[20px] shadow-xs transition flex items-center justify-center cursor-pointer disabled:opacity-60"
        >
          <span v-if="!isLoading">Simpan Perubahan</span>
          <span v-else>Menyimpan...</span>
        </button>
      </div>
    </form>
  </div>
</template>
