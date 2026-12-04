import { describe, expect, it } from 'vitest'
import { mountSuspended } from '@nuxt/test-utils/runtime'
import StatusBadge from '~/components/StatusBadge.vue'
import PaginationNav from '~/components/PaginationNav.vue'

describe('StatusBadge', () => {
  it('renders the status label and variant class', async () => {
    const wrapper = await mountSuspended(StatusBadge, { props: { status: 'in_progress' } })
    expect(wrapper.text()).toBe('In Progress')
    expect(wrapper.classes()).toContain('badge--in_progress')
  })

  it('renders the priority label', async () => {
    const wrapper = await mountSuspended(StatusBadge, { props: { priority: 'high' } })
    expect(wrapper.text()).toBe('High')
  })
})

describe('PaginationNav', () => {
  const meta = { current_page: 2, last_page: 3, per_page: 15, total: 40, from: 16, to: 30 }

  it('emits the previous and next page', async () => {
    const wrapper = await mountSuspended(PaginationNav, { props: { meta } })
    const [prev, next] = wrapper.findAll('button')

    await prev!.trigger('click')
    await next!.trigger('click')

    expect(wrapper.emitted('change')).toEqual([[1], [3]])
  })

  it('disables navigation at the boundaries', async () => {
    const wrapper = await mountSuspended(PaginationNav, {
      props: { meta: { ...meta, current_page: 1, last_page: 1 } },
    })
    const [prev, next] = wrapper.findAll('button')

    expect(prev!.attributes('disabled')).toBeDefined()
    expect(next!.attributes('disabled')).toBeDefined()
  })
})
