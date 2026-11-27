import { useState } from 'react'
import type { Alert } from '../lib/api'
import { formatMoment, plural } from '../lib/format'

interface Props {
  alerts?: Alert[]
  onResolve: (alert: Alert) => Promise<void>
}

export function AlertList({ alerts, onResolve }: Props) {
  const [resolvingId, setResolvingId] = useState<number | null>(null)

  if (!alerts) return <div className="panel-loading" aria-busy="true" />

  if (alerts.length === 0) {
    return <p className="empty">Nenhum alerta até agora. Quando um workflow falhar, ele aparece aqui.</p>
  }

  const resolve = async (alert: Alert) => {
    setResolvingId(alert.id)
    try {
      await onResolve(alert)
    } finally {
      setResolvingId(null)
    }
  }

  return (
    <ol className="alerts">
      {alerts.map((alert) => (
        <li key={alert.id} className={`alert alert--${alert.status}`}>
          <p className="alert-title">
            <span className="alert-workflow">{alert.workflow?.name}</span>
            <span className="alert-count">{plural(alert.failure_count, 'falha', 'falhas')}</span>
          </p>
          {alert.last_error_message && <p className="alert-message">{alert.last_error_message}</p>}
          <p className="alert-meta">
            {alert.status === 'open' ? (
              <>
                Desde {formatMoment(alert.first_failed_at)}
                {alert.notified_at && ', equipe notificada'}
              </>
            ) : (
              <>
                {alert.resolved_by === 'manual' ? 'Resolvido manualmente' : 'Voltou a funcionar'}{' '}
                {alert.resolved_at && formatMoment(alert.resolved_at)}
              </>
            )}
          </p>
          {alert.status === 'open' && (
            <button
              type="button"
              className="button button--quiet"
              disabled={resolvingId === alert.id}
              onClick={() => void resolve(alert)}
            >
              {resolvingId === alert.id ? 'Resolvendo…' : 'Marcar como resolvido'}
            </button>
          )}
        </li>
      ))}
    </ol>
  )
}
