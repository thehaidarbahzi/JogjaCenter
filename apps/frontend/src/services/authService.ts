import apiClient from './api'

export interface LoginPayload {
    email?: string
    username?: string
    password: string
    remember?: boolean
}

export type PermissionActions = {
    lihat: boolean
    buat: boolean
    ubah: boolean
    hapus: boolean
}

export type EffectivePermissions = Record<string, PermissionActions>

export interface LoginResponse {
    token: string
    message?: string
    user?: {
        id: number
        email: string
        fullname?: string
        username?: string
        roles?: string[]
        permissions?: EffectivePermissions
    }
}

export interface ResetRequestPayload {
    email: string
    id?: string
}

export interface ResetValidatePayload {
    id: string
    code: string
}

export interface ResetUserPayload {
    id: string
    password: string
    bearerToken?: string
}

export interface AcceptInvitationPayload {
    id: string
    password: string
    fullname?: string
    username?: string
}

export const authService = {
    async login(payload: LoginPayload): Promise<LoginResponse> {
        const response = await apiClient.post<LoginResponse>('/auth/login', payload)
        return response.data
    },

    async me(): Promise<LoginResponse['user'] | null> {
        const response = await apiClient.get<{ user: LoginResponse['user'] }>('/auth/me')
        return response.data?.user || null
    },

    async logout(): Promise<void> {
        try {
            await apiClient.post('/auth/logout')
        } catch {
            // Ignore if already expired
        } finally {
            localStorage.removeItem('token')
            localStorage.removeItem('user')
            sessionStorage.removeItem('token')
            sessionStorage.removeItem('user')
        }
    },

    async validateInvitation(id: string): Promise<{ valid: boolean; email?: string; role_id?: number }> {
        const response = await apiClient.post('/auth/register/validate', {
            id,
            token: id,
        })
        return response.data
    },

    async requestReset(payload: ResetRequestPayload): Promise<{ token?: string; message?: string }> {
        const response = await apiClient.post('/auth/request-reset', payload)
        return response.data
    },

    async validateReset(payload: ResetValidatePayload): Promise<{ token?: string; message?: string }> {
        const response = await apiClient.post('/auth/validate-reset', {
            id: payload.id,
            token: payload.id,
            code: payload.code,
        })
        return response.data
    },

    async resetPassword(payload: ResetUserPayload): Promise<{ message: string }> {
        const headers: Record<string, string> = {}
        const tokenVal = payload.bearerToken || payload.id
        if (payload.bearerToken) {
            headers['Authorization'] = `Bearer ${payload.bearerToken}`
        }
        const response = await apiClient.post<{ message: string }>(
            '/auth/reset',
            {
                id: payload.id,
                token: tokenVal,
                password: payload.password,
            },
            { headers }
        )
        return response.data
    },

    async acceptInvitation(payload: AcceptInvitationPayload): Promise<{ message: string }> {
        const response = await apiClient.post<{ message: string }>(
            '/auth/register/invitation',
            payload
        )
        return response.data
    },
}
