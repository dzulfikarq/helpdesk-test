<script setup lang="ts">
import type { TicketPriority, TicketStatus } from '~/types/api'

const props = defineProps<{
  status?: TicketStatus
  priority?: TicketPriority
}>()

const label = computed(() => {
  if (props.status) return STATUS_LABELS[props.status]
  if (props.priority) return PRIORITY_LABELS[props.priority]
  return '-'
})

const variant = computed(() => props.status ?? props.priority ?? 'unknown')
</script>

<template>
  <span :class="['badge', `badge--${variant}`]">{{ label }}</span>
</template>
