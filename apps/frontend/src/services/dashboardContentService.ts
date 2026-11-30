import apiClient from './api'
import type { VisibilityType } from './menuService'

export interface DashboardContentItem {
    id: number
    name: string
    description: string
    superset_id: string
    superset_connection_id?: number | null
    superset_connection?: {
        id: number
        host: string
        username: string
    } | null
    menu_id: number
    visibility: VisibilityType
    created_at?: string
    updated_at?: string
    menu?: {
        id: number
        name: string
        description?: string
        visibility?: VisibilityType
    }
}

export interface DashboardContentCreatePayload {
    name: string
    description: string
    superset_id: string
    superset_connection_id?: number | null
    menu_id: number
    visibility: VisibilityType
}

export interface DashboardContentUpdatePayload {
    id: number | string
    name?: string
    description?: string
    superset_id?: string
    superset_connection_id?: number | null
    menu_id?: number
    visibility?: VisibilityType
}

export const dashboardContentService = {
    async getAll(): Promise<DashboardContentItem[]> {
        const response = await apiClient.get<{ data: DashboardContentItem[] }>('/app/dashboard/content')
        return response.data?.data || []
    },

    async getById(id: number | string): Promise<DashboardContentItem> {
        const response = await apiClient.get<{ data: DashboardContentItem }>(`/app/dashboard/content/${id}`)
        return response.data?.data
    },

    async create(payload: DashboardContentCreatePayload): Promise<{ message: string }> {
        const response = await apiClient.post<{ message: string }>('/app/dashboard/content', payload)
        return response.data
    },

    async update(payload: DashboardContentUpdatePayload): Promise<{ message: string }> {
        const response = await apiClient.put<{ message: string }>('/app/dashboard/content', {
            ...payload,
            id: String(payload.id),
        })
        return response.data
    },

    async delete(id: number | string): Promise<{ message: string }> {
        const response = await apiClient.delete<{ message: string }>('/app/dashboard/content', {
            data: { id: String(id) },
        })
        return response.data
    },
}
