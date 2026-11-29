import apiClient from './api'

export type VisibilityType = 'public' | 'private' | 'off'

export interface MenuItem {
    id: number
    name: string
    description: string
    visibility: VisibilityType
    created_at?: string
    updated_at?: string
    contents?: any[]
}

export interface MenuCreatePayload {
    name: string
    description: string
    visibility: VisibilityType
}

export interface MenuUpdatePayload {
    id: number | string
    name?: string
    description?: string
    visibility?: VisibilityType
}

export const menuService = {
    async getAll(): Promise<MenuItem[]> {
        const response = await apiClient.get<{ data: MenuItem[] }>('/app/dashboard/menu')
        return response.data?.data || []
    },

    async getById(id: number | string): Promise<MenuItem> {
        const response = await apiClient.get<{ data: MenuItem }>(`/app/dashboard/menu/${id}`)
        return response.data?.data
    },

    async create(payload: MenuCreatePayload): Promise<{ message: string }> {
        const response = await apiClient.post<{ message: string }>('/app/dashboard/menu', payload)
        return response.data
    },

    async update(payload: MenuUpdatePayload): Promise<{ message: string }> {
        const response = await apiClient.put<{ message: string }>('/app/dashboard/menu', {
            ...payload,
            id: String(payload.id),
        })
        return response.data
    },

    async delete(id: number | string, force = false): Promise<{ message: string }> {
        const response = await apiClient.delete<{ message: string }>('/app/dashboard/menu', {
            data: { id: String(id), force },
        })
        return response.data
    },
}
