const locale = 'pt-BR'

const integer = new Intl.NumberFormat(locale)
const oneDecimal = new Intl.NumberFormat(locale, { maximumFractionDigits: 1, minimumFractionDigits: 1 })
const relative = new Intl.RelativeTimeFormat(locale, { numeric: 'auto' })
const time = new Intl.DateTimeFormat(locale, { hour: '2-digit', minute: '2-digit' })
const dayTime = new Intl.DateTimeFormat(locale, { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' })
const fullDate = new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'medium' })

export const formatInteger = (value: number) => integer.format(value)

export const formatPercent = (value: number | null) => (value === null ? '—' : `${oneDecimal.format(value)}%`)

export function formatDuration(ms: number | null): string {
  if (ms === null) return '—'
  if (ms < 1000) return `${ms} ms`
  if (ms < 60_000) return `${oneDecimal.format(ms / 1000)} s`

  const minutes = Math.floor(ms / 60_000)
  const seconds = Math.round((ms % 60_000) / 1000)

  return seconds > 0 ? `${minutes} min ${seconds} s` : `${minutes} min`
}

export function formatRelative(iso: string | null, now = Date.now()): string {
  if (!iso) return 'nunca'

  const seconds = Math.round((new Date(iso).getTime() - now) / 1000)
  const abs = Math.abs(seconds)

  if (abs < 45) return 'agora mesmo'
  if (abs < 3600) return relative.format(Math.round(seconds / 60), 'minute')
  if (abs < 86_400) return relative.format(Math.round(seconds / 3600), 'hour')

  return relative.format(Math.round(seconds / 86_400), 'day')
}

/** Short time for today, day + time otherwise. */
export function formatMoment(iso: string, now = new Date()): string {
  const date = new Date(iso)
  const isToday = date.toDateString() === now.toDateString()

  return isToday ? `hoje, ${time.format(date)}` : dayTime.format(date)
}

export const formatFullDate = (iso: string) => fullDate.format(new Date(iso))

export const formatClock = (iso: string) => time.format(new Date(iso))

export const plural = (count: number, singular: string, pluralForm: string) =>
  `${formatInteger(count)} ${count === 1 ? singular : pluralForm}`
