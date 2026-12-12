<template>
  <AdminLayout title="Ringkasan">
    <div class="page-heading">
      <div>
        <p class="eyebrow">OVERVIEW OPERASIONAL</p>
        <h1>Selamat datang, {{ firstName }} 👋</h1>
        <p class="page-subtitle">Pantau aktivitas penjemputan dan pengelolaan sampah hari ini.</p>
      </div>
      <button class="button button-secondary" type="button" @click="loadData" :disabled="loading">↻ Perbarui data</button>
    </div>

    <div v-if="errorMessage" class="notice notice-error" role="alert">{{ errorMessage }}</div>

    <div class="stats-grid dashboard-stats">
      <article v-for="stat in stats" :key="stat.label" class="card stat-card">
        <div class="stat-top"><span>{{ stat.label }}</span><span class="stat-icon">{{ stat.icon }}</span></div>
        <div class="stat-value">{{ loading ? '–' : stat.value }}</div>
        <div class="stat-foot">{{ stat.foot }}</div>
      </article>
    </div>

    <div class="dashboard-grid">
      <section class="card">
        <div class="card-header">
          <div>
            <h2 class="card-title">Pemesanan terbaru</h2>
            <p class="card-hint">Aktivitas penjemputan yang tercatat di sistem</p>
          </div>
          <router-link class="text-link" to="/bookings">Lihat semua →</router-link>
        </div>
        <div v-if="loading" class="loading-state">Memuat aktivitas…</div>
        <div v-else-if="bookings.length === 0" class="empty-state">Belum ada pemesanan penjemputan.</div>
        <div v-else class="table-wrap">
          <table class="data-table">
            <thead><tr><th>Kode</th><th>Pelanggan</th><th>Status</th></tr></thead>
            <tbody>
              <tr v-for="booking in bookings.slice(0, 6)" :key="booking.id">
                <td class="code-text">{{ booking.booking_code || `#${booking.id}` }}</td>
                <td class="cell-strong">{{ booking.customer?.name || '—' }}</td>
                <td><span class="status-pill" :class="`status-${booking.status}`">{{ statusLabel(booking.status) }}</span></td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <section class="card">
        <div class="card-header">
          <div><h2 class="card-title">Akses cepat</h2><p class="card-hint">Kelola area operasional</p></div>
        </div>
        <div class="card-body quick-list">
          <router-link v-for="item in quickLinks" :key="item.to" class="quick-link" :to="item.to">
            <span class="quick-icon">{{ item.icon }}</span>
            <span class="quick-copy"><strong>{{ item.title }}</strong><small>{{ item.description }}</small></span>
            <span class="quick-arrow">→</span>
          </router-link>
        </div>
      </section>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import AdminLayout from '../components/AdminLayout.vue'
import api from '../api'

const user = JSON.parse(localStorage.getItem('user') || '{}')
const firstName = computed(() => user.name?.split(' ')[0] || 'Admin')
const bookings = ref([])
const batches = ref([])
const loading = ref(false)
const errorMessage = ref('')
const stats = computed(() => [
  { label: 'Total pemesanan', value: bookings.value.length, foot: 'Seluruh permintaan penjemputan', icon: '▤' },
  { label: 'Batch penjemputan', value: batches.value.length, foot: 'Rute yang sudah dikelompokkan', icon: '⌖' },
  { label: 'Menunggu penjemputan', value: bookings.value.filter((booking) => ['pending', 'batched', 'assigned'].includes(booking.status)).length, foot: 'Perlu dipantau oleh tim', icon: '◷' },
])
const quickLinks = [
  { to: '/accounts', title: 'Akun pengguna', description: 'Informasi akun yang tercatat', icon: '♙' },
  { to: '/categories', title: 'Katalog harga', description: 'Tarif dan kategori sampah', icon: '◇' },
  { to: '/batches', title: 'Batch & rute', description: 'Pantau lokasi penjemputan', icon: '⌖' },
]

const statusNames = {
  pending: 'Menunggu',
  batched: 'Dalam batch',
  assigned: 'Ditugaskan',
  on_the_way: 'Dalam perjalanan',
  completed: 'Selesai',
  cancelled: 'Dibatalkan',
  scheduled: 'Terjadwal',
  in_progress: 'Berlangsung',
}
const statusLabel = (status) => statusNames[status] || status || '—'

const loadData = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const [bookingResponse, batchResponse] = await Promise.all([
      api.get('/bookings'),
      api.get('/batches'),
    ])
    bookings.value = bookingResponse.data.data || []
    batches.value = batchResponse.data.data || []
  } catch (error) {
    errorMessage.value = error.response?.data?.message || 'Data dashboard gagal dimuat. Periksa koneksi ke server lalu coba lagi.'
  } finally {
    loading.value = false
  }
}

onMounted(loadData)
</script>
