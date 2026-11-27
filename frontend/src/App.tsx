import { useCallback, useMemo, useState } from 'react'
import { AlertList } from './components/AlertList'
import { ExecutionDrawer } from './components/ExecutionDrawer'
import { ExecutionTable } from './components/ExecutionTable'
import { MetricStrip } from './components/MetricStrip'
import { StatusHeadline } from './components/StatusHeadline'
import { TimelineChart } from './components/TimelineChart'
import { WorkflowList } from './components/WorkflowList'
import { api, type Alert, type Execution, type ExecutionStatus, type Workflow } from './lib/api'
import { formatRelative } from './lib/format'
import { useNow, usePolling } from './lib/usePolling'

const windows = [
  { hours: 1, label: '1 h', phrase: 'na última hora' },
  { hours: 24, label: '24 h', phrase: 'nas últimas 24 horas' },
  { hours: 24 * 7, label: '7 dias', phrase: 'nos últimos 7 dias' },
  { hours: 24 * 30, label: '30 dias', phrase: 'nos últimos 30 dias' },
] as const

export default function App() {
  const [hours, setHours] = useState<number>(24)
  const [status, setStatus] = useState<ExecutionStatus>()
  const [workflowFilter, setWorkflowFilter] = useState<Pick<Workflow, 'id' | 'name'>>()
  const [page, setPage] = useState(1)
  const [openExecution, setOpenExecution] = useState<Execution | null>(null)
  const now = useNow()

  const dashboard = usePolling(
    async () => {
      const [overview, timeline, workflows, alerts] = await Promise.all([
        api.overview(hours),
        api.timeline(hours),
        api.workflows(hours),
        api.alerts(),
      ])
      return { overview, timeline, workflows, alerts }
    },
    `dashboard-${hours}`,
  )

  const executions = usePolling(
    () => api.executions({ status, workflowId: workflowFilter?.id, page }),
    `executions-${status}-${workflowFilter?.id}-${page}`,
  )

  const openAlerts = useMemo(
    () => dashboard.data?.alerts.filter((alert) => alert.status === 'open') ?? [],
    [dashboard.data],
  )

  const { refresh: refreshDashboard } = dashboard
  const resolveAlert = useCallback(
    async (alert: Alert) => {
      await api.resolveAlert(alert.id)
      await refreshDashboard()
    },
    [refreshDashboard],
  )

  const selectWorkflow = (workflow: Workflow) => {
    setWorkflowFilter({ id: workflow.id, name: workflow.name })
    setPage(1)
    document.getElementById('execucoes')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }

  const currentWindow = windows.find((option) => option.hours === hours) ?? windows[1]
  const error = dashboard.error ?? executions.error

  return (
    <div className="page">
      <header className="masthead">
        <p className="brand">
          <svg viewBox="0 0 32 32" aria-hidden="true" className="brand-mark">
            <path d="M3 17h7l3-7 5 13 3-6h8" />
          </svg>
          Pulso
          <span className="brand-sub">monitor de automações n8n</span>
        </p>

        <div className="masthead-controls">
          <div className="segmented" role="group" aria-label="Período">
            {windows.map((option) => (
              <button
                key={option.hours}
                type="button"
                aria-pressed={option.hours === hours}
                onClick={() => setHours(option.hours)}
              >
                {option.label}
              </button>
            ))}
          </div>
          <p className="live" aria-live="polite">
            {dashboard.updatedAt ? `Atualizado ${formatRelative(new Date(dashboard.updatedAt).toISOString(), now)}` : 'Conectando…'}
          </p>
        </div>
      </header>

      {error && (
        <p className="banner" role="alert">
          {error}
        </p>
      )}

      <main>
        <StatusHeadline overview={dashboard.data?.overview} openAlerts={openAlerts} hoursLabel={currentWindow.phrase} />

        <MetricStrip overview={dashboard.data?.overview} />

        <div className="layout">
          <section className="panel panel--chart" aria-labelledby="titulo-volume">
            <h2 id="titulo-volume">Execuções {currentWindow.phrase}</h2>
            <TimelineChart timeline={dashboard.data?.timeline} />
          </section>

          <section className="panel panel--alerts" aria-labelledby="titulo-alertas">
            <h2 id="titulo-alertas">Alertas</h2>
            <AlertList alerts={dashboard.data?.alerts} onResolve={resolveAlert} />
          </section>

          <section className="panel panel--workflows" aria-labelledby="titulo-workflows">
            <h2 id="titulo-workflows">Workflows</h2>
            <WorkflowList
              workflows={dashboard.data?.workflows}
              selectedId={workflowFilter?.id}
              now={now}
              onSelect={selectWorkflow}
            />
          </section>

          <section className="panel panel--executions" id="execucoes" aria-labelledby="titulo-execucoes">
            <h2 id="titulo-execucoes">Execuções</h2>
            <ExecutionTable
              page={executions.data}
              status={status}
              workflowName={workflowFilter?.name}
              onStatusChange={(next) => {
                setStatus(next)
                setPage(1)
              }}
              onClearWorkflow={() => {
                setWorkflowFilter(undefined)
                setPage(1)
              }}
              onPageChange={setPage}
              onOpen={setOpenExecution}
            />
          </section>
        </div>
      </main>

      <ExecutionDrawer execution={openExecution} onClose={() => setOpenExecution(null)} />
    </div>
  )
}
