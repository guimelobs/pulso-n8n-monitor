export type ExecutionStatus = 'success' | 'error'
export type AlertStatus = 'open' | 'resolved'

export interface Summary {
  total: number
  success: number
  error: number
  success_rate: number | null
  avg_duration_ms: number | null
  p95_duration_ms: number | null
  active_workflows: number
}

export interface Overview {
  window: { hours: number; since: string; until: string }
  current: Summary
  previous: Summary
  open_alerts: number
}

export interface TimelinePoint {
  bucket: string
  success: number
  error: number
  avg_duration_ms: number | null
}

export interface Timeline {
  data: TimelinePoint[]
  meta: { bucket_minutes: number; hours: number }
}

export interface WorkflowRef {
  id: number
  n8n_id: string
  name: string
}

export interface Alert {
  id: number
  status: AlertStatus
  failure_count: number
  last_error_message: string | null
  first_failed_at: string
  last_failed_at: string
  notified_at: string | null
  resolved_at: string | null
  resolved_by: 'auto' | 'manual' | null
  workflow?: WorkflowRef
}

export interface RecentExecution {
  id: number
  status: ExecutionStatus
  finished_at: string
  duration_ms: number | null
}

export interface Workflow {
  id: number
  n8n_id: string
  name: string
  last_execution_at: string | null
  executions: number
  failures: number
  success_rate: number | null
  avg_duration_ms: number | null
  recent: RecentExecution[]
  open_alert: Alert | null
}

export interface Execution {
  id: number
  n8n_execution_id: string
  status: ExecutionStatus
  mode: string | null
  started_at: string | null
  finished_at: string
  duration_ms: number | null
  error_message: string | null
  error_node: string | null
  payload?: unknown
  workflow?: WorkflowRef
}

export interface Paginated<T> {
  data: T[]
  meta: { current_page: number; last_page: number; per_page: number; total: number }
}

export interface ExecutionFilters {
  status?: ExecutionStatus
  workflowId?: number
  page?: number
}

const baseUrl = import.meta.env.VITE_API_URL ?? '/api/v1'

export class ApiError extends Error {
  readonly status: number

  constructor(message: string, status: number) {
    super(message)
    this.status = status
  }
}

async function request<T>(path: string, init?: RequestInit): Promise<T> {
  let response: Response

  try {
    response = await fetch(`${baseUrl}${path}`, {
      ...init,
      headers: { Accept: 'application/json', ...init?.headers },
    })
  } catch {
    throw new ApiError('Não foi possível conectar à API. Verifique se o backend está rodando.', 0)
  }

  if (!response.ok) {
    const body = await response.json().catch(() => null)
    throw new ApiError(body?.message ?? `A API respondeu com erro ${response.status}.`, response.status)
  }

  return response.json() as Promise<T>
}

export const api = {
  overview: (hours: number) =>
    request<{ data: Overview }>(`/metrics/overview?hours=${hours}`).then((body) => body.data),

  timeline: (hours: number) => request<Timeline>(`/metrics/timeline?hours=${hours}`),

  workflows: (hours: number) =>
    request<{ data: Workflow[] }>(`/workflows?hours=${hours}`).then((body) => body.data),

  alerts: () => request<Paginated<Alert>>('/alerts').then((body) => body.data),

  executions: ({ status, workflowId, page = 1 }: ExecutionFilters) => {
    const query = new URLSearchParams({ page: String(page), per_page: '15' })
    if (status) query.set('status', status)
    if (workflowId) query.set('workflow_id', String(workflowId))

    return request<Paginated<Execution>>(`/executions?${query}`)
  },

  execution: (id: number) =>
    request<{ data: Execution }>(`/executions/${id}`).then((body) => body.data),

  resolveAlert: (id: number) =>
    request<{ data: Alert }>(`/alerts/${id}/resolve`, { method: 'PATCH' }).then((body) => body.data),
}
