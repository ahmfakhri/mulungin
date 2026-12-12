<template>
  <div class="login-page">
    <section class="login-art" aria-label="Informasi Mulungin">
      <div class="login-brand"><span class="brand-mark" style="display: inline-grid; margin-right: 9px; vertical-align: middle">M</span>mulungin</div>
      <div class="login-copy">
        <p class="eyebrow" style="color: #b7e67a">DASHBOARD ADMINISTRATOR</p>
        <h1>Kelola dengan baik.<br /><span>Dampak lebih luas.</span></h1>
        <p>Pantau pemesanan, katalog daur ulang, dan rute penjemputan dalam satu ruang operasional.</p>
      </div>
      <div class="login-footnote">Membangun kebiasaan daur ulang yang lebih mudah.</div>
    </section>

    <section class="login-panel">
      <div class="login-box">
        <p class="eyebrow">SELAMAT DATANG KEMBALI</p>
        <h2>Masuk ke panel</h2>
        <p>Gunakan akun administrator Mulungin untuk melanjutkan.</p>
        <div v-if="errorMessage" class="notice notice-error" role="alert">{{ errorMessage }}</div>
        <form class="login-form" @submit.prevent="handleLogin">
          <div class="form-field">
            <label for="login-email">Alamat email</label>
            <input id="login-email" v-model.trim="email" class="input" type="email" autocomplete="username" required placeholder="admin@mulungin.com" />
          </div>
          <div class="form-field">
            <label for="login-password">Kata sandi</label>
            <input id="login-password" v-model="password" class="input" type="password" autocomplete="current-password" required placeholder="Masukkan kata sandi" />
          </div>
          <button class="button button-primary" type="submit" :disabled="loading">{{ loading ? 'Memverifikasi…' : 'Masuk ke dashboard →' }}</button>
        </form>
        <p v-if="!errorMessage" class="card-hint" style="margin-top: 17px">Akses hanya untuk akun dengan peran administrator.</p>
      </div>
    </section>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '../api'

const email = ref('')
const password = ref('')
const errorMessage = ref('')
const loading = ref(false)
const router = useRouter()

const handleLogin = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const response = await api.post('/auth/login', { email: email.value, password: password.value })
    const { user, token } = response.data.data
    if (user.role !== 'admin') {
      errorMessage.value = 'Akses ditolak. Panel ini hanya untuk administrator.'
      return
    }
    localStorage.setItem('token', token)
    localStorage.setItem('user', JSON.stringify(user))
    await router.push('/')
  } catch (error) {
    errorMessage.value = error.response?.data?.message || 'Login gagal. Periksa koneksi, email, dan kata sandi.'
  } finally {
    loading.value = false
  }
}
</script>
