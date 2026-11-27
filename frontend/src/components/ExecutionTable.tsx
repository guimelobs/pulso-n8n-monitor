import type { Execution, ExecutionStatus, Paginated } from '../lib/api'
import { formatDuration, formatInteger, formatMoment } from '../lib/format'

interface Props {
  page?: Paginated<Execution>
  status?: ExecutionStatus
  workflowName?: string
  onStatusChange: (status?: ExecutionStatus) => void
  onClearWorkflow: () => void
  onPageChange: (page: number) => void
  onOpen: (execution: Execution) => void
}

const statusLabel: Record<ExecutionStatus, string> = { success: 'Sucesso', error: 'Falha' }

export function ExecutionTable({
  page,
  status,
  workflowName,
  onStatusChange,
  onClearWorkflow,
  onPageChange,
  onOpen,
}: Props) {
  return (
    <>
      <div className="toolbar">
        <div className="segmented" role="group" aria-label="Filtrar por resultado">
          <button type="button" aria-pressed={!status} onClick={() => onStatusChange(undefined)}>
            Todas
          </button>
          <button type="button" aria-pressed={status === 'error'} onClick={() => onStatusChange('error')}>
            Só falhas
          </button>
          <button type="button" aria-pressed={status === 'success'} onClick={() => onStatusChange('success')}>
            Só sucessos
          </button>
        </div>
        {workflowName && (
          <button type="button" className="chip" onClick={onClearWorkflow} aria-label={`Remover filtro ${workflowName}`}>
            {workflowName}
            <span aria-hidden="true">×</span>
          </button>
        )}
        {page && <span className="toolbar-count">{formatInteger(page.meta.total)} execuções</span>}
      </div>

      {!page ? (
        <div className="panel-loading" aria-busy="true" />
      ) : page.data.length === 0 ? (
        <p className="empty">Nenhuma execução com esses filtros.</p>
      ) : (
        <div className="table-scroll">
          <table className="executions">
            <caption className="visually-hidden">Execuções recentes</caption>
            <thead>
              <tr>
                <th scope="col">Resultado</th>
                <th scope="col">Workflow</th>
                <th scope="col">Detalhe</th>
                <th scope="col" className="num">
                  Duração
                </th>
                <th scope="col">Terminou</th>
              </tr>
            </thead>
            <tbody>
              {page.data.map((execution) => (
                <tr key={execution.id} className={`is-${execution.status}`}>
                  <td>
                    <span className={`status status--${execution.status}`}>{statusLabel[execution.status]}</span>
                  </td>
                  <td>
                    <button type="button" className="link" onClick={() => onOpen(execution)}>
                      {execution.workflow?.name}
                    </button>
                  </td>
                  <td className="execution-detail">
                    {execution.status === 'error'
                      ? [execution.error_node, execution.error_message].filter(Boolean).join(': ')
                      : `#${execution.n8n_execution_id}${execution.mode ? `, ${execution.mode}` : ''}`}
                  </td>
                  <td className="num">{formatDuration(execution.duration_ms)}</td>
                  <td className="nowrap">{formatMoment(execution.finished_at)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {page && page.meta.last_page > 1 && (
        <nav className="pager" aria-label="Páginas de execuções">
          <button
            type="button"
            className="button button--quiet"
            disabled={page.meta.current_page <= 1}
            onClick={() => onPageChange(page.meta.current_page - 1)}
          >
            Anteriores
          </button>
          <span>
            Página {page.meta.current_page} de {page.meta.last_page}
          </span>
          <button
            type="button"
            className="button button--quiet"
            disabled={page.meta.current_page >= page.meta.last_page}
            onClick={() => onPageChange(page.meta.current_page + 1)}
          >
            Próximas
          </button>
        </nav>
      )}
    </>
  )
}
