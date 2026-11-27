import { useState } from 'react'
import type { Timeline } from '../lib/api'
import { formatDuration, formatMoment, plural } from '../lib/format'

const tickFormat = new Intl.DateTimeFormat('pt-BR', { hour: '2-digit', minute: '2-digit' })
const dayFormat = new Intl.DateTimeFormat('pt-BR', { day: '2-digit', month: 'short' })

/** Stacked success / failure bars per time bucket, drawn as plain SVG. */
export function TimelineChart({ timeline }: { timeline?: Timeline }) {
  const [hovered, setHovered] = useState<number | null>(null)

  if (!timeline) return <div className="chart chart--loading" aria-busy="true" />

  const points = timeline.data
  const peak = Math.max(1, ...points.map((point) => point.success + point.error))
  const barWidth = 100 / points.length
  const usesDays = timeline.meta.bucket_minutes >= 360
  const labelEvery = Math.ceil(points.length / 6)
  const active = hovered !== null ? points[hovered] : null

  return (
    <figure className="chart">
      <figcaption className="chart-caption">
        {active ? (
          <>
            <strong>{formatMoment(active.bucket)}</strong>
            {' — '}
            {plural(active.success, 'sucesso', 'sucessos')}, {plural(active.error, 'falha', 'falhas')}
            {active.avg_duration_ms !== null && `, média de ${formatDuration(active.avg_duration_ms)}`}
          </>
        ) : (
          <>Passe o mouse sobre as barras para ver cada intervalo. Pico de {peak} execuções.</>
        )}
      </figcaption>

      <div className="chart-plot">
        <svg
          viewBox="0 0 100 100"
          preserveAspectRatio="none"
          role="img"
          aria-label={`Execuções por intervalo de ${timeline.meta.bucket_minutes} minutos`}
          onMouseLeave={() => setHovered(null)}
        >
          {[0.25, 0.5, 0.75].map((fraction) => (
            <line key={fraction} className="chart-grid" x1="0" x2="100" y1={100 * fraction} y2={100 * fraction} />
          ))}
          {points.map((point, index) => {
            const successHeight = (point.success / peak) * 100
            const errorHeight = (point.error / peak) * 100
            const x = index * barWidth
            const gap = Math.min(barWidth * 0.25, 0.6)

            return (
              <g key={point.bucket} className={hovered === index ? 'chart-bar is-active' : 'chart-bar'}>
                <rect
                  className="chart-hit"
                  x={x}
                  y={0}
                  width={barWidth}
                  height={100}
                  onMouseEnter={() => setHovered(index)}
                />
                <rect
                  className="chart-success"
                  x={x + gap / 2}
                  y={100 - successHeight - errorHeight}
                  width={barWidth - gap}
                  height={successHeight}
                />
                <rect
                  className="chart-error"
                  x={x + gap / 2}
                  y={100 - errorHeight}
                  width={barWidth - gap}
                  height={errorHeight}
                />
              </g>
            )
          })}
        </svg>
        <span className="chart-peak">{peak}</span>
      </div>

      <div className="chart-axis" aria-hidden="true">
        {points.map((point, index) =>
          index % labelEvery === 0 ? (
            <span key={point.bucket} style={{ left: `${(index + 0.5) * barWidth}%` }}>
              {(usesDays ? dayFormat : tickFormat).format(new Date(point.bucket))}
            </span>
          ) : null,
        )}
      </div>

      <ul className="chart-legend">
        <li className="legend-success">Sucesso</li>
        <li className="legend-error">Falha</li>
      </ul>
    </figure>
  )
}
