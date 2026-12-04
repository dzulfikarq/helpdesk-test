<script setup lang="ts">
import type { Ticket, TicketPriority } from '~/types/api'

const api = useApi()

const form = reactive<{ title: string, description: string, priority: TicketPriority }>({
  title: '',
  description: '',
  priority: 'medium',
})
const error = ref<string | null>(null)
const submitting = ref(false)

async function submit() {
  error.value = null
  submitting.value = true
  try {
    const response = await api<Ticket>('/tickets', { method: 'POST', body: form })
    await navigateTo(`/tickets/${response.id}`)
  }
  catch (e) {
    error.value = apiErrorMessage(e, 'Gagal membuat tiket.')
  }
  finally {
    submitting.value = false
  }
}
</script>

<template>
  <section class="card">
    <h1>Buat Tiket</h1>
    <form
      class="form"
      @submit.prevent="submit"
    >
      <label>
        Judul
        <input
          v-model="form.title"
          type="text"
          minlength="5"
          maxlength="150"
          required
        >
      </label>
      <label>
        Deskripsi
        <textarea
          v-model="form.description"
          rows="6"
          minlength="10"
          maxlength="5000"
          required
        />
      </label>
      <label>
        Prioritas
        <select v-model="form.priority">
          <option
            v-for="(label, value) in PRIORITY_LABELS"
            :key="value"
            :value="value"
          >
            {{ label }}
          </option>
        </select>
      </label>
      <p
        v-if="error"
        class="error"
        role="alert"
      >
        {{ error }}
      </p>
      <button
        type="submit"
        class="btn"
        :disabled="submitting"
      >
        {{ submitting ? 'Menyimpan...' : 'Simpan' }}
      </button>
    </form>
  </section>
</template>
