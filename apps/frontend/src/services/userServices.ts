import apiClient from './api'
import type { AdminUserItem, InviteUserPayload, EditUserPayload } from '@/types/user'

const defaultMockUsers: AdminUserItem[] = [
    {
        id: 1,
        initials: 'AP',
        name: 'Ayu Prameswari',
        username: 'ayu.prameswari',
        email: 'ayu.prameswari@jogjakota.go.id',
        role: 'Superadmin',
        unitKerja: 'Dinas Kominfo',
        status: 'Aktif',
        joinedDate: '12 Sep 2026',
    },
    {
        id: 2,
        initials: 'BS',
        name: 'Bima Saputra',
        username: 'bima.saputra',
        email: 'bima.saputra@jogjakota.go.id',
        role: 'Admin',
        unitKerja: 'Bappeda',
        status: 'Aktif',
        joinedDate: '08 Sep 2026',
    },
    {
        id: 3,
        initials: 'CN',
        name: 'Citra Ningrum',
        username: 'citra.ningrum',
        email: 'citra.ningrum@jogjakota.go.id',
        role: 'User',
        unitKerja: 'Dinas Kesehatan',
        status: 'Menunggu',
        joinedDate: '03 Sep 2026',
    },
    {
        id: 4,
        initials: 'DP',
        name: 'Dimas Prabowo',
        username: 'dimas.prabowo',
        email: 'dimas.prabowo@jogjakota.go.id',
        role: 'Admin',
        unitKerja: 'Dinas Pariwisata',
        status: 'Aktif',
        joinedDate: '28 Agu 2026',
    },
    {
        id: 5,
        initials: 'EL',
        name: 'Eka Lestari',
        username: 'eka.lestari',
        email: 'eka.lestari@jogjakota.go.id',
        role: 'User',
        unitKerja: 'Sekretariat Daerah',
        status: 'Nonaktif',
        joinedDate: '19 Agu 2026',
    },
]

export const userService = {
    async getUsers(): Promise<AdminUserItem[]> {
        try {
            const response = await apiClient.get<any[]>('/app/user')
            if (response.data && Array.isArray(response.data)) {
                return response.data.map((u) => {
                    const roleName = u.roles && u.roles.length > 0 ? u.roles[0].name : 'User'
                    const capitalizedRole = roleName.charAt(0).toUpperCase() + roleName.slice(1)
                    const displayName = u.fullname || u.email.split('@')[0]
                    const initials = displayName
                        .split(' ')
                        .map((part: string) => part[0])
                        .join('')
                        .slice(0, 2)
                        .toUpperCase()

                    return {
                        id: u.id,
                        initials: initials || 'U',
                        name: displayName,
                        username: u.username || '',
                        email: u.email,
                        role: capitalizedRole,
                        unitKerja: 'Pemerintah Kota Yogyakarta',
                        status: 'Aktif',
                        joinedDate: u.created_at
                            ? new Date(u.created_at).toLocaleDateString('id-ID', {
                                  day: '2-digit',
                                  month: 'short',
                                  year: 'numeric',
                              })
                            : 'Baru saja',
                    }
                })
            }
        } catch (err) {
            console.warn('Backend user list unavailable, using default fallback:', err)
        }
        return defaultMockUsers
    },

    async getUserById(id: number | string): Promise<any> {
        const response = await apiClient.get<any>(`/app/user/${id}`)
        return response.data?.user || response.data?.data || response.data
    },

    async inviteUser(payload: InviteUserPayload): Promise<{ message?: string; invitation_id?: string; activation_url?: string }> {
        let inviterId = 1
        try {
            const raw = localStorage.getItem('user')
            if (raw) {
                const parsed = JSON.parse(raw)
                if (parsed.id) inviterId = Number(parsed.id)
            }
        } catch {
            // fallback
        }

        const roleNormalized = (payload.role || '').toLowerCase()
        let roleId = 3 // 3: user
        if (roleNormalized.includes('super')) {
            roleId = 1 // 1: superadmin
        } else if (roleNormalized.includes('admin')) {
            roleId = 2 // 2: admin
        } else {
            roleId = 3 // 3: user
        }

        const response = await apiClient.post<{ message: string; invitation_id?: string; activation_url?: string }>('/app/user/invite', {
            email: payload.email,
            role: roleId,
            inviter: inviterId,
        })
        return response.data
    },

    async updateUser(
        id: number | string,
        payload: EditUserPayload
    ): Promise<{ message: string; user?: any }> {
        const roleNormalized = (payload.role || '').toLowerCase()
        let roleId: number | string = payload.role_id || roleNormalized
        if (roleNormalized.includes('super')) {
            roleId = 1
        } else if (roleNormalized.includes('admin')) {
            roleId = 2
        } else if (roleNormalized.includes('user')) {
            roleId = 3
        }

        const body: Record<string, any> = {
            fullname: payload.fullname || payload.name,
            email: payload.email,
            role_id: roleId,
        }
        if (payload.username !== undefined) {
            body.username = payload.username
        }

        const response = await apiClient.put<{ message: string; user?: any }>(`/app/user/${id}`, body)
        return response.data
    },

    async deleteUser(id: number | string): Promise<{ message: string }> {
        const response = await apiClient.delete<{ message: string }>(`/app/user/${id}`)
        return response.data
    },
}
