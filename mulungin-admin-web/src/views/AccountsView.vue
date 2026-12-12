<template>
  <AdminLayout title="Akun pengguna">
    <div class="page-heading">
      <div>
        <p class="eyebrow">DATA PENGGUNA</p>
        <h1>Akun pengguna</h1>
        <p class="page-subtitle">Lihat informasi dan kendalikan akses akun pelanggan serta pengepul.</p>
      </div>
      <button class="button button-secondary" type="button" @click="loadAccounts" :disabled="loading">↻ Perbarui data</button>
    </div>

    <div v-if="errorMessage" class="notice notice-error" role="alert">{{ errorMessage }}</div>
    <div v-if="successMessage" class="notice notice-success" role="status">{{ successMessage }}</div>

    <section class="card">
      <div class="toolbar">
        <input v-model="search" class="input" type="search" placeholder="Cari nama, email, atau nomor telepon…" aria-label="Cari akun" />
        <span class="card-hint">{{ filteredAccounts.length }} akun ditampilkan</span>
      </div>
      <div v-if="loading" class="loading-state">Memuat informasi akun…</div>
      <div v-else-if="filteredAccounts.length === 0" class="empty-state">
        <span class="empty-icon">♙</span>
        {{ accounts.length ? 'Tidak ada akun yang cocok dengan pencarian.' : 'Belum ada akun pelanggan atau pengepul.' }}
      </div>
      <div v-else class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Nama pengguna</th><th>Email</th><th>Nomor telepon</th><th>Peran</th><th>Status akun</th><th></th></tr></thead>
          <tbody>
            <tr v-for="account in filteredAccounts" :key="account.id">
              <td class="cell-strong">{{ account.name || '—' }}</td>
              <td>{{ account.email || '—' }}</td>
              <td>{{ account.phone || '—' }}</td>
              <td>{{ roleLabel(account.role) }}</td>
              <td><span class="status-pill" :class="account.is_active ? 'status-completed' : 'status-cancelled'">{{ account.is_active ? 'Aktif' : 'Ditangguhkan' }}</span></td>
              <td><button class="text-link" type="button" @click="openDetails(account)">Detail & kontrol</button></td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <div v-if="selectedAccount" class="modal-backdrop" @click.self="closeDetails" @keydown.esc="closeDetails">
      <section class="modal-card" role="dialog" aria-modal="true" aria-labelledby="account-detail-title">
        <div class="modal-head">
          <div><p class="eyebrow">INFORMASI PENGGUNA</p><h2 id="account-detail-title">{{ selectedAccount.name || 'Akun pengguna' }}</h2></div>
          <button class="close-button" type="button" aria-label="Tutup" @click="closeDetails">×</button>
        </div>
        <div class="modal-body">
          <div class="detail-grid">
            <div class="detail-item"><small>Email</small><strong>{{ selectedAccount.email || '—' }}</strong></div>
            <div class="detail-item"><small>Nomor telepon</small><strong>{{ selectedAccount.phone || '—' }}</strong></div>
            <div class="detail-item"><small>Peran</small><strong>{{ roleLabel(selectedAccount.role) }}</strong></div>
            <div class="detail-item"><small>Status akun</small><strong>{{ selectedAccount.is_active ? 'Aktif' : 'Ditangguhkan' }}</strong></div>
            <div class="detail-item"><small>Jumlah pemesanan</small><strong>{{ selectedAccount.bookings_count }}</strong></div>
            <div class="detail-item"><small>Jumlah batch sebagai pengepul</small><strong>{{ selectedAccount.collected_batches_count }}</strong></div>
            <div class="detail-item" style="grid-column: 1 / -1"><small>Alamat</small><strong>{{ selectedAccount.address || '—' }}</strong></div>
          </div>
          <div v-if="statusError" class="notice notice-error" role="alert">{{ statusError }}</div>
          <div v-if="confirmingStatus" class="notice notice-info" role="status">
            {{ selectedAccount.is_active
              ? 'Akun akan ditangguhkan dan semua sesi login aktifnya akan dicabut.'
              : 'Akun yang diaktifkan kembali dapat login menggunakan kredensialnya.' }}
          </div>
        </div>
        <div class="modal-actions">
          <template v-if="confirmingStatus">
            <button class="button button-secondary" type="button" @click="confirmingStatus = false" :disabled="saving">Batal</button>
            <button
              class="button"
              :class="selectedAccount.is_active ? 'button-danger' : 'button-primary'"
              type="button"
              @click="updateAccountStatus"
              :disabled="saving"
            >
              {{ saving ? 'Menyimpan…' : selectedAccount.is_active ? 'Ya, tangguhkan' : 'Ya, aktifkan' }}
            </button>
          </template>
          <template v-else>
            <button class="button button-secondary" type="button" @click="closeDetails">Tutup</button>
            <button
              class="button"
              :class="selectedAccount.is_active ? 'button-danger' : 'button-primary'"
              type="button"
              @click="confirmingStatus = true"
            >
              {{ selectedAccount.is_active ? 'Tangguhkan akun' : 'Aktifkan akun' }}
            </button>
          </template>
        </div>
      </section>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import AdminLayout from '../components/AdminLayout.vue'
import api from '../api'

const accounts = ref([])
const loading = ref(false)
const saving = ref(false)
const errorMessage = ref('')
const statusError = ref('')
const successMessage = ref('')
const search = ref('')
const selectedAccount = ref(null)
const confirmingStatus = ref(false)
const filteredAccounts = computed(() => {
  const query = search.value.trim().toLowerCase()
  if (!query) return accounts.value
  return accounts.value.filter((account) => [account.name, account.email, account.phone, account.role].some((value) => String(value || '').toLowerCase().includes(query)))
})

const roleLabel = (role) => ({ customer: 'Pelanggan', collector: 'Pengepul' })[role] || role || '—'

const loadAccounts = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const response = await api.get('/admin/accounts')
    accounts.value = response.data.data || []
    if (selectedAccount.value) {
      selectedAccount.value = accounts.value.find((account) => account.id === selectedAccount.value.id) || null
    }
  } catch (error) {
    errorMessage.value = error.response?.data?.message || 'Informasi akun gagal dimuat. Periksa koneksi dan hak akses administrator.'
  } finally {
    loading.value = false
  }
}

const openDetails = (account) => {
  selectedAccount.value = account
  confirmingStatus.value = false
  statusError.value = ''
}

const closeDetails = () => {
  if (saving.value) return
  selectedAccount.value = null
  confirmingStatus.value = false
}

const updateAccountStatus = async () => {
  if (!selectedAccount.value) return
  const account = selectedAccount.value
  saving.value = true
  statusError.value = ''
  successMessage.value = ''
  try {
    const response = await api.patch(`/admin/accounts/${account.id}/status`, { is_active: !account.is_active })
    successMessage.value = response.data.message
    confirmingStatus.value = false
    await loadAccounts()
  } catch (error) {
    statusError.value = error.response?.data?.message || 'Status akun gagal diperbarui.'
  } finally {
    saving.value = false
  }
}

onMounted(loadAccounts)
</script>
