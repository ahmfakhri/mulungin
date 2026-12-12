import { createRouter, createWebHistory } from 'vue-router'
import LoginView from '../views/LoginView.vue'
import DashboardView from '../views/DashboardView.vue'
import CategoriesView from '../views/CategoriesView.vue'
import BookingsView from '../views/BookingsView.vue'
import BatchesView from '../views/BatchesView.vue'
import AccountsView from '../views/AccountsView.vue'

const routes = [
    { path: '/login', name: 'login', component: LoginView },
    { path: '/', name: 'dashboard', component: DashboardView },
    { path: '/accounts', name: 'accounts', component: AccountsView },
    { path: '/categories', name: 'categories', component: CategoriesView },
    { path: '/bookings', name: 'bookings', component: BookingsView },
    { path: '/batches', name: 'batches', component: BatchesView },
]

const router = createRouter({
    history: createWebHistory(),
    routes,
})

router.beforeEach((to) => {
    const token = localStorage.getItem('token')
    if (to.name !== 'login' && !token) return { name: 'login' }
    if (to.name === 'login' && token) return { name: 'dashboard' }
})

export default router