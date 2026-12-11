<script setup lang="ts">
import type { Ticket } from '~/types/api'

const route = useRoute()
const router = useRouter()
const api = useApi()

// Filters are kept in the URL so the list is shareable and survives reloads.
const filters = reactive({
  q: (route.query.q as string) ?? '',
  status: (route.query.status as string) ?? '',
  priority: (route.query.priority as string) ?? '',
})
// The search text is only applied on submit, not on every keystroke.
const appliedSearch = ref(filters.q)

const query = computed(() => {
  const params: Record<string, string> = {}
  if (appliedSearch.value) params.q = appliedSearch.value
  if (filters.status) params.status = filters.status
  if (filters.priority) params.priority = filters.priority
  return params
})

const { data, status, error } = await useAsyncData(
  'tickets',
  () => api<{ data: Ticket[] }>('/tickets', { query: query.value }),
  { watch: [query] },
)

watch(query, value => router.replace({ query: value }))

function applySearch() {
  appliedSearch.value = filters.q.trim()
}
</script>

<template>
  <section>
    <div class="page-header">
      <h1>Daftar Tiket</h1>
      <NuxtLink
        to="/tickets/new"
        class="btn"
      >
        + Buat Tiket
      </NuxtLink>
    </div>

    <form
      class="filters"
      @submit.prevent="applySearch"
    >
      <input
        v-model="filters.q"
        type="search"
        placeholder="Cari judul..."
        maxlength="100"
      >
      <select
        v-model="filters.status"
      >
        <option value="">
          Semua status
        </option>
        <option
          v-for="(label, value) in STATUS_LABELS"
          :key="value"
          :value="value"
        >
          {{ label }}
        </option>
      </select>
      <select
        v-model="filters.priority"
      >
        <option value="">
          Semua prioritas
        </option>
        <option
          v-for="(label, value) in PRIORITY_LABELS"
          :key="value"
          :value="value"
        >
          {{ label }}
        </option>
      </select>
      <button
        type="submit"
        class="btn btn--ghost"
      >
        Cari
      </button>
    </form>

    <p
      v-if="error"
      class="error"
      role="alert"
    >
      {{ apiErrorMessage(error, 'Gagal memuat tiket.') }}
    </p>
    <p v-else-if="status === 'pending' && !data">
      Memuat...
    </p>
    <template v-else-if="data">
      <table class="table">
        <thead>
          <tr>
            <th>#</th>
            <th>Judul</th>
            <th>Status</th>
            <th>Prioritas</th>
            <th>Pelapor</th>
            <th>Ditangani</th>
            <th>Komentar</th>
            <th>Lampiran</th>
            <th>Dibuat</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="data.data.length === 0">
            <td
              colspan="9"
              class="muted"
            >
              Tidak ada tiket.
            </td>
          </tr>
          <tr
            v-for="ticket in data.data"
            :key="ticket.id"
          >
            <td>{{ ticket.id }}</td>
            <td>
              <NuxtLink :to="`/tickets/${ticket.id}`">
                {{ ticket.title }}
              </NuxtLink>
            </td>
            <td><StatusBadge :status="ticket.status" /></td>
            <td><StatusBadge :priority="ticket.priority" /></td>
            <td>{{ ticket.reporter?.name ?? '-' }}</td>
            <td>{{ ticket.assignee?.name ?? '-' }}</td>
            <td>{{ ticket.comments_count ?? 0 }}</td>
            <td>{{ ticket.attachments_count ?? 0 }}</td>
            <td>{{ formatDateTime(ticket.created_at) }}</td>
          </tr>
        </tbody>
      </table>
    </template>
  </section>
</template>
