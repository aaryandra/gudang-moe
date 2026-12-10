import { createRouter, createWebHistory } from 'vue-router'
import Login from '../pages/Login.vue'
import Dashboard from '../pages/Dashboard.vue'
import AdminLayout from '../layouts/AdminLayout.vue'
import auth from '../services/auth'
import KategoriAlat from '../pages/KategoriAlat.vue'
import Alat from '../pages/Alat.vue'
import Peminjaman from '../pages/Peminjaman.vue'
import Monitoring from '../pages/Monitoring.vue'
import Users from '../pages/Users.vue'
import LandingPage from '../pages/LandingPage.vue'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/',
      name: 'home',
      component: LandingPage,
    },
    {
      path: '/login',
      name: 'login',
      component: Login,
    },
    {
        path: '/dashboard',
        component: AdminLayout,
        meta: { requiresAuth: true },
        children: [
            {
            path: '',
            name: 'dashboard',
            component: Dashboard,
            },
            {
              path: '/kategori-alat',
              name: 'kategori-alat',
              component: KategoriAlat,
              meta: { permission: 'kategori_alat.view' },
            },
            {
              path: '/alat',
              name: 'alat',
              component: Alat,
              meta: { permission: 'alat.view' },
            },
            {
              path: '/peminjaman',
              name: 'peminjaman',
              component: Peminjaman,
              meta: { permission: 'peminjaman.view' },
            },
            {
              path: '/monitoring',
              name: 'monitoring',
              component: Monitoring,
            },
            {
              path: '/users',
              name: 'users',
              component: Users,
              meta: { permission: 'user.view' },
            },
        ],
    },
  ],
})

router.beforeEach((to) => {
  const isAuthenticated = auth.isAuthenticated()
  const user = auth.getUser()
  const isAdmin = user?.roles?.includes('admin')

  if (to.name === 'login' && isAuthenticated) {
    return { name: 'dashboard' }
  }

  if (to.matched.some((record) => record.meta.requiresAuth) && !isAuthenticated) {
    return { name: 'login' }
  }

  if (to.matched.some((record) => record.meta.requiresAdmin) && !isAdmin) {
    return { name: 'login' }
  }

  const requiredPermission = to.meta.permission

  if (
    requiredPermission &&
    !user?.permissions?.includes(requiredPermission)
  ) {
    return { name: 'dashboard' }
  }
})


export default router 