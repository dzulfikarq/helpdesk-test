<script setup lang="ts">
import type { PaginationMeta } from '~/types/api'

const props = defineProps<{ meta: PaginationMeta }>()
const emit = defineEmits<{ change: [page: number] }>()

const hasPrev = computed(() => props.meta.current_page > 1)
const hasNext = computed(() => props.meta.current_page < props.meta.last_page)
</script>

<template>
  <nav
    class="pagination"
    aria-label="Pagination"
  >
    <button
      type="button"
      class="btn btn--ghost"
      :disabled="!hasPrev"
      @click="emit('change', meta.current_page - 1)"
    >
      &laquo; Sebelumnya
    </button>
    <span class="muted">
      Halaman {{ meta.current_page }} dari {{ meta.last_page }} ({{ meta.total }} data)
    </span>
    <button
      type="button"
      class="btn btn--ghost"
      :disabled="!hasNext"
      @click="emit('change', meta.current_page + 1)"
    >
      Berikutnya &raquo;
    </button>
  </nav>
</template>
