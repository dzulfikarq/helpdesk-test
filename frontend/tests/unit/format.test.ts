import { describe, expect, it } from 'vitest'
import { apiErrorMessage, formatDateTime, STATUS_LABELS } from '~/utils/format'

describe('formatDateTime', () => {
  it('returns a dash for empty or invalid input', () => {
    expect(formatDateTime(null)).toBe('-')
    expect(formatDateTime(undefined)).toBe('-')
    expect(formatDateTime('not-a-date')).toBe('-')
  })

  it('formats an ISO timestamp in Jakarta time', () => {
    // 2026-01-02T03:04:00Z is 10:04 in Asia/Jakarta (UTC+7)
    const formatted = formatDateTime('2026-01-02T03:04:00Z')
    expect(formatted).toContain('2026')
    expect(formatted).toMatch(/10[.:]04/)
  })
})

describe('apiErrorMessage', () => {
  it('prefers the first field validation error', () => {
    const error = { data: { message: 'The given data was invalid.', errors: { email: ['Email wajib diisi.'] } } }
    expect(apiErrorMessage(error)).toBe('Email wajib diisi.')
  })

  it('falls back to the top-level message', () => {
    expect(apiErrorMessage({ data: { message: 'Forbidden.' } })).toBe('Forbidden.')
  })

  it('uses the fallback when the error has no usable body', () => {
    expect(apiErrorMessage(new Error('network'), 'Gagal.')).toBe('Gagal.')
    expect(apiErrorMessage(undefined, 'Gagal.')).toBe('Gagal.')
  })
})

describe('labels', () => {
  it('has a label for every ticket status', () => {
    expect(Object.keys(STATUS_LABELS)).toEqual(['open', 'in_progress', 'resolved', 'closed'])
  })
})
