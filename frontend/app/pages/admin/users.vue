<script setup lang="ts">
import type { Paginated, Role, User } from '~/types/api'

definePageMeta({ requiresAdmin: true })

const api = useApi()
const { user: currentUser } = useAuth()

const page = ref(1)
const q = ref('')

const { data, error, refresh } = await useAsyncData(
  'admin-users',
  () => api<Paginated<User>>('/admin/users', { query: { page: page.value, q: q.value || undefined } }),
  { watch: [page] },
)

const rowError = ref<string | null>(null)

async function changeRole(target: User, role: Role) {
  rowError.value = null
  try {
    await api(`/admin/users/${target.id}/role`, { method: 'PATCH', body: { role } })
    await refresh()
  }
  catch (e) {
    rowError.value = apiErrorMessage(e, 'Gagal mengubah role.')
    await refresh()
  }
}

function search() {
  page.value = 1
  refresh()
}
</script>

<template>
  <section>
    <h1>Kelola User</h1>

    <form
      class="filters"
      @submit.prevent="search"
    >
      <input
        v-model="q"
        type="search"
        placeholder="Cari nama / email..."
        maxlength="100"
      >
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
      {{ apiErrorMessage(error, 'Gagal memuat user.') }}
    </p>
    <p
      v-if="rowError"
      class="error"
      role="alert"
    >
      {{ rowError }}
    </p>

    <template v-if="data">
      <table class="table">
        <thead>
          <tr>
            <th>Nama</th>
            <th>Email</th>
            <th>Role</th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="u in data.data"
            :key="u.id"
          >
            <td>{{ u.name }}</td>
            <td>{{ u.email }}</td>
            <td>
              <select
                :value="u.role"
                :disabled="u.id === currentUser?.id"
                @change="changeRole(u, ($event.target as HTMLSelectElement).value as Role)"
              >
                <option
                  v-for="(label, value) in ROLE_LABELS"
                  :key="value"
                  :value="value"
                >
                  {{ label }}
                </option>
              </select>
            </td>
          </tr>
        </tbody>
      </table>
      <PaginationNav
        :meta="data.meta"
        @change="p => (page = p)"
      />
    </template>
  </section>
</template>
