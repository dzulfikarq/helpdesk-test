import { beforeEach, describe, expect, it, vi } from 'vitest'
import { mockNuxtImport, mountSuspended } from '@nuxt/test-utils/runtime'
import { flushPromises } from '@vue/test-utils'
import TicketAttachments from '~/components/TicketAttachments.vue'
import { formatFileSize } from '~/utils/format'
import type { Attachment } from '~/types/api'

const { api } = vi.hoisted(() => ({ api: vi.fn() }))
mockNuxtImport('useApi', () => () => api)

const attachment: Attachment = {
  id: 12,
  original_name: 'bukti résumé.png',
  mime_type: 'image/png',
  size: 2048,
  uploader: { id: 1, name: 'Demo User', role: 'user' },
  created_at: '2026-12-11T03:00:00Z',
}

beforeEach(() => {
  api.mockReset()
  vi.restoreAllMocks()
})

describe('attachment size', () => {
  it('formats zero, bytes, KiB, and limit in MiB', () => {
    expect(formatFileSize(0)).toBe('0 B')
    expect(formatFileSize(1023)).toBe('1023 B')
    expect(formatFileSize(1024)).toBe('1.0 KiB')
    expect(formatFileSize(5242880)).toBe('5.0 MiB')
  })
})

describe('TicketAttachments', () => {
  it('shows empty state, limits, and disabled upload before file selection', async () => {
    const wrapper = await mountSuspended(TicketAttachments, { props: { ticketId: 7, attachments: [] } })
    expect(wrapper.text()).toContain('Belum ada lampiran.')
    expect(wrapper.text()).toContain('5.242.880 byte')
    expect(wrapper.get('input[type=file]').attributes('accept')).toContain('.pdf')
    expect(wrapper.get('button[type=submit]').attributes('disabled')).toBeDefined()
    await wrapper.get('form').trigger('submit')
    expect(api).not.toHaveBeenCalled()
  })

  it('renders original name, size, uploader, time, and download action', async () => {
    const wrapper = await mountSuspended(TicketAttachments, { props: { ticketId: 7, attachments: [attachment] } })
    expect(wrapper.text()).toContain(attachment.original_name)
    expect(wrapper.text()).toContain('2.0 KiB')
    expect(wrapper.text()).toContain('Demo User')
    expect(wrapper.text()).toContain('2026')
    expect(wrapper.get('button[type=button]').attributes('aria-label')).toBe(`Unduh ${attachment.original_name}`)
  })

  it('uploads FormData, shows loading, emits metadata, and clears selection', async () => {
    let resolveUpload!: (value: { data: Attachment }) => void
    api.mockReturnValue(new Promise(resolve => resolveUpload = resolve))
    const wrapper = await mountSuspended(TicketAttachments, { props: { ticketId: 7, attachments: [] } })
    const file = new File(['png'], 'screenshot.png', { type: 'image/png' })
    const input = wrapper.get('input[type=file]')
    Object.defineProperty(input.element, 'files', { value: [file], configurable: true })
    await input.trigger('change')
    await wrapper.get('form').trigger('submit')

    expect(wrapper.text()).toContain('Mengunggah...')
    expect(input.attributes('disabled')).toBeDefined()
    const [path, options] = api.mock.calls[0]!
    expect(path).toBe('/tickets/7/attachments')
    expect(options.method).toBe('POST')
    expect(options.body).toBeInstanceOf(FormData)
    const uploadedFile = options.body.get('file') as File
    expect(uploadedFile.name).toBe(file.name)
    expect(uploadedFile.type).toBe(file.type)
    expect(await uploadedFile.text()).toBe('png')
    expect(options.headers).toBeUndefined()

    resolveUpload({ data: attachment })
    await flushPromises()
    expect(wrapper.emitted('uploaded')).toEqual([[attachment]])
    expect(wrapper.get('button[type=submit]').attributes('disabled')).toBeDefined()
    await wrapper.setProps({ attachments: [attachment] })
    expect(wrapper.text()).toContain('Lampiran (1)')
    expect(wrapper.text()).toContain(attachment.original_name)
  })

  it('shows server validation errors and retains selected file for retry', async () => {
    api.mockRejectedValue({ data: { message: 'Invalid data', errors: { file: ['The file must not be greater than 5120 kilobytes.'] } } })
    const wrapper = await mountSuspended(TicketAttachments, { props: { ticketId: 7, attachments: [] } })
    const input = wrapper.get('input[type=file]')
    Object.defineProperty(input.element, 'files', { value: [new File(['x'], 'x.png')], configurable: true })
    await input.trigger('change')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(wrapper.get('[role=alert]').text()).toBe('The file must not be greater than 5120 kilobytes.')
    expect(wrapper.emitted('uploaded')).toBeUndefined()
    expect(wrapper.get('button[type=submit]').attributes('disabled')).toBeUndefined()
  })

  it('downloads authenticated API blob with original filename and revokes object URL', async () => {
    const blob = new Blob(['binary'], { type: 'image/png' })
    api.mockResolvedValue(blob)
    const createUrl = vi.spyOn(URL, 'createObjectURL').mockReturnValue('blob:attachment-test')
    const revokeUrl = vi.spyOn(URL, 'revokeObjectURL').mockImplementation(() => {})
    let downloadedName = ''
    vi.spyOn(HTMLAnchorElement.prototype, 'click').mockImplementation(function (this: HTMLAnchorElement) {
      downloadedName = this.download
      expect(this.href).toBe('blob:attachment-test')
      expect(this.isConnected).toBe(true)
    })
    const wrapper = await mountSuspended(TicketAttachments, { props: { ticketId: 7, attachments: [attachment] } })
    await wrapper.get('button[type=button]').trigger('click')
    await flushPromises()

    expect(api).toHaveBeenCalledWith('/attachments/12/download', { responseType: 'blob' })
    expect(createUrl).toHaveBeenCalledWith(blob)
    expect(downloadedName).toBe(attachment.original_name)
    expect(document.querySelector('a[download]')).toBeNull()
    await vi.waitFor(() => expect(revokeUrl).toHaveBeenCalledWith('blob:attachment-test'))
  })

  it('shows download failures without generating a link', async () => {
    api.mockRejectedValue(new Error('network unavailable'))
    const wrapper = await mountSuspended(TicketAttachments, { props: { ticketId: 7, attachments: [attachment] } })
    await wrapper.get('button[type=button]').trigger('click')
    await flushPromises()
    expect(wrapper.get('[role=alert]').text()).toContain('Gagal mengunduh lampiran.')
    expect(wrapper.get('button[type=button]').attributes('disabled')).toBeUndefined()
  })
})
