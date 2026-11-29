import apiClient from './api'
import type { AdminUserItem, InviteUserPayload, EditUserPayload } from '@/types/user'

export const userService = {
    async getUsers(): Promise<AdminUserItem[]> {
        const response = await apiClient.get<any[]>('/app/user')
        if (!Array.isArray(response.data)) {
            return []
        }

        return response.data.map((u) => {
            const roleNames: string[] = Array.isArray(u.roles) && u.roles.length > 0
                ? u.roles.map((r: any) => (typeof r === 'string' ? r : r.name)).filter(Boolean)
                : ['User']
            const primaryRole = roleNames[0] || 'User'
            const capitalizedRole = primaryRole.charAt(0).toUpperCase() + primaryRole.slice(1)
            const displayName = u.fullname || (u.email ? u.email.split('@')[0] : 'User')
            const initials = displayName
                .split(' ')
                .filter(Boolean)
                .map((part: string) => part[0])
                .join('')
                .slice(0, 2)
                .toUpperCase()

            const statusInvite: 'Aktif' | 'Belum Aktif' | 'Expired' =
                u.status_invite === 'Expired'
                    ? 'Expired'
                    : u.status_invite === 'Belum Aktif'
                      ? 'Belum Aktif'
                      : 'Aktif'

            return {
                id: u.id ?? null,
                invitationId: u.invitation_id,
                isInvitation: Boolean(u.is_invitation),
                initials: initials || 'U',
                name: displayName,
                username: u.username || '',
                email: u.email,
                role: capitalizedRole,
                roles: roleNames,
                unitKerja: 'Pemerintah Kota Yogyakarta',
                status: statusInvite === 'Aktif' ? 'Aktif' : 'Menunggu',
                statusInvite,
                joinedDate: u.created_at
                    ? new Date(u.created_at).toLocaleDateString('id-ID', {
                          day: '2-digit',
                          month: 'short',
                          year: 'numeric',
                      })
                    : 'Baru saja',
            }
        })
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

    async deleteInvitation(invitationId: string): Promise<{ message: string }> {
        const response = await apiClient.delete<{ message: string }>(`/app/user/invitation/${invitationId}`)
        return response.data
    },

    async getRoles(): Promise<Array<{ id: number; name: string }>> {
        const response = await apiClient.get<Array<{ id: number; name: string }>>('/app/roles')
        return Array.isArray(response.data) ? response.data : []
    },
}
