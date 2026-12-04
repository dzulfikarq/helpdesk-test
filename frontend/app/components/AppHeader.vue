<script setup lang="ts">
const { user, isAdmin, logout } = useAuth()
</script>

<template>
  <header class="header">
    <div class="container header__inner">
      <NuxtLink
        to="/"
        class="header__brand"
      >
        Helpdesk
      </NuxtLink>
      <nav
        v-if="user"
        class="header__nav"
      >
        <NuxtLink to="/">
          Tiket
        </NuxtLink>
        <NuxtLink to="/tickets/new">
          Buat Tiket
        </NuxtLink>
        <NuxtLink
          v-if="isAdmin"
          to="/admin/users"
        >
          Kelola User
        </NuxtLink>
        <span class="muted">{{ user.name }} ({{ ROLE_LABELS[user.role] }})</span>
        <button
          type="button"
          class="btn btn--ghost"
          @click="logout"
        >
          Keluar
        </button>
      </nav>
    </div>
  </header>
</template>
