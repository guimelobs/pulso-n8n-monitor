import { useEffect, useRef, useState } from 'react'
import { api, type Execution } from '../lib/api'
import { formatDuration, formatFullDate } from '../lib/format'

interface Props {
  execution: Execution | null
  onClose: () => void
}

/** Side panel with every field n8n reported, including the raw payload. */
export function ExecutionDrawer({ execution, onClose }: Props) {
  const dialogRef = useRef<HTMLDialogElement>(null)
  const [loaded, setLoaded] = useState<{ id: number; detail?: Execution; error?: string } | null>(null)
  const isCurrent = execution !== null && loaded?.id === execution.id
  const detail = isCurrent ? (loaded.detail ?? null) : null
  const error = isCurrent ? (loaded.error ?? null) : null

  useEffect(() => {
    const dialog = dialogRef.current
    if (!dialog) return

    if (execution && !dialog.open) dialog.showModal()
    if (!execution && dialog.open) dialog.close()
  }, [execution])

  useEffect(() => {
    if (!execution) return

    let cancelled = false
    const { id } = execution

    api
      .execution(id)
      .then((result) => !cancelled && setLoaded({ id, detail: result }))
      .catch((reason: Error) => !cancelled && setLoaded({ id, error: reason.message }))

    return () => {
      cancelled = true
    }
  }, [execution])

  const shown = detail ?? execution

  return (
    <dialog
      ref={dialogRef}
      className="drawer"
      aria-labelledby="drawer-title"
      onClose={onClose}
      onClick={(event) => event.target === dialogRef.current && onClose()}
    >
      {shown && (
        <div className="drawer-body">
          <header className="drawer-header">
            <h2 id="drawer-title">{shown.workflow?.name}</h2>
            <button type="button" className="button button--quiet" onClick={onClose}>
              Fechar
            </button>
          </header>

          <p className={`status status--${shown.status}`}>{shown.status === 'error' ? 'Falhou' : 'Concluída com sucesso'}</p>

          {shown.status === 'error' && (
            <div className="drawer-error">
              {shown.error_node && <p className="drawer-error-node">No nó “{shown.error_node}”</p>}
              <p>{shown.error_message ?? 'O n8n não enviou a mensagem de erro.'}</p>
            </div>
          )}

          <dl className="facts">
            <dt>Execução no n8n</dt>
            <dd>#{shown.n8n_execution_id}</dd>
            <dt>Modo</dt>
            <dd>{shown.mode ?? '—'}</dd>
            <dt>Início</dt>
            <dd>{shown.started_at ? formatFullDate(shown.started_at) : '—'}</dd>
            <dt>Fim</dt>
            <dd>{formatFullDate(shown.finished_at)}</dd>
            <dt>Duração</dt>
            <dd>{formatDuration(shown.duration_ms)}</dd>
            <dt>ID do workflow</dt>
            <dd>{shown.workflow?.n8n_id}</dd>
          </dl>

          <h3>Dados enviados</h3>
          {error ? (
            <p className="empty">{error}</p>
          ) : !detail ? (
            <div className="panel-loading" aria-busy="true" />
          ) : detail.payload ? (
            <pre className="payload">{JSON.stringify(detail.payload, null, 2)}</pre>
          ) : (
            <p className="empty">
              Essa execução não enviou o campo <code>payload</code>.
            </p>
          )}
        </div>
      )}
    </dialog>
  )
}
