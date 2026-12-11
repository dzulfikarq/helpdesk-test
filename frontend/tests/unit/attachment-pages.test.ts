import { beforeEach, describe, expect, it, vi } from 'vitest'
import { mockNuxtImport, mountSuspended } from '@nuxt/test-utils/runtime'
import { flushPromises } from '@vue/test-utils'
import { ref } from 'vue'
import { clearNuxtData } from '#app'
import TicketList from '~/pages/index.vue'
import TicketDetail from '~/pages/tickets/[id].vue'
import TicketAttachments from '~/components/TicketAttachments.vue'
import type { Attachment, Ticket } from '~/types/api'

const { api } = vi.hoisted(() => ({ api: vi.fn() }))
mockNuxtImport('useApi', () => () => api)
mockNuxtImport('useRoute', () => () => ({ params: { id: '7' }, query: {}, matched: [], path: '/', fullPath: '/', hash: '', meta: {} }))
mockNuxtImport('useAuth', () => () => ({ isStaff: ref(false) }))

const attachment: Attachment = {
  id: 12, original_name: 'proof.pdf', mime_type: 'application/pdf', size: 123,
  uploader: { id: 1, name: 'Reporter', role: 'user' }, created_at: '2026-12-11T03:00:00Z',
}

function ticket(id: number, count: number): Ticket {
  return {
    id, title: `Ticket ${id}`, description: 'Existing description', status: 'open', priority: 'medium',
    reporter: { id: 1, name: 'Reporter', role: 'user' }, assignee: null,
    comments: [], comments_count: 0, attachments: [], attachments_count: count,
    created_at: '2026-12-11T03:00:00Z', updated_at: '2026-12-11T03:00:00Z',
  }
}

beforeEach(() => {
  api.mockReset()
  clearNuxtData()
})

describe('attachment page integration', () => {
  it('displays nonzero and zero attachment counts on ticket list', async () => {
    api.mockResolvedValue({ data: [ticket(7, 2), ticket(8, 0)] })
    const wrapper = await mountSuspended(TicketList)
    await flushPromises()
    expect(wrapper.findAll('th').map(header => header.text())).toContain('Lampiran')
    const rows = wrapper.findAll('tbody tr')
    expect(rows[0]!.findAll('td')[7]!.text()).toBe('2')
    expect(rows[1]!.findAll('td')[7]!.text()).toBe('0')
  })

  it('updates detail attachments after upload event without page refresh', async () => {
    api.mockResolvedValue({ data: ticket(7, 0) })
    const wrapper = await mountSuspended(TicketDetail)
    await flushPromises()
    const section = wrapper.findComponent(TicketAttachments)
    expect(section.text()).toContain('Belum ada lampiran.')
    section.vm.$emit('uploaded', attachment)
    await flushPromises()
    expect(section.text()).toContain('Lampiran (1)')
    expect(section.text()).toContain('proof.pdf')
    expect(wrapper.text()).toContain('Existing description')
    expect(wrapper.text()).toContain('Komentar (0)')
    expect(api).toHaveBeenCalledTimes(1)
  })

  it('renders comment HTML as escaped multiline plain text', async () => {
    const malicious = ticket(7, 0)
    const body = '<img src=x onerror="window.__commentXss=1">\n<script>alert(1)</script>'
    malicious.comments = [{ id: 1, body, author: { id: 1, name: 'Reporter', role: 'user' }, created_at: '2026-12-11T03:00:00Z' }]
    api.mockResolvedValue({ data: malicious })
    const wrapper = await mountSuspended(TicketDetail)
    await flushPromises()

    const comment = wrapper.find('.comment p')
    expect(comment.exists()).toBe(true)
    expect(comment.text()).toBe(body)
    expect(comment.classes()).toContain('pre-wrap')
    expect(wrapper.find('.comment img').exists()).toBe(false)
    expect(wrapper.find('.comment script').exists()).toBe(false)
  })
})
