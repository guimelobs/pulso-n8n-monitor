import { useCallback, useEffect, useRef, useState } from 'react'

interface PollingState<T> {
  data?: T
  error?: string
  updatedAt?: number
}

/**
 * Loads data immediately, then again every `intervalMs` while the tab is visible.
 * Changing `key` triggers an immediate reload; responses from older keys are ignored.
 */
export function usePolling<T>(load: () => Promise<T>, key: string, intervalMs = 15_000) {
  const [state, setState] = useState<PollingState<T>>({})
  const loadRef = useRef(load)
  const requestId = useRef(0)

  useEffect(() => {
    loadRef.current = load
  })

  const refresh = useCallback(async () => {
    const currentRequest = ++requestId.current

    try {
      const data = await loadRef.current()
      if (currentRequest === requestId.current) {
        setState({ data, updatedAt: Date.now() })
      }
    } catch (error) {
      if (currentRequest === requestId.current) {
        setState((previous) => ({ ...previous, error: error instanceof Error ? error.message : String(error) }))
      }
    }
  }, [])

  useEffect(() => {
    void refresh()

    const timer = window.setInterval(() => {
      if (!document.hidden) void refresh()
    }, intervalMs)

    const onVisible = () => {
      if (!document.hidden) void refresh()
    }
    document.addEventListener('visibilitychange', onVisible)

    return () => {
      window.clearInterval(timer)
      document.removeEventListener('visibilitychange', onVisible)
    }
  }, [key, intervalMs, refresh])

  return { ...state, refresh }
}

/** Re-renders every `intervalMs` so relative times ("há 2 min") stay fresh. */
export function useNow(intervalMs = 10_000) {
  const [now, setNow] = useState(() => Date.now())

  useEffect(() => {
    const timer = window.setInterval(() => setNow(Date.now()), intervalMs)
    return () => window.clearInterval(timer)
  }, [intervalMs])

  return now
}
