<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import {
  UserPlus,
  ChevronDown,
  MailCheck,
  CheckCircle2,
  AlertCircle,
  Copy,
  ExternalLink,
} from 'lucide-vue-next'
import { userService } from '@/services/userServices'

const router = useRouter()

const email = ref('')
const role = ref('')
const isLoading = ref(false)
const errorMessage = ref('')
const successMessage = ref('')
const activationLink = ref('')
const copied = ref(false)

function handleBack() {
  router.push('/admin/users')
}

async function handleSubmit() {
  errorMessage.value = ''
  successMessage.value = ''
  activationLink.value = ''

  if (!email.value || !role.value) return
  isLoading.value = true

  try {
    const res = await userService.inviteUser({
      email: email.value.trim(),
      role: role.value,
    })
    successMessage.value = 'Undangan berhasil dikirim ke alamat email!'
    if (res.invitation_id) {
      activationLink.value = `${window.location.origin}/activate/${res.invitation_id}`
    } else if (res.activation_url) {
      activationLink.value = res.activation_url
    }
  } catch (error: any) {
    errorMessage.value =
      error.response?.data?.message ||
      'Gagal mengirim undangan. Periksa kembali email dan hak akses akun Anda.'
  } finally {
    isLoading.value = false
  }
}

function copyActivationLink() {
  if (activationLink.value) {
    navigator.clipboard.writeText(activationLink.value)
    copied.value = true
    setTimeout(() => {
      copied.value = false
    }, 2000)
  }
}
</script>

<template>
  <div class="flex flex-col gap-[24px] w-full max-w-[1200px] font-sans">
    <!-- Header & Breadcrumbs (Figma: Invite Pengguna) -->
    <div class="flex flex-col gap-[4px] items-start w-full">
      <nav class="text-[12px] leading-[18px] font-normal flex items-center gap-[6px]">
        <router-link to="/admin/users" class="text-[#2952cc] hover:underline">
          Pengguna
        </router-link>
        <span class="text-[#2952cc]">/</span>
        <span class="text-[#2952cc]">Undangan baru</span>
      </nav>
      <h1 class="font-bold text-[28px] leading-[36px] text-[#0f172a] w-full">
        Invite Pengguna
      </h1>
      <p class="font-normal text-[14px] leading-[22px] text-[#64748b] w-full">
        Kirim akses awal dan tentukan lingkup kerja pengguna baru.
      </p>
    </div>

    <!-- Success Alert -->
    <div
      v-if="successMessage"
      class="p-[16px] bg-emerald-50 border border-emerald-200 rounded-[8px] text-[13px] text-emerald-800 flex flex-col gap-3"
    >
      <div class="flex items-center gap-2">
        <CheckCircle2 class="size-5 shrink-0 text-emerald-600" />
        <span class="font-medium">{{ successMessage }}</span>
      </div>

      <!-- Quick Activation Link for Testing -->
      <div
        v-if="activationLink"
        class="bg-white/90 border border-emerald-200 rounded-[6px] p-3 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2"
      >
        <div class="flex flex-col min-w-0">
          <span class="text-[11px] text-[#475569] font-medium uppercase tracking-wider">
            Tautan Aktivasi (Untuk Pengujian Langsung):
          </span>
          <span class="text-[12px] text-slate-700 font-mono truncate select-all">
            {{ activationLink }}
          </span>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <button
            type="button"
            @click="copyActivationLink"
            class="h-[32px] px-3 rounded-[6px] bg-white border border-[#cbd5e1] hover:bg-slate-50 text-[12px] font-medium text-slate-700 flex items-center gap-1.5 transition cursor-pointer"
          >
            <Copy class="size-3.5" />
            <span>{{ copied ? 'Disalin!' : 'Salin' }}</span>
          </button>
          <a
            :href="activationLink"
            target="_blank"
            class="h-[32px] px-3 rounded-[6px] bg-[#2952cc] hover:bg-[#1f3f96] text-white text-[12px] font-medium flex items-center gap-1.5 transition"
          >
            <ExternalLink class="size-3.5" />
            <span>Buka Link</span>
          </a>
        </div>
      </div>
    </div>

    <!-- Invitation Form Card (Figma: Invitation form card) -->
    <form
      @submit.prevent="handleSubmit"
      class="bg-white rounded-[12px] border border-[#e2e8f0] p-[24px] sm:p-[32px] shadow-[0px_4px_16px_0px_rgba(15,23,42,0.04)] flex flex-col gap-[20px] w-full"
    >
      <!-- Form section header -->
      <div class="flex items-center gap-[12px] w-full">
        <div class="size-[40px] rounded-[8px] bg-[#eaf0ff] flex items-center justify-center shrink-0">
          <UserPlus class="size-[20px] text-[#2952cc]" />
        </div>
        <div class="flex flex-col gap-[2px]">
          <h2 class="font-semibold text-[16px] leading-[24px] text-[#0f172a]">
            Informasi pengguna
          </h2>
          <p class="font-normal text-[12px] leading-[18px] text-[#64748b]">
            Isi data sesuai identitas pengguna.
          </p>
        </div>
      </div>

      <!-- Error Alert (Figma 353:54260 - Inside Card) -->
      <div
        v-if="errorMessage"
        class="p-[12px] bg-[#ffece9] border border-[#f5c2bc] rounded-[8px] text-[12px] leading-[18px] text-[#d33027] flex items-center gap-[10px] w-full font-medium"
      >
        <div class="size-[20px] rounded-full bg-[#d33027] text-white flex items-center justify-center shrink-0">
          <AlertCircle class="size-[14px]" />
        </div>
        <span>{{ errorMessage }}</span>
      </div>

      <!-- Identity fields (Email input) -->
      <div class="flex flex-col gap-[4px] items-start w-full">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
          Email
        </label>
        <input
          v-model="email"
          type="email"
          required
          maxlength="255"
          placeholder="nama@email.com"
          :class="[
            'w-full h-[48px] rounded-[8px] border bg-white px-[16px] text-[14px] leading-[22px] text-[#0f172a] placeholder:text-[#64748b] focus:outline-none transition shadow-xs',
            errorMessage
              ? 'border-[#d33027] focus:border-[#d33027]'
              : 'border-[#e2e8f0] focus:border-[#2952cc]',
          ]"
        />
      </div>

      <!-- Access fields (Select field - Role) -->
      <div class="flex flex-col gap-[4px] items-start w-full">
        <label class="font-medium text-[14px] leading-[20px] text-[#0f172a]">
          Role
        </label>
        <div class="relative w-full">
          <select
            v-model="role"
            required
            class="w-full h-[48px] appearance-none rounded-[8px] border border-[#e2e8f0] bg-white px-[16px] pr-[40px] text-[14px] leading-[22px] text-[#0f172a] focus:border-[#2952cc] focus:outline-none transition shadow-xs cursor-pointer invalid:text-[#475569]"
          >
            <option value="" disabled selected>Pilih role pengguna</option>
            <option value="Superadmin">Super Admin</option>
            <option value="Admin">Admin</option>
            <option value="User">User</option>
          </select>
          <ChevronDown class="size-[16px] text-[#64748b] absolute right-[16px] top-1/2 -translate-y-1/2 pointer-events-none" />
        </div>
      </div>

      <!-- Active status notice (Figma: Active status) -->
      <div class="flex items-center h-[24px]">
        <p class="font-normal text-[14px] leading-[22px] text-[#475569]">
          Akun pengguna aktif setelah proses aktivasi selesai
        </p>
      </div>

      <!-- Invitation notice (Figma: Invitation notice) -->
      <div class="bg-[#fbf3dc] rounded-[8px] p-[12px] flex items-center gap-[10px] w-full">
        <MailCheck class="size-[20px] shrink-0 text-[#7a5600]" />
        <p class="flex-1 font-normal text-[14px] leading-[22px] text-[#7a5600]">
          Sistem akan mengirim link aktivasi yang berlaku selama 24 jam melalui email.
        </p>
      </div>

      <!-- Form actions (Figma: Form actions - Kembali & Kirim Undangan) -->
      <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-[12px] w-full pt-[4px]">
        <button
          type="button"
          @click="handleBack"
          class="h-[48px] sm:w-[136px] rounded-[8px] bg-[#d33027] hover:bg-red-700 active:bg-red-800 text-white font-medium text-[14px] leading-[20px] transition flex items-center justify-center cursor-pointer shadow-xs"
        >
          Kembali
        </button>

        <button
          type="submit"
          :disabled="isLoading || !email || !role"
          class="h-[48px] sm:w-[184px] rounded-[8px] bg-[#2952cc] hover:bg-blue-700 active:bg-blue-800 text-white font-medium text-[14px] leading-[20px] transition flex items-center justify-center cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed shadow-xs"
        >
          <span v-if="!isLoading">Kirim Undangan</span>
          <span v-else>Mengirim...</span>
        </button>
      </div>
    </form>
  </div>
</template>
