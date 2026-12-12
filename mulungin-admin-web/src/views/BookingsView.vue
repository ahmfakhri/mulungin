<template>
  <AdminLayout title="Pemesanan penjemputan">
    <div class="page-heading">
      <div>
        <p class="eyebrow">AKTIVITAS PENJEMPUTAN</p>
        <h1>Pemesanan</h1>
        <p class="page-subtitle">Pantau permintaan, pelanggan, kategori sampah, alamat, dan progres penjemputan.</p>
      </div>
      <button class="button button-secondary" type="button" @click="loadBookings" :disabled="loading">↻ Perbarui data</button>
    </div>
    <div v-if="errorMessage" class="notice notice-error" role="alert">{{ errorMessage }}</div>

    <section class="card">
      <div class="toolbar">
        <input v-model="search" class="input" type="search" placeholder="Cari kode, pelanggan, atau alamat…" aria-label="Cari pemesanan" />
        <select v-model="statusFilter" class="select" aria-label="Filter status">
          <option value="">Semua status</option>
          <option v-for="status in availableStatuses" :key="status" :value="status">{{ statusLabel(status) }}</option>
        </select>
        <span class="card-hint">{{ filteredBookings.length }} pemesanan</span>
      </div>
      <div v-if="loading" class="loading-state">Memuat daftar pemesanan…</div>
      <div v-else-if="filteredBookings.length === 0" class="empty-state"><span class="empty-icon">▤</span>Tidak ada pemesanan yang sesuai.</div>
      <div v-else class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Kode booking</th><th>Pelanggan</th><th>Kategori</th><th>Alamat penjemputan</th><th>Berat estimasi</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <tr v-for="booking in filteredBookings" :key="booking.id">
              <td class="code-text">{{ booking.booking_code || `#${booking.id}` }}</td>
              <td>
                <div class="cell-strong">{{ booking.customer?.name || '—' }}</div>
                <div class="card-hint">{{ booking.customer?.phone || booking.customer?.email || '' }}</div>
              </td>
              <td>{{ booking.category?.name || '—' }}</td>
              <td style="max-width: 220px">{{ booking.address || '—' }}</td>
              <td>{{ booking.estimated_weight ?? '—' }} {{ booking.category?.unit || 'kg' }}</td>
              <td><span class="status-pill" :class="`status-${booking.status}`">{{ statusLabel(booking.status) }}</span></td>
              <td><button class="text-link" type="button" @click="showDetails(booking)">Detail →</button></td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <div v-if="selectedBooking" class="modal-backdrop" @click.self="closeDetails" @keydown.esc="closeDetails">
      <section class="modal-card" role="dialog" aria-modal="true" aria-labelledby="booking-detail-title">
        <div class="modal-head">
          <div><p class="eyebrow">DETAIL PEMESANAN</p><h2 id="booking-detail-title">{{ selectedBooking.booking_code || `Booking #${selectedBooking.id}` }}</h2></div>
          <button class="close-button" type="button" aria-label="Tutup" @click="closeDetails">×</button>
        </div>
        <div v-if="detailLoading" class="loading-state">Memuat detail pemesanan…</div>
        <div v-else class="modal-body">
          <div v-if="detailError" class="notice notice-error" role="alert">{{ detailError }}</div>
          <div class="detail-grid">
            <div class="detail-item"><small>Pelanggan</small><strong>{{ selectedBooking.customer?.name || '—' }}</strong></div>
            <div class="detail-item"><small>Status</small><strong><span class="status-pill" :class="`status-${selectedBooking.status}`">{{ statusLabel(selectedBooking.status) }}</span></strong></div>
            <div class="detail-item"><small>Email</small><strong>{{ selectedBooking.customer?.email || '—' }}</strong></div>
            <div class="detail-item"><small>Nomor telepon</small><strong>{{ selectedBooking.customer?.phone || '—' }}</strong></div>
            <div class="detail-item"><small>Kategori</small><strong>{{ selectedBooking.category?.name || '—' }}</strong></div>
            <div class="detail-item"><small>Berat estimasi / aktual</small><strong>{{ selectedBooking.estimated_weight ?? '—' }} / {{ selectedBooking.final_weight ?? '—' }} {{ selectedBooking.category?.unit || 'kg' }}</strong></div>
            <div class="detail-item"><small>Harga akhir</small><strong>{{ selectedBooking.total_price == null ? '—' : formatCurrency(selectedBooking.total_price) }}</strong></div>
            <div class="detail-item"><small>Dibuat</small><strong>{{ formatDate(selectedBooking.created_at) }}</strong></div>
            <div class="detail-item" style="grid-column: 1 / -1"><small>Alamat</small><strong>{{ selectedBooking.address || '—' }}</strong></div>
            <div class="detail-item" style="grid-column: 1 / -1"><small>Catatan</small><strong>{{ selectedBooking.notes || 'Tidak ada catatan.' }}</strong></div>
          </div>
          <a v-if="hasCoordinates(selectedBooking)" class="button button-quiet" :href="osmLink(selectedBooking)" target="_blank" rel="noopener noreferrer">
            Buka lokasi di OpenStreetMap ↗
          </a>
        </div>
      </section>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import AdminLayout from '../components/AdminLayout.vue'
import api from '../api'

const bookings = ref([])
const loading = ref(false)
const detailLoading = ref(false)
const errorMessage = ref('')
const detailError = ref('')
const search = ref('')
const statusFilter = ref('')
const selectedBooking = ref(null)
const availableStatuses = computed(() => [...new Set(bookings.value.map((booking) => booking.status).filter(Boolean))])
const filteredBookings = computed(() => {
  const query = search.value.trim().toLowerCase()
  return bookings.value.filter((booking) => {
    const matchesStatus = !statusFilter.value || booking.status === statusFilter.value
    const searchable = [booking.booking_code, booking.customer?.name, booking.customer?.email, booking.address].join(' ').toLowerCase()
    return matchesStatus && (!query || searchable.includes(query))
  })
})
const statusNames = { pending: 'Menunggu', batched: 'Dalam batch', assigned: 'Ditugaskan', on_the_way: 'Dalam perjalanan', completed: 'Selesai', cancelled: 'Dibatalkan' }
const statusLabel = (status) => statusNames[status] || status || '—'
const formatCurrency = (value) => `Rp ${Number(value || 0).toLocaleString('id-ID')}`
const formatDate = (value) => value ? new Date(value).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' }) : '—'
const hasCoordinates = (booking) => booking.latitude !== null && booking.latitude !== undefined && booking.latitude !== '' && booking.longitude !== null && booking.longitude !== undefined && booking.longitude !== '' && Number.isFinite(Number(booking.latitude)) && Number.isFinite(Number(booking.longitude))
const osmLink = (booking) => `https://www.openstreetmap.org/?mlat=${booking.latitude}&mlon=${booking.longitude}#map=17/${booking.latitude}/${booking.longitude}`

const loadBookings = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const response = await api.get('/bookings')
    bookings.value = response.data.data || []
  } catch (error) {
    errorMessage.value = error.response?.data?.message || 'Pemesanan gagal dimuat. Periksa koneksi ke server lalu coba lagi.'
  } finally {
    loading.value = false
  }
}

const showDetails = async (booking) => {
  selectedBooking.value = booking
  detailLoading.value = true
  detailError.value = ''
  try {
    const response = await api.get(`/bookings/${booking.id}`)
    selectedBooking.value = response.data.data
  } catch (error) {
    detailError.value = error.response?.data?.message || 'Detail gagal dimuat. Informasi yang sudah tersedia tetap ditampilkan.'
  } finally {
    detailLoading.value = false
  }
}
const closeDetails = () => { selectedBooking.value = null }

onMounted(loadBookings)
</script>
