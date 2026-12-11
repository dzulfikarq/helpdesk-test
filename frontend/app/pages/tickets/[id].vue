<script setup lang="ts">
import type { Attachment, Comment, Resource, Ticket, TicketStatus, UserSummary } from '~/types/api'

const route = useRoute()
const api = useApi()
const { isStaff } = useAuth()

const ticketId = computed(() => Number(route.params.id))

const { data, error, refresh } = await useAsyncData(
  () => `ticket-${ticketId.value}`,
  () => api<Resource<Ticket>>(`/tickets/${ticketId.value}`),
)

const ticket = computed(() => data.value?.data ?? null)

function addAttachment(attachment: Attachment) {
  if (!ticket.value) return
  const attachments = [...(ticket.value.attachments ?? []), attachment]
  data.value = { data: { ...ticket.value, attachments, attachments_count: attachments.length } }
}

// --- Comments -------------------------------------------------------------
const commentBody = ref('')
const commentError = ref<string | null>(null)
const postingComment = ref(false)

async function postComment() {
  commentError.value = null
  postingComment.value = true
  try {
    const response = await api<{ success: boolean, comment: Comment }>(`/tickets/${ticketId.value}/comments`, {
      method: 'POST',
      body: { body: commentBody.value },
    })
    ticket.value?.comments?.push(response.comment)
    commentBody.value = ''
  }
  catch (e) {
    commentError.value = apiErrorMessage(e, 'Gagal mengirim komentar.')
  }
  finally {
    postingComment.value = false
  }
}

// --- Staff: status & assignment -------------------------------------------
const { data: staff } = await useAsyncData(
  'staff',
  () => api<{ data: UserSummary[] }>('/staff'),
  { immediate: isStaff.value },
)

const manageForm = reactive<{ status: TicketStatus | '', assigned_to: number | null }>({
  status: '',
  assigned_to: null,
})
const manageError = ref<string | null>(null)
const managing = ref(false)

watch(ticket, (value) => {
  if (!value) return
  manageForm.status = value.status
  manageForm.assigned_to = value.assignee?.id ?? null
}, { immediate: true })

async function saveManage() {
  manageError.value = null
  managing.value = true
  try {
    await api(`/tickets/${ticketId.value}/manage`, { method: 'PATCH', body: manageForm })
    await refresh()
  }
  catch (e) {
    manageError.value = apiErrorMessage(e, 'Gagal memperbarui tiket.')
  }
  finally {
    managing.value = false
  }
}
</script>

<template>
  <section>
    <p
      v-if="error"
      class="error"
      role="alert"
    >
      {{ apiErrorMessage(error, 'Tiket tidak dapat dimuat.') }}
    </p>

    <template v-else-if="ticket">
      <div class="page-header">
        <h1>#{{ ticket.id }} {{ ticket.title }}</h1>
        <NuxtLink
          to="/"
          class="btn btn--ghost"
        >
          &laquo; Kembali
        </NuxtLink>
      </div>

      <div class="grid">
        <article class="card">
          <dl class="meta">
            <dt>Status</dt>
            <dd><StatusBadge :status="ticket.status" /></dd>
            <dt>Prioritas</dt>
            <dd><StatusBadge :priority="ticket.priority" /></dd>
            <dt>Pelapor</dt>
            <dd>{{ ticket.reporter?.name ?? '-' }}</dd>
            <dt>Ditangani</dt>
            <dd>{{ ticket.assignee?.name ?? '-' }}</dd>
            <dt>Dibuat</dt>
            <dd>{{ formatDateTime(ticket.created_at) }}</dd>
          </dl>
          <h2>Deskripsi</h2>
          <p class="pre-wrap">
            {{ ticket.description }}
          </p>
        </article>

        <aside
          v-if="isStaff"
          class="card"
        >
          <h2>Tindak Lanjut</h2>
          <form
            class="form"
            @submit.prevent="saveManage"
          >
            <label>
              Status
              <select v-model="manageForm.status">
                <option
                  v-for="(label, value) in STATUS_LABELS"
                  :key="value"
                  :value="value"
                >
                  {{ label }}
                </option>
              </select>
            </label>
            <label>
              Ditangani oleh
              <select v-model="manageForm.assigned_to">
                <option :value="null">
                  - Belum ditugaskan -
                </option>
                <option
                  v-for="member in staff?.data ?? []"
                  :key="member.id"
                  :value="member.id"
                >
                  {{ member.name }}
                </option>
              </select>
            </label>
            <p
              v-if="manageError"
              class="error"
              role="alert"
            >
              {{ manageError }}
            </p>
            <button
              type="submit"
              class="btn"
              :disabled="managing"
            >
              Simpan
            </button>
          </form>
        </aside>
      </div>

      <TicketAttachments
        :ticket-id="ticket.id"
        :attachments="ticket.attachments ?? []"
        @uploaded="addAttachment"
      />

      <section class="card">
        <h2>Komentar ({{ ticket.comments?.length ?? 0 }})</h2>
        <ul class="comments">
          <li
            v-for="comment in ticket.comments ?? []"
            :key="comment.id"
            class="comment"
          >
            <div class="comment__meta">
              <strong>{{ comment.author?.name ?? 'Unknown' }}</strong>
              <span class="muted">{{ formatDateTime(comment.created_at) }}</span>
            </div>
            <p
              class="pre-wrap"
            >
              {{ comment.body }}
            </p>
          </li>
        </ul>
        <form
          class="form"
          @submit.prevent="postComment"
        >
          <label>
            Tambah komentar
            <textarea
              v-model="commentBody"
              rows="3"
              maxlength="2000"
              required
            />
          </label>
          <p
            v-if="commentError"
            class="error"
            role="alert"
          >
            {{ commentError }}
          </p>
          <button
            type="submit"
            class="btn"
            :disabled="postingComment"
          >
            Kirim
          </button>
        </form>
      </section>
    </template>

    <p v-else>
      Memuat...
    </p>
  </section>
</template>
