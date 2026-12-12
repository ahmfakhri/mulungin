<template>
  <div class="app-shell">
    <aside class="sidebar">
      <router-link class="brand" to="/" aria-label="Mulungin Admin, dashboard">
        <span class="brand-mark">M</span>
        <span>mulungin<span class="brand-light">.admin</span></span>
      </router-link>

      <div class="nav-caption">MENU UTAMA</div>
      <nav class="main-nav" aria-label="Navigasi utama">
        <router-link
          v-for="item in menuItems"
          :key="item.to"
          :to="item.to"
          class="nav-link"
          :class="{ 'nav-link-active': $route.path === item.to }"
        >
          <span class="nav-icon">{{ item.icon }}</span>
          <span>{{ item.label }}</span>
        </router-link>
      </nav>

      <div class="sidebar-bottom">
        <div class="sidebar-note">
          <span class="online-dot"></span>
          <span>Panel operasional</span>
        </div>
        <button class="nav-link logout-link" type="button" @click="handleLogout">
          <span class="nav-icon">↪</span>
          <span>Keluar</span>
        </button>
      </div>
    </aside>

    <div class="main-shell">
      <header class="topbar">
        <div>
          <div class="breadcrumb">Mulungin <span>/</span> Admin</div>
          <div class="topbar-title">{{ title }}</div>
        </div>
        <div class="profile-chip">
          <span class="avatar">{{ initials }}</span>
          <span class="profile-copy">
            <strong>{{ user.name || 'Administrator' }}</strong>
            <small>Administrator</small>
          </span>
        </div>
      </header>

      <main class="page-content">
        <slot />
      </main>
      <footer class="app-footer">Mulungin Admin <span>•</span> Pengelolaan penjemputan dan daur ulang</footer>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '../api'

defineProps({
  title: {
    type: String,
    default: 'Dashboard',
  },
})

const router = useRouter()
const user = ref(JSON.parse(localStorage.getItem('user') || '{}'))
const initials = computed(() => (user.value.name || 'Admin').split(/\s+/).slice(0, 2).map((part) => part[0]).join('').toUpperCase())

const menuItems = [
  { to: '/', label: 'Ringkasan', icon: '⌂' },
  { to: '/accounts', label: 'Akun pengguna', icon: '♙' },
  { to: '/categories', label: 'Katalog harga', icon: '◇' },
  { to: '/bookings', label: 'Pemesanan', icon: '▤' },
  { to: '/batches', label: 'Batch & rute', icon: '⌖' },
]

const handleLogout = async () => {
  try {
    await api.post('/auth/logout')
  } catch (error) {
    console.error('Gagal mengakhiri sesi di server:', error)
  } finally {
    localStorage.removeItem('token')
    localStorage.removeItem('user')
    router.push('/login')
  }
}
</script>
