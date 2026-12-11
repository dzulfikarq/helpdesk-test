<script setup lang="ts">
import type { Attachment, Resource } from '~/types/api'

const props = defineProps<{ ticketId: number, attachments: Attachment[] }>()
const emit = defineEmits<{ uploaded: [attachment: Attachment] }>()
const api = useApi()
const fileInput = ref<HTMLInputElement | null>(null)
const selectedFile = ref<File | null>(null)
const uploading = ref(false)
const downloadingId = ref<number | null>(null)
const uploadError = ref<string | null>(null)
const downloadError = ref<string | null>(null)

function selectFile(event: Event) {
  selectedFile.value = (event.target as HTMLInputElement).files?.[0] ?? null
  uploadError.value = null
}

async function upload() {
  if (!selectedFile.value || uploading.value) return
  uploadError.value = null
  uploading.value = true
  const body = new FormData()
  body.append('file', selectedFile.value)
  try {
    const response = await api<Resource<Attachment>>(`/tickets/${props.ticketId}/attachments`, {
      method: 'POST',
      body,
    })
    emit('uploaded', response.data)
    selectedFile.value = null
    if (fileInput.value) fileInput.value.value = ''
  }
  catch (error) {
    uploadError.value = apiErrorMessage(error, 'Gagal mengunggah lampiran. Silakan coba lagi.')
  }
  finally {
    uploading.value = false
  }
}

async function download(attachment: Attachment) {
  downloadError.value = null
  downloadingId.value = attachment.id
  try {
    const blob = await api<Blob>(`/attachments/${attachment.id}/download`, { responseType: 'blob' })
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.download = attachment.original_name
    document.body.appendChild(link)
    link.click()
    link.remove()
    setTimeout(() => URL.revokeObjectURL(url), 0)
  }
  catch (error) {
    downloadError.value = apiErrorMessage(error, 'Gagal mengunduh lampiran. File mungkin tidak tersedia atau akses ditolak.')
  }
  finally {
    downloadingId.value = null
  }
}
</script>

<template>
  <section class="card">
    <h2>Lampiran ({{ attachments.length }})</h2>
    <p
      v-if="attachments.length === 0"
      class="muted"
    >
      Belum ada lampiran.
    </p>
    <ul class="attachments">
      <li
        v-for="attachment in attachments"
        :key="attachment.id"
        class="attachment"
      >
        <div class="attachment__info">
          <strong>{{ attachment.original_name }}</strong>
          <span class="muted">
            {{ formatFileSize(attachment.size) }} · {{ attachment.uploader?.name ?? 'Unknown' }} · {{ formatDateTime(attachment.created_at) }}
          </span>
        </div>
        <button
          type="button"
          class="btn btn--ghost"
          :disabled="downloadingId !== null"
          :aria-label="`Unduh ${attachment.original_name}`"
          @click="download(attachment)"
        >
          {{ downloadingId === attachment.id ? 'Mengunduh...' : 'Unduh' }}
        </button>
      </li>
    </ul>
    <p
      v-if="downloadError"
      class="error"
      role="alert"
    >
      {{ downloadError }}
    </p>
    <form
      class="form"
      :aria-busy="uploading"
      @submit.prevent="upload"
    >
      <label>
        Tambah lampiran
        <input
          ref="fileInput"
          type="file"
          name="file"
          accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
          aria-describedby="attachment-help"
          :disabled="uploading"
          required
          @change="selectFile"
        >
      </label>
      <p
        id="attachment-help"
        class="muted"
      >
        JPG, JPEG, PNG, PDF. Maksimal 5 MiB (5.242.880 byte) per file.
      </p>
      <p
        v-if="uploadError"
        class="error"
        role="alert"
      >
        {{ uploadError }}
      </p>
      <button
        type="submit"
        class="btn"
        :disabled="uploading || !selectedFile"
      >
        {{ uploading ? 'Mengunggah...' : 'Unggah lampiran' }}
      </button>
    </form>
  </section>
</template>

<style scoped>
.attachments { list-style: none; margin: 0 0 1rem; padding: 0; }
.attachment { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: .75rem 0; border-bottom: 1px solid var(--border); }
.attachment__info { display: flex; flex-direction: column; gap: .25rem; min-width: 0; overflow-wrap: anywhere; }
input[type="file"] { max-width: 100%; }
</style>
