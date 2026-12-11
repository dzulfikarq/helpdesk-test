import type { Role, TicketPriority, TicketStatus } from '~/types/api'

export const STATUS_LABELS: Record<TicketStatus, string> = {
  open: 'Open',
  in_progress: 'In Progress',
  resolved: 'Resolved',
  closed: 'Closed',
}

export const PRIORITY_LABELS: Record<TicketPriority, string> = {
  low: 'Low',
  medium: 'Medium',
  high: 'High',
}

export const ROLE_LABELS: Record<Role, string> = {
  user: 'User',
  agent: 'Agent',
  admin: 'Admin',
}

/**
 * Format an ISO timestamp for display (Indonesian locale, Jakarta time).
 * Returns '-' for empty or unparseable input instead of "Invalid Date".
 */
export function formatDateTime(value: string | null | undefined): string {
  if (!value) return '-'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return '-'

  return new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'Asia/Jakarta',
  }).format(date)
}

export function formatFileSize(bytes: number): string {
  if (bytes < 1024) return `${bytes} B`
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KiB`
  return `${(bytes / (1024 * 1024)).toFixed(1)} MiB`
}

/**
 * Extract a human-readable message from an API error. Prefers the first
 * field-level validation error, then the top-level message.
 */
export function apiErrorMessage(error: unknown, fallback = 'Terjadi kesalahan. Silakan coba lagi.'): string {
  const data = (error as { data?: { message?: unknown, errors?: Record<string, string[]> } })?.data
  const firstFieldError = data?.errors ? Object.values(data.errors)[0]?.[0] : undefined
  if (typeof firstFieldError === 'string') return firstFieldError
  if (typeof data?.message === 'string' && data.message) return data.message
  return fallback
}
