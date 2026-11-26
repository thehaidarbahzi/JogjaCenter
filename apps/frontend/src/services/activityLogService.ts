import apiClient from './api'

export interface ActivityUser {
    id: number
    fullname?: string
    email?: string
    roles?: { name: string }[] | string[]
}

export interface ActivityLogItem {
    id: number
    log_name: string | null
    description: string
    subject_type: string | null
    subject_id: string | null
    causer_type: string | null
    causer_id: number | null
    causer?: ActivityUser | null
    properties?: Record<string, any> | null
    attribute_changes?: Record<string, any> | null
    event?: string | null
    created_at: string
    updated_at: string
}

export interface ActivityLogFilter {
    log_name?: string
    event?: string
    causer_id?: number
    subject_type?: string
    search?: string
    role?: string
    from?: string
    to?: string
    per_page?: number
    page?: number
}

export interface ActivityLogPaginationMeta {
    current_page: number
    per_page: number
    total: number
    last_page: number
}

export interface ActivityLogResponse {
    data: ActivityLogItem[]
    meta: ActivityLogPaginationMeta
}

export const activityLogService = {
    async getLogs(filters?: ActivityLogFilter): Promise<ActivityLogResponse> {
        const response = await apiClient.get<ActivityLogResponse>('/app/dashboard/logs', {
            params: filters,
        })
        return response.data
    },

    async getLogById(id: number | string): Promise<ActivityLogItem> {
        const response = await apiClient.get<{ data: ActivityLogItem }>(`/app/dashboard/logs/${id}`)
        return response.data.data
    },
}
