<template>
  <AdminLayout title="Katalog harga">
    <div class="page-heading">
      <div>
        <p class="eyebrow">KATALOG DAUR ULANG</p>
        <h1>Katalog harga</h1>
        <p class="page-subtitle">Daftar kategori sampah dan harga satuan yang digunakan sebagai acuan.</p>
      </div>
      <button class="button button-primary" type="button" @click="openCreateForm">＋ Tambah kategori</button>
    </div>

    <div v-if="errorMessage" class="notice notice-error" role="alert">{{ errorMessage }}</div>
    <div v-if="successMessage" class="notice notice-success" role="status">{{ successMessage }}</div>
    <section class="card">
      <div class="card-header">
        <div><h2 class="card-title">Daftar kategori & harga</h2><p class="card-hint">Harga berlaku untuk setiap satuan yang tertera</p></div>
        <button class="button button-secondary button-small" type="button" @click="loadCategories" :disabled="loading">↻ Muat ulang</button>
      </div>
      <div v-if="loading" class="loading-state">Memuat katalog harga…</div>
      <div v-else-if="categories.length === 0" class="empty-state"><span class="empty-icon">◇</span>Belum ada kategori sampah.</div>
      <div v-else class="category-grid">
        <article v-for="category in categories" :key="category.id" class="category-card">
          <div class="category-card-icon">◇</div>
          <h3>{{ category.name }}</h3>
          <p>{{ formatCurrency(category.price_per_unit) }} <span>/ {{ category.unit || 'unit' }}</span></p>
          <div class="category-card-actions">
            <button class="button button-secondary button-small" type="button" @click="openEditForm(category)">Edit</button>
            <button class="button button-danger button-small" type="button" @click="categoryToDelete = category">Hapus</button>
          </div>
        </article>
      </div>
    </section>

    <div v-if="isModalOpen" class="modal-backdrop" @click.self="closeModal" @keydown.esc="closeModal">
      <form class="modal-card" @submit.prevent="saveCategory">
        <div class="modal-head">
          <div><p class="eyebrow">{{ editingCategoryId ? 'PERBARUI KATALOG' : 'KATALOG BARU' }}</p><h2>{{ editingCategoryId ? 'Edit kategori sampah' : 'Tambah kategori sampah' }}</h2></div>
          <button class="close-button" type="button" aria-label="Tutup" @click="closeModal">×</button>
        </div>
        <div class="modal-body">
          <div v-if="formError" class="notice notice-error" role="alert">{{ formError }}</div>
          <div class="form-field">
            <label for="category-name">Nama kategori</label>
            <input id="category-name" v-model.trim="form.name" class="input" type="text" maxlength="100" required placeholder="Contoh: Botol PET bening" />
          </div>
          <div class="form-grid">
            <div class="form-field">
              <label for="category-price">Harga per satuan (Rp)</label>
              <input id="category-price" v-model.number="form.price_per_unit" class="input" type="number" min="0" step="any" required placeholder="3500" />
            </div>
            <div class="form-field">
              <label for="category-unit">Satuan</label>
              <input id="category-unit" v-model.trim="form.unit" class="input" type="text" maxlength="20" required placeholder="kg" />
            </div>
          </div>
          <div class="form-field">
            <label for="category-description">Deskripsi <span class="cell-muted">(opsional)</span></label>
            <textarea id="category-description" v-model.trim="form.description" class="textarea" rows="3" placeholder="Keterangan kategori sampah…"></textarea>
          </div>
        </div>
        <div class="modal-actions">
          <button class="button button-secondary" type="button" @click="closeModal">Batal</button>
          <button class="button button-primary" type="submit" :disabled="saving">{{ saving ? 'Menyimpan…' : editingCategoryId ? 'Simpan perubahan' : 'Simpan kategori' }}</button>
        </div>
      </form>
    </div>

    <div v-if="categoryToDelete" class="modal-backdrop" @click.self="categoryToDelete = null" @keydown.esc="categoryToDelete = null">
      <section class="modal-card" role="dialog" aria-modal="true" aria-labelledby="delete-category-title">
        <div class="modal-head">
          <div><p class="eyebrow">KONFIRMASI</p><h2 id="delete-category-title">Hapus kategori?</h2></div>
          <button class="close-button" type="button" aria-label="Tutup" @click="categoryToDelete = null">×</button>
        </div>
        <div class="modal-body">
          <div v-if="deleteError" class="notice notice-error" role="alert">{{ deleteError }}</div>
          <p class="page-subtitle" style="margin: 0">
            Kategori <strong>{{ categoryToDelete.name }}</strong> akan dihapus dari katalog aktif. Data pemesanan lama tetap tersimpan.
          </p>
        </div>
        <div class="modal-actions">
          <button class="button button-secondary" type="button" @click="categoryToDelete = null" :disabled="deleting">Batal</button>
          <button class="button button-danger" type="button" @click="deleteCategory" :disabled="deleting">{{ deleting ? 'Menghapus…' : 'Ya, hapus kategori' }}</button>
        </div>
      </section>
    </div>
  </AdminLayout>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import AdminLayout from '../components/AdminLayout.vue'
import api from '../api'

const categories = ref([])
const loading = ref(false)
const saving = ref(false)
const deleting = ref(false)
const isModalOpen = ref(false)
const errorMessage = ref('')
const successMessage = ref('')
const formError = ref('')
const deleteError = ref('')
const editingCategoryId = ref(null)
const categoryToDelete = ref(null)
const form = ref({ name: '', unit: 'kg', price_per_unit: '', description: '' })
const formatCurrency = (value) => `Rp ${Number(value || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 })}`

const loadCategories = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const response = await api.get('/categories')
    categories.value = response.data.data || []
  } catch (error) {
    errorMessage.value = error.response?.data?.message || 'Katalog gagal dimuat. Periksa koneksi ke server lalu coba lagi.'
  } finally {
    loading.value = false
  }
}

const openCreateForm = () => {
  editingCategoryId.value = null
  form.value = { name: '', unit: 'kg', price_per_unit: '', description: '' }
  formError.value = ''
  isModalOpen.value = true
}

const openEditForm = (category) => {
  editingCategoryId.value = category.id
  form.value = {
    name: category.name,
    unit: category.unit || 'kg',
    price_per_unit: Number(category.price_per_unit),
    description: category.description || '',
  }
  formError.value = ''
  isModalOpen.value = true
}

const closeModal = () => {
  if (!saving.value) {
    isModalOpen.value = false
    editingCategoryId.value = null
  }
}

const saveCategory = async () => {
  formError.value = ''
  if (!form.value.name || !form.value.unit || form.value.price_per_unit === '' || Number(form.value.price_per_unit) < 0) {
    formError.value = 'Lengkapi nama, satuan, dan harga kategori dengan benar.'
    return
  }
  saving.value = true
  try {
    if (editingCategoryId.value) {
      await api.put(`/categories/${editingCategoryId.value}`, form.value)
    } else {
      await api.post('/categories', form.value)
    }
    isModalOpen.value = false
    editingCategoryId.value = null
    successMessage.value = 'Kategori berhasil disimpan.'
    await loadCategories()
  } catch (error) {
    formError.value = error.response?.data?.message || 'Kategori gagal disimpan. Periksa kembali data dan izin akses admin.'
  } finally {
    saving.value = false
  }
}

const deleteCategory = async () => {
  if (!categoryToDelete.value) return
  deleting.value = true
  deleteError.value = ''
  try {
    await api.delete(`/categories/${categoryToDelete.value.id}`)
    successMessage.value = ''
    categoryToDelete.value = null
    await loadCategories()
  } catch (error) {
    deleteError.value = error.response?.data?.message || 'Kategori gagal dihapus. Periksa kembali izin administrator.'
  } finally {
    deleting.value = false
  }
}

onMounted(loadCategories)
</script>
