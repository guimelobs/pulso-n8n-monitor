import type { Workflow } from '../lib/api'
import { formatDuration, formatMoment, formatPercent, formatRelative } from '../lib/format'

interface Props {
  workflows?: Workflow[]
  selectedId?: number
  now: number
  onSelect: (workflow: Workflow) => void
}

const PulseSlots = 40

/** One tick per recent execution, oldest on the left: the workflow's heartbeat. */
function Pulse({ workflow }: { workflow: Workflow }) {
  const padding = PulseSlots - workflow.recent.length
  const failures = workflow.recent.filter((execution) => execution.status === 'error').length

  return (
    <span
      className="pulse"
      role="img"
      aria-label={`Últimas ${workflow.recent.length} execuções: ${failures} com falha`}
    >
      {Array.from({ length: padding }, (_, index) => (
        <span key={`empty-${index}`} className="pulse-tick pulse-tick--empty" />
      ))}
      {workflow.recent.map((execution, index) => (
        <span
          key={execution.id}
          className={`pulse-tick pulse-tick--${execution.status}`}
          style={{ animationDelay: `${(padding + index) * 12}ms` }}
          title={`${execution.status === 'error' ? 'Falha' : 'Sucesso'} — ${formatMoment(execution.finished_at)}, ${formatDuration(execution.duration_ms)}`}
        />
      ))}
    </span>
  )
}

export function WorkflowList({ workflows, selectedId, now, onSelect }: Props) {
  if (!workflows) return <div className="panel-loading" aria-busy="true" />

  if (workflows.length === 0) {
    return <p className="empty">Os workflows aparecem aqui assim que o n8n enviar a primeira execução.</p>
  }

  return (
    <table className="workflows">
      <caption className="visually-hidden">Workflows monitorados</caption>
      <thead>
        <tr>
          <th scope="col">Workflow</th>
          <th scope="col" className="col-pulse">
            Últimas execuções
          </th>
          <th scope="col" className="num">
            Sucesso no período
          </th>
          <th scope="col" className="num col-duration">
            Média
          </th>
          <th scope="col" className="col-last">
            Última
          </th>
        </tr>
      </thead>
      <tbody>
        {workflows.map((workflow) => (
          <tr
            key={workflow.id}
            className={[
              workflow.open_alert ? 'is-failing' : '',
              workflow.id === selectedId ? 'is-selected' : '',
            ].join(' ')}
          >
            <th scope="row">
              <button type="button" className="workflow-name" onClick={() => onSelect(workflow)}>
                {workflow.name}
              </button>
              <span className="workflow-id">
                {workflow.open_alert
                  ? `Falhando desde ${formatMoment(workflow.open_alert.first_failed_at)}`
                  : `ID ${workflow.n8n_id}`}
              </span>
            </th>
            <td className="col-pulse">
              <Pulse workflow={workflow} />
            </td>
            <td className="num">{formatPercent(workflow.success_rate)}</td>
            <td className="num col-duration">{formatDuration(workflow.avg_duration_ms)}</td>
            <td className="col-last">{formatRelative(workflow.last_execution_at, now)}</td>
          </tr>
        ))}
      </tbody>
    </table>
  )
}
