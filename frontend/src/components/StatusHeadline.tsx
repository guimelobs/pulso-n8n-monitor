import type { Alert, Overview } from '../lib/api'
import { formatClock, formatInteger, plural } from '../lib/format'

interface Props {
  overview?: Overview
  openAlerts: Alert[]
  hoursLabel: string
}

/** The one-sentence answer to "is anything broken right now?". */
export function StatusHeadline({ overview, openAlerts, hoursLabel }: Props) {
  if (!overview) {
    return (
      <section className="headline" aria-busy="true">
        <h1 className="headline-title headline-title--muted">Lendo as execuções…</h1>
      </section>
    )
  }

  if (openAlerts.length > 0) {
    const [worst, ...others] = [...openAlerts].sort((a, b) => b.failure_count - a.failure_count)

    return (
      <section className="headline headline--failing">
        <h1 className="headline-title">
          {openAlerts.length === 1
            ? '1 automação está falhando'
            : `${openAlerts.length} automações estão falhando`}
        </h1>
        <p className="headline-detail">
          <strong>{worst.workflow?.name}</strong> falhou {plural(worst.failure_count, 'vez', 'vezes seguidas')}
          {', a última às '}
          {formatClock(worst.last_failed_at)}
          {worst.last_error_message ? `: “${worst.last_error_message}”.` : '.'}
          {others.length > 0 && ` Além dela, ${plural(others.length, 'outra precisa', 'outras precisam')} de atenção.`}
        </p>
      </section>
    )
  }

  if (overview.current.total === 0) {
    return (
      <section className="headline">
        <h1 className="headline-title">Nenhuma execução recebida {hoursLabel}</h1>
        <p className="headline-detail">
          Importe os workflows da pasta <code>n8n/</code> no seu n8n para começar a enviar execuções para o
          monitor.
        </p>
      </section>
    )
  }

  return (
    <section className="headline headline--healthy">
      <h1 className="headline-title">Todas as automações estão rodando</h1>
      <p className="headline-detail">
        {formatInteger(overview.current.total)} execuções {hoursLabel} em{' '}
        {plural(overview.current.active_workflows, 'workflow', 'workflows')}, sem falhas pendentes.
      </p>
    </section>
  )
}
