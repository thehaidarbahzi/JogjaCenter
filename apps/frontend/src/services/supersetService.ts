import apiClient from './api'

export interface SupersetItem {
    id: number
    host: string
    username: string
    password?: string
    dashboards_count?: number
    created_at?: string
    updated_at?: string
}

export interface SupersetCreatePayload {
    host: string
    username: string
    password: string
}

export interface SupersetUpdatePayload {
    id: number | string
    host?: string
    username?: string
    password?: string
}

export interface SupersetTestPayload {
    host: string
    username?: string
    password?: string
    id?: number | string
}

export interface SupersetDashboardOption {
    id: number | string
    title: string
    published: boolean
    embedded_uuid: string | null
    has_embedded: boolean
}

export const supersetService = {
    async getAll(): Promise<SupersetItem[]> {
        const response = await apiClient.get<{ data: SupersetItem[] }>('/app/setting/superset')
        return response.data?.data || []
    },

    async getById(id: number | string): Promise<SupersetItem> {
        const response = await apiClient.get<{ data: SupersetItem }>(`/app/setting/superset/${id}`)
        return response.data?.data
    },

    async create(payload: SupersetCreatePayload): Promise<{ message: string }> {
        const response = await apiClient.post<{ message: string }>('/app/setting/superset', payload)
        return response.data
    },

    async update(payload: SupersetUpdatePayload): Promise<{ message: string }> {
        const response = await apiClient.put<{ message: string }>('/app/setting/superset', {
            ...payload,
            id: String(payload.id),
        })
        return response.data
    },

    async delete(id: number | string): Promise<{ message: string }> {
        const response = await apiClient.delete<{ message: string }>('/app/setting/superset', {
            data: { id: String(id) },
        })
        return response.data
    },

    async testConnection(payload: SupersetTestPayload): Promise<{ message: string }> {
        const response = await apiClient.post<{ message: string }>('/app/setting/superset/test-connection', payload)
        return response.data
    },

    async getDashboards(connectionId: number | string): Promise<SupersetDashboardOption[]> {
        const response = await apiClient.get<{ data: SupersetDashboardOption[] }>(
            `/app/setting/superset/${connectionId}/dashboards`
        )
        return response.data?.data || []
    },

    async fetchGuestToken(
        dashboardId?: string,
        menuContentId?: number | string
    ): Promise<{ token: string; dashboard_id: string; superset_domain: string }> {
        const body: Record<string, string | number> = {}
        if (dashboardId) body.dashboard_id = dashboardId
        if (menuContentId !== undefined && menuContentId !== null && menuContentId !== '') {
            body.menu_content_id = menuContentId
        }
        const response = await apiClient.post<{ token: string; dashboard_id: string; superset_domain: string }>(
            '/app/dashboard/guest-token',
            body
        )
        return response.data
    },
}
