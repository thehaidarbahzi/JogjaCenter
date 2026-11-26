export type UserStatus = 'Aktif' | 'Menunggu' | 'Nonaktif' | 'Belum Aktif' | 'Expired'

export interface AdminUserItem {
    id: number | null
    invitationId?: string
    isInvitation?: boolean
    initials: string
    name: string
    username?: string
    email: string
    role: string
    roles?: string[]
    unitKerja: string
    status: UserStatus
    statusInvite?: 'Aktif' | 'Belum Aktif' | 'Expired'
    joinedDate: string
}

export interface InviteUserPayload {
    name?: string
    email: string
    role: string
    unitKerja?: string
    invitationMessage?: string
    autoActivate?: boolean
}

export interface EditUserPayload {
    name?: string
    fullname?: string
    username?: string | null
    email?: string
    role?: string
    role_id?: number | string
    unitKerja?: string
    isActive?: boolean
}
