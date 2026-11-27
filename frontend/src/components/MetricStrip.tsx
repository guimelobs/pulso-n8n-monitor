import type { Overview } from '../lib/api'
import { formatDuration, formatInteger, formatPercent } from '../lib/format'

interface Metric {
  label: string
  value: string
  change?: { text: string; tone: 'good' | 'bad' | 'neutral' }
}

function percentChange(current: number | null, previous: number | null, higherIsBetter: boolean): Metric['change'] {
  if (current === null || previous === null || previous === 0) return undefined

  const delta = ((current - previous) / previous) * 100
  if (Math.abs(delta) < 0.5) return { text: 'estável', tone: 'neutral' }

  const better = higherIsBetter ? delta > 0 : delta < 0
  return { text: `${delta > 0 ? '+' : '−'}${Math.abs(Math.round(delta))}%`, tone: better ? 'good' : 'bad' }
}

function pointChange(current: number | null, previous: number | null): Metric['change'] {
  if (current === null || previous === null) return undefined

  const delta = current - previous
  if (Math.abs(delta) < 0.1) return { text: 'estável', tone: 'neutral' }

  const formatted = Math.abs(delta).toLocaleString('pt-BR', { maximumFractionDigits: 1 })
  return { text: `${delta > 0 ? '+' : '−'}${formatted} p.p.`, tone: delta > 0 ? 'good' : 'bad' }
}

export function MetricStrip({ overview }: { overview?: Overview }) {
  const current = overview?.current
  const previous = overview?.previous

  const metrics: Metric[] = [
    {
      label: 'Taxa de sucesso',
      value: formatPercent(current?.success_rate ?? null),
      change: pointChange(current?.success_rate ?? null, previous?.success_rate ?? null),
    },
    {
      label: 'Execuções',
      value: current ? formatInteger(current.total) : '—',
      change: percentChange(current?.total ?? null, previous?.total ?? null, true),
    },
    {
      label: 'Falhas',
      value: current ? formatInteger(current.error) : '—',
      change: percentChange(current?.error ?? null, previous?.error ?? null, false),
    },
    {
      label: 'Duração média',
      value: formatDuration(current?.avg_duration_ms ?? null),
      change: percentChange(current?.avg_duration_ms ?? null, previous?.avg_duration_ms ?? null, false),
    },
    {
      label: 'Duração p95',
      value: formatDuration(current?.p95_duration_ms ?? null),
      change: percentChange(current?.p95_duration_ms ?? null, previous?.p95_duration_ms ?? null, false),
    },
  ]

  return (
    <dl className="metrics" aria-label="Resumo do período">
      {metrics.map((metric) => (
        <div className="metric" key={metric.label}>
          <dt>{metric.label}</dt>
          <dd className="metric-value">{metric.value}</dd>
          <dd className={`metric-change metric-change--${metric.change?.tone ?? 'neutral'}`}>
            {metric.change ? (
              <>
                {metric.change.text} <span className="visually-hidden">em relação ao</span>
                <span aria-hidden="true"> vs.</span> período anterior
              </>
            ) : (
              ' '
            )}
          </dd>
        </div>
      ))}
    </dl>
  )
}
