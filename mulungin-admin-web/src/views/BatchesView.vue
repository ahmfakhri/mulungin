<template>
  <AdminLayout title="Batch & rute penjemputan">
    <div class="page-heading">
      <div>
        <p class="eyebrow">PERENCANAAN LAPANGAN</p>
        <h1>Batch & rute penjemputan</h1>
        <p class="page-subtitle">Lihat pengelompokan pemesanan dan titik penjemputan pada peta OpenStreetMap.</p>
      </div>
      <button class="button button-secondary" type="button" @click="loadBatches" :disabled="loading">↻ Perbarui data</button>
    </div>
    <div v-if="errorMessage" class="notice notice-error" role="alert">{{ errorMessage }}</div>

    <button class="text-link batch-list-toggle" type="button" @click="toggleBatchList">
      {{ showBatchList ? 'Tutup daftar batch ↑' : 'Lihat daftar batch ↓' }}
    </button>

    <div class="dashboard-grid" style="grid-template-columns: minmax(0, 1.65fr) minmax(270px, .75fr)">
      <section class="card">
        <div class="card-header">
          <div><h2 class="card-title">Peta rute penjemputan</h2><p class="card-hint">Peta dasar OpenStreetMap · masukkan kode batch untuk melihat titiknya</p></div>
          <form class="batch-search" @submit.prevent="findBatch">
            <label class="sr-only" for="batch-code">Kode batch</label>
            <input id="batch-code" v-model.trim="batchCodeInput" class="input" type="text" placeholder="BATCH-…" required />
            <button class="button button-primary" type="submit" :disabled="loading">Tampilkan rute</button>
          </form>
        </div>
        <div class="card-body">
          <div v-if="batchCodeError" class="notice notice-error" role="alert">{{ batchCodeError }}</div>
          <div v-if="!selectedBatch" class="map-placeholder">
            <div><span class="empty-icon">⌖</span><strong style="display: block; margin-bottom: 5px">Masukkan kode batch</strong>Contoh format kode dapat dilihat pada daftar batch.</div>
          </div>
          <div v-else-if="!selectedLocations.length" class="map-placeholder">
            <div><span class="empty-icon">⌖</span><strong style="display: block; margin-bottom: 5px">Koordinat belum tersedia</strong>Batch ini belum memiliki data lokasi pemesanan.</div>
          </div>
          <div v-else ref="mapElement" class="map-frame" role="region" aria-label="Peta OpenStreetMap titik jemput batch"></div>
          <div class="map-legend" style="margin-top: 13px">
            <span><i class="legend-dot"></i>Lokasi penjemputan</span>
            <span><i class="legend-line"></i>Penghubung titik dalam batch</span>
            <span class="card-hint">Garis mengikuti urutan data booking, bukan optimasi navigasi.</span>
          </div>
        </div>
      </section>

      <section class="card">
        <div class="card-header">
          <div><h2 class="card-title">Ringkasan batch</h2><p class="card-hint">Informasi penugasan dan tanggal</p></div>
        </div>
        <div v-if="loading" class="loading-state">Memuat batch…</div>
        <div v-else-if="selectedBatch" class="card-body" style="display: grid; gap: 12px">
          <div class="detail-item"><small>Kode batch</small><strong>{{ selectedBatch.batch_code || `#${selectedBatch.id}` }}</strong></div>
          <div class="detail-item"><small>Tanggal terjadwal</small><strong>{{ formatDate(selectedBatch.scheduled_date) }}</strong></div>
          <div class="detail-item"><small>Pengepul</small><strong>{{ selectedBatch.collector?.name || 'Belum ditetapkan' }}</strong></div>
          <div class="detail-item"><small>Status</small><strong><span class="status-pill" :class="`status-${selectedBatch.status}`">{{ statusLabel(selectedBatch.status) }}</span></strong></div>
          <div class="detail-item"><small>Jumlah pemesanan</small><strong>{{ batchBookings.length }} pemesanan</strong></div>
          <div class="detail-item"><small>Perkiraan berat total</small><strong>{{ totalEstimatedWeight.toLocaleString('id-ID') }} kg</strong></div>
        </div>
        <div v-else-if="!loading" class="empty-state">Pilih batch untuk melihat ringkasan.</div>
      </section>
    </div>

    <section v-if="showBatchList" id="batch-list" ref="batchListSection" class="card" style="margin-top: 15px">
      <div class="card-header">
        <div><h2 class="card-title">Daftar batch penjemputan</h2><p class="card-hint">Masukkan kode batch untuk melihat rutenya.</p></div>
      </div>
      <div class="toolbar">
        <div class="date-filter">
          <label for="batch-list-date">Filter tanggal</label>
          <input id="batch-list-date" v-model="dateFilter" class="input" type="date" aria-label="Filter daftar batch berdasarkan tanggal" />
        </div>
        <button v-if="dateFilter" class="text-link" type="button" @click="dateFilter = ''">Hapus filter</button>
        <span class="card-hint">{{ filteredBatches.length }} batch ditampilkan</span>
      </div>
      <div v-if="loading" class="loading-state">Memuat daftar batch…</div>
      <div v-else-if="filteredBatches.length === 0" class="empty-state"><span class="empty-icon">⌖</span>{{ batches.length ? 'Tidak ada batch pada tanggal tersebut.' : 'Belum ada batch penjemputan.' }}</div>
      <div v-else class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Kode batch</th><th>Tanggal</th><th>Pengepul</th><th>Pemesanan</th><th>Status</th></tr></thead>
          <tbody>
            <tr v-for="batch in filteredBatches" :key="batch.id">
              <td class="code-text">{{ batch.batch_code || `#${batch.id}` }}</td>
              <td>{{ formatDate(batch.scheduled_date) }}</td>
              <td>{{ batch.collector?.name || '—' }}</td>
              <td>{{ batch.bookings?.length || 0 }}</td>
              <td><span class="status-pill" :class="`status-${batch.status}`">{{ statusLabel(batch.status) }}</span></td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <section v-if="selectedBatch" class="card" style="margin-top: 15px">
      <div class="card-header">
        <div><h2 class="card-title">Titik penjemputan · {{ selectedBatch.batch_code || `#${selectedBatch.id}` }}</h2><p class="card-hint">Urutan lokasi mengikuti daftar pemesanan yang dikirim API.</p></div>
      </div>
      <div v-if="!batchBookings.length" class="empty-state">Belum ada pemesanan pada batch ini.</div>
      <div v-else class="table-wrap">
        <table class="data-table">
          <thead><tr><th>#</th><th>Kode pemesanan</th><th>Pelanggan</th><th>Alamat</th><th>Status</th><th>Lokasi</th></tr></thead>
          <tbody>
            <tr v-for="(booking, index) in batchBookings" :key="booking.id">
              <td>{{ index + 1 }}</td>
              <td class="code-text">{{ booking.booking_code || `#${booking.id}` }}</td>
              <td>{{ booking.customer?.name || '—' }}</td>
              <td>{{ booking.address || '—' }}</td>
              <td><span class="status-pill" :class="`status-${booking.status}`">{{ statusLabel(booking.status) }}</span></td>
              <td>
                <a v-if="hasCoordinates(booking)" class="text-link" :href="osmLink(booking)" target="_blank" rel="noopener noreferrer">OpenStreetMap ↗</a>
                <span v-else class="cell-muted">Tidak ada koordinat</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </AdminLayout>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import L from 'leaflet'
import AdminLayout from '../components/AdminLayout.vue'
import api from '../api'

const batches = ref([])
const loading = ref(false)
const errorMessage = ref('')
const batchCodeError = ref('')
const batchCodeInput = ref('')
const dateFilter = ref('')
const showBatchList = ref(false)
const batchListSection = ref(null)
const selectedBatchId = ref('')
const mapElement = ref(null)
let map
let routeLayer

const selectedBatch = computed(() => batches.value.find((batch) => String(batch.id) === String(selectedBatchId.value)) || null)
const batchBookings = computed(() => selectedBatch.value?.bookings || [])
const selectedLocations = computed(() => batchBookings.value.filter(hasCoordinates).map((booking) => [Number(booking.latitude), Number(booking.longitude)]))
const totalEstimatedWeight = computed(() => batchBookings.value.reduce((sum, booking) => sum + Number(booking.estimated_weight || 0), 0))
const filteredBatches = computed(() => dateFilter.value
  ? batches.value.filter((batch) => batch.scheduled_date === dateFilter.value)
  : batches.value)
const statusNames = { pending: 'Menunggu', batched: 'Dalam batch', assigned: 'Ditugaskan', on_the_way: 'Dalam perjalanan', completed: 'Selesai', cancelled: 'Dibatalkan', scheduled: 'Terjadwal', in_progress: 'Berlangsung' }
const statusLabel = (status) => statusNames[status] || status || '—'
const formatDate = (value) => value ? new Date(`${value}T00:00:00`).toLocaleDateString('id-ID', { dateStyle: 'medium' }) : '—'
const hasCoordinates = (booking) => booking.latitude !== null && booking.latitude !== undefined && booking.latitude !== '' && booking.longitude !== null && booking.longitude !== undefined && booking.longitude !== '' && Number.isFinite(Number(booking.latitude)) && Number.isFinite(Number(booking.longitude))
const osmLink = (booking) => `https://www.openstreetmap.org/?mlat=${booking.latitude}&mlon=${booking.longitude}#map=17/${booking.latitude}/${booking.longitude}`

const clearRoute = () => {
  if (routeLayer && map) map.removeLayer(routeLayer)
  routeLayer = null
}

const updateMap = () => {
  if (!mapElement.value || !selectedLocations.value.length) {
    clearRoute()
    map?.remove()
    map = null
    return
  }
  renderMap()
}

const renderMap = () => {
  if (!mapElement.value || !selectedLocations.value.length) return
  if (!map) {
    map = L.map(mapElement.value, { scrollWheelZoom: false }).setView([0.7893, 113.9213], 5)
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a> contributors',
    }).addTo(map)
  }
  clearRoute()
  routeLayer = L.featureGroup()
  const locations = selectedLocations.value
  if (locations.length > 1) L.polyline(locations, { color: '#548963', weight: 3, opacity: 0.8, dashArray: '7 7' }).addTo(routeLayer)

  batchBookings.value.filter(hasCoordinates).forEach((booking, index) => {
    const popup = document.createElement('div')
    const code = document.createElement('strong')
    code.textContent = booking.booking_code || `Booking #${booking.id}`
    const customer = document.createElement('div')
    customer.textContent = booking.customer?.name || 'Pelanggan'
    const address = document.createElement('div')
    address.textContent = booking.address || 'Alamat tidak tersedia'
    popup.append(code, customer, address)
    L.circleMarker([Number(booking.latitude), Number(booking.longitude)], {
      radius: 8,
      color: '#ffffff',
      weight: 2,
      fillColor: index === 0 ? '#c8793f' : '#397c59',
      fillOpacity: 1,
    }).bindPopup(popup).addTo(routeLayer)
  })
  routeLayer.addTo(map)
  map.fitBounds(L.latLngBounds(locations), { padding: [28, 28], maxZoom: 15 })
  window.setTimeout(() => map?.invalidateSize(), 50)
}

const findBatch = async () => {
  const searchCode = batchCodeInput.value.trim().toLocaleLowerCase()
  const batch = batches.value.find((item) => item.batch_code?.toLocaleLowerCase() === searchCode)
  if (!batch) {
    selectedBatchId.value = ''
    batchCodeError.value = 'Kode batch tidak ditemukan. Periksa kembali kode pada daftar batch.'
    await nextTick()
    updateMap()
    return
  }
  batchCodeError.value = ''
  selectedBatchId.value = String(batch.id)
  await nextTick()
  updateMap()
}

const loadBatches = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const response = await api.get('/batches')
    batches.value = response.data.data || []
    if (selectedBatchId.value && !batches.value.some((batch) => String(batch.id) === String(selectedBatchId.value))) {
      selectedBatchId.value = ''
      batchCodeError.value = 'Batch yang sebelumnya dipilih tidak lagi tersedia.'
    }
    await nextTick()
    updateMap()
  } catch (error) {
    errorMessage.value = error.response?.data?.message || 'Daftar batch gagal dimuat. Periksa koneksi ke server lalu coba lagi.'
  } finally {
    loading.value = false
  }
}

const toggleBatchList = async () => {
  showBatchList.value = !showBatchList.value
  if (showBatchList.value) {
    await nextTick()
    batchListSection.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }
}

watch(selectedBatchId, async () => {
  await nextTick()
  updateMap()
})
watch(selectedLocations, async () => {
  await nextTick()
  updateMap()
})

onMounted(loadBatches)
onBeforeUnmount(() => {
  clearRoute()
  map?.remove()
  map = null
})
</script>
