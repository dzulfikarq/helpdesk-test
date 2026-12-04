<script setup lang="ts">
const { login } = useAuth()

const form = reactive({ email: '', password: '' })
const error = ref<string | null>(null)
const submitting = ref(false)

async function submit() {
  error.value = null
  submitting.value = true
  try {
    await login(form.email, form.password)
    await navigateTo('/')
  }
  catch (e) {
    error.value = apiErrorMessage(e, 'Login gagal.')
  }
  finally {
    submitting.value = false
  }
}
</script>

<template>
  <section class="card card--narrow">
    <h1>Masuk</h1>
    <form
      class="form"
      @submit.prevent="submit"
    >
      <label>
        Email
        <input
          v-model="form.email"
          type="email"
          autocomplete="username"
          required
        >
      </label>
      <label>
        Password
        <input
          v-model="form.password"
          type="password"
          autocomplete="current-password"
          required
        >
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
        {{ submitting ? 'Memproses...' : 'Masuk' }}
      </button>
    </form>
  </section>
</template>
