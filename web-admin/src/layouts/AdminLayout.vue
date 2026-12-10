<script setup>
import { computed, ref, watch, onBeforeUnmount } from 'vue'
import { useRouter } from 'vue-router'
import api from '../services/api'
import auth from '../services/auth'

const router = useRouter()

const sidebarOpen = ref(false)
const logoutLoading = ref(false)
const openMenu = ref({
  'master-data': false,
  transaksi: false,
  management: false,
})

const currentUser = computed(() => auth.getUser())

const userName = computed(() => {
  return currentUser.value?.user?.name || 'Pengguna'
})

const userRole = computed(() => {
  return currentUser.value?.roles?.[0] || 'Pengguna'
})

const hasPermission = (permission) => {
  const user = auth.getUser()
  return user?.permissions?.includes(permission) || false
}

const toggleMenu = (menu) => {
  openMenu.value[menu] = !openMenu.value[menu]
}

const closeSidebar = () => {
  sidebarOpen.value = false
}

watch(sidebarOpen, (isOpen) => {
  document.body.style.overflow = isOpen ? 'hidden' : ''
})

onBeforeUnmount(() => {
  document.body.style.overflow = ''
})

watch(
  () => router.currentRoute.value.name,
  (routeName) => {
    sidebarOpen.value = false

    if (['kategori-alat', 'alat'].includes(routeName)) {
      openMenu.value['master-data'] = true
    } else if (routeName === 'peminjaman') {
      openMenu.value.transaksi = true
    } else if (routeName === 'users') {
      openMenu.value.management = true
    }
  },
  { immediate: true }
)

const logout = async () => {
  if (logoutLoading.value) return

  logoutLoading.value = true

  try {
    await api.post('/logout')
  } catch (error) {
    console.error('Logout API gagal:', error)
  } finally {
    auth.logout()
    router.push({ name: 'login' })
  }
}
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-800">

    <!-- Decorative Background -->
    <div class="pointer-events-none absolute inset-x-0 top-0 h-56 overflow-hidden">
      <div class="absolute inset-0 bg-gradient-to-r from-indigo-950 via-violet-900 to-blue-900"></div>

      <div class="absolute -right-20 -top-36 h-80 w-80 rounded-full bg-fuchsia-500/30 blur-3xl"></div>
      <div class="absolute left-1/3 top-10 h-64 w-64 rounded-full bg-blue-400/20 blur-3xl"></div>

      <svg
        class="absolute bottom-0 h-24 w-full opacity-30"
        viewBox="0 0 1440 200"
        preserveAspectRatio="none"
      >
        <path
          d="M0,120 C240,200 420,20 720,100 C1000,180 1200,40 1440,110 L1440,200 L0,200 Z"
          fill="#a78bfa"
        />
        <path
          d="M0,150 C300,60 480,200 780,120 C1080,40 1260,150 1440,70 L1440,200 L0,200 Z"
          fill="#60a5fa"
          opacity="0.45"
        />
      </svg>
    </div>

    <!-- Header -->
    <header class="relative z-20 px-4 pt-4 sm:px-6 lg:px-8">
      <div
        class="mx-auto flex h-[76px] max-w-[1800px] items-center justify-between rounded-2xl border border-white/20 bg-white/90 px-4 shadow-xl shadow-indigo-950/10 backdrop-blur-xl sm:px-6"
      >
        <div class="flex items-center gap-3">

          <!-- Mobile Menu -->
          <button
            type="button"
            class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-600 transition hover:bg-violet-50 hover:text-violet-700 lg:hidden"
            aria-label="Buka menu"
            @click="sidebarOpen = !sidebarOpen"
          >
            <svg
              xmlns="http://www.w3.org/2000/svg"
              class="h-5 w-5"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
              stroke-width="2"
            >
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
          </button>

          <!-- Brand -->
          <div
            class="h-14 w-14 shrink-0"
          >
            <img
              src="/gudang-moe-logo.png"
              alt="GUDANG-MOE Logo"
              class="h-full w-full rounded-lg object-cover"
            />
          </div>

          <div>
            <h1 class="text-base font-bold tracking-tight text-slate-800 sm:text-lg">
              Equipment Management
            </h1>
            <p class="hidden text-xs text-slate-500 sm:block">
              Inventory Management System
            </p>
          </div>
        </div>

        <!-- User Info -->
        <div class="flex items-center gap-3 sm:gap-4">
          <div class="hidden text-right sm:block">
            <p class="text-sm font-semibold text-slate-800">
              {{ userName }}
            </p>
            <p class="text-xs capitalize text-slate-500">
              {{ userRole }}
            </p>
          </div>

          <div class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-violet-500 to-indigo-600 text-sm font-bold uppercase text-white shadow-md shadow-violet-500/20">
            {{ userName.charAt(0) }}
          </div>

          <button
            type="button"
            :disabled="logoutLoading"
            class="flex shrink-0 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-600 transition duration-200 hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:border-slate-200 disabled:hover:bg-white disabled:hover:text-slate-600 sm:px-4"
            @click="logout"
          >
            <!-- Loading Spinner -->
            <svg
              v-if="logoutLoading"
              class="h-4 w-4 animate-spin"
              viewBox="0 0 24 24"
              fill="none"
            >
              <circle
                cx="12"
                cy="12"
                r="9"
                stroke="currentColor"
                stroke-width="3"
                class="opacity-25"
              />
              <path
                d="M21 12a9 9 0 0 0-9-9"
                stroke="currentColor"
                stroke-width="3"
                stroke-linecap="round"
              />
            </svg>

            <!-- Logout Icon -->
            <svg
              v-else
              xmlns="http://www.w3.org/2000/svg"
              class="h-4 w-4"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
              stroke-width="2"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6A2.25 2.25 0 0 0 5.25 5.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M18 15l3-3m0 0-3-3m3 3H9"
              />
            </svg>

            <span class="hidden sm:inline">
              {{ logoutLoading ? 'Signing out...' : 'Sign Out' }}
            </span>
          </button>
        </div>
      </div>
    </header>

    <!-- Main Layout -->
    <div class="relative z-10 mx-auto flex max-w-[1800px] gap-6 px-4 pb-6 pt-7 sm:px-6 lg:px-8">

      <!-- Mobile Overlay -->
      <div
        v-if="sidebarOpen"
        class="fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-sm lg:hidden"
        @click="closeSidebar"
      ></div>

      <!-- Sidebar -->
      <aside
        class="fixed inset-y-0 left-0 z-50 w-72 overflow-y-auto bg-gradient-to-b from-slate-950 via-indigo-950 to-violet-950 p-4 shadow-2xl transition-transform duration-300 lg:sticky lg:top-6 lg:z-10 lg:h-[calc(100vh-48px)] lg:w-64 lg:shrink-0 lg:translate-x-0 lg:rounded-2xl lg:shadow-xl"
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
      >

        <!-- Mobile Sidebar Brand -->
        <div class="mb-6 flex items-center justify-between border-b border-white/10 pb-5 lg:hidden">
          <div>
            <p class="text-sm font-bold text-white">
              Equipment Management
            </p>
            <p class="mt-1 text-xs text-indigo-300">
              Admin Workspace
            </p>
          </div>

          <button
            type="button"
            class="rounded-lg p-2 text-indigo-200 transition hover:bg-white/10"
            aria-label="Tutup menu"
            @click="closeSidebar"
          >
            ✕
          </button>
        </div>

        <!-- Workspace -->
        <div class="mb-6 hidden rounded-xl border border-white/10 bg-white/5 p-3 lg:block">
          <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-indigo-300">
            Workspace
          </p>
          <p class="mt-1.5 text-sm font-bold text-white">
            Admin Panel
          </p>
          <p class="mt-1 text-xs text-indigo-200/70">
            Manage your equipment
          </p>
        </div>

        <!-- Navigation -->
        <nav class="space-y-4">

          <!-- Dashboard -->
          <div>
            <p class="mb-2 px-3 text-[11px] font-bold uppercase tracking-[0.15em] text-indigo-300">
              Overview
            </p>

            <ul>
              <li>
                <router-link
                  :to="{ name: 'dashboard' }"
                  class="group relative flex items-center gap-3 overflow-hidden rounded-xl px-3 py-2.5 text-sm font-bold transition-all duration-200 hover:translate-x-1 hover:bg-white/10 hover:text-white hover:shadow-lg hover:shadow-black/10 active:scale-[0.98]"
                  :class="$route.name === 'dashboard'
                    ? 'bg-gradient-to-r from-violet-500 to-indigo-500 text-white shadow-md shadow-violet-950/30'
                    : 'text-indigo-100 hover:bg-white/10 hover:text-white'"
                  @click="closeSidebar"
                >
                  <!-- Active Indicator -->
                  <span
                    v-if="$route.name === 'dashboard'"
                    class="absolute bottom-2 left-0 top-2 w-1 rounded-r-full bg-white"
                  ></span>

                  <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/10 transition-all duration-200 group-hover:scale-110 group-hover:bg-violet-400/20">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-indigo-400/20 shadow-sm transition-transform duration-200 group-hover:scale-110">
                      <span class="text-lg leading-none">📊</span>
                    </span>
                  </span>
                  Dashboard
                </router-link>
              </li>
            </ul>
          </div>

          <!-- Master Data -->
          <div v-if="hasPermission('alat.view') || hasPermission('kategori_alat.view')">
            <button
              type="button"
              class="group flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-sm font-bold tracking-wide transition-all duration-200 hover:translate-x-1 hover:bg-white/10 hover:text-white hover:shadow-lg hover:shadow-black/10 active:scale-[0.98]"
              :class="openMenu['master-data']
                ? 'bg-gradient-to-r from-violet-500/25 to-indigo-500/10 text-white shadow-inner shadow-white/5'
                : 'text-indigo-100'"
              @click="toggleMenu('master-data')"
            >
              <span class="flex items-center gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/10 transition-all duration-200 group-hover:scale-110 group-hover:bg-violet-400/20">
                  <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-violet-400/20 shadow-sm transition-transform duration-200 group-hover:scale-110">
                    <span class="text-lg leading-none">📦</span>
                  </span>
                </span>
                Master Data
              </span>

              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0 text-indigo-300 transition-transform duration-300 group-hover:text-white" :class="{ 'rotate-180 text-white':  openMenu['master-data'] }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
              </svg>
            </button>

            <Transition name="sidebar-menu">
              <ul
               v-if="openMenu['master-data']"
                class="ml-5 mt-1.5 space-y-1 overflow-hidden border-l border-white/20 pl-4"
              >
                <li v-if="hasPermission('kategori_alat.view')">
                  <router-link
                    :to="{ name: 'kategori-alat' }"
                    class="group relative flex items-center gap-3 overflow-hidden rounded-lg px-3 py-2.5 text-sm font-medium transition-all duration-200 hover:translate-x-1 hover:bg-violet-500/20 hover:text-white hover:shadow-md hover:shadow-violet-950/20"
                    :class="$route.name === 'kategori-alat'
                      ? 'bg-gradient-to-r from-violet-500 to-indigo-500 font-semibold text-white shadow-md shadow-violet-950/30'
                      : 'text-indigo-100'"
                    @click="closeSidebar"
                  >
                    <!-- Active Indicator -->
                    <span
                      v-if="$route.name === 'kategori-alat'"
                      class="absolute bottom-2 left-0 top-2 w-1 rounded-r-full bg-white"
                    ></span>
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-amber-400/20">
                      <span class="text-base leading-none">🗂️</span>
                    </span>
                    Kategori Alat
                  </router-link>
                </li>

                <li v-if="hasPermission('alat.view')">
                  <router-link
                    :to="{ name: 'alat' }"
                    class="group relative flex items-center gap-3 overflow-hidden rounded-lg px-3 py-2.5 text-sm font-medium transition-all duration-200 hover:translate-x-1 hover:bg-violet-500/20 hover:text-white hover:shadow-md hover:shadow-violet-950/20"
                    :class="$route.name === 'alat'
                      ? 'bg-gradient-to-r from-violet-500 to-indigo-500 font-semibold text-white shadow-md shadow-violet-950/30'
                      : 'text-indigo-100'"
                    @click="closeSidebar"
                  >
                    <!-- Active Indicator -->
                    <span
                      v-if="$route.name === 'alat'"
                      class="absolute bottom-2 left-0 top-2 w-1 rounded-r-full bg-white"
                    ></span>
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-400/20">
                      <span class="text-base leading-none">🔧</span>
                    </span>
                    Alat
                  </router-link>
                </li>
              </ul>
            </Transition>
          </div>

          <!-- Transaksi -->
          <div v-if="hasPermission('peminjaman.view')">
            <button
              type="button"
                class="group flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-sm font-bold tracking-wide transition-all duration-200 hover:translate-x-1 hover:bg-white/10 hover:text-white hover:shadow-lg hover:shadow-black/10 active:scale-[0.98]"
                :class="openMenu.transaksi
                  ? 'bg-gradient-to-r from-violet-500/25 to-indigo-500/10 text-white shadow-inner shadow-white/5'
                  : 'text-indigo-100'"
              @click="toggleMenu('transaksi')"
            >
              <span class="flex items-center gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/10 transition-all duration-200 group-hover:scale-110 group-hover:bg-violet-400/20">
                  <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-amber-400/20 shadow-sm transition-transform duration-200 group-hover:scale-110">
                    <span class="text-lg leading-none">📋</span>
                  </span>
                </span>
                Transaksi
              </span>

              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0 text-indigo-300 transition-transform duration-300 group-hover:text-white" :class="{ 'rotate-180 text-white': openMenu.transaksi }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
              </svg>
            </button>

            <Transition name="sidebar-menu">
              <ul
                v-if="openMenu.transaksi"
                class="ml-5 mt-1.5 space-y-1 overflow-hidden border-l border-white/20 pl-4"
              >
                <li>
                  <router-link
                    :to="{ name: 'peminjaman' }"
                    class="group relative flex items-center gap-3 overflow-hidden rounded-lg px-3 py-2.5 text-sm font-medium transition-all duration-200 hover:translate-x-1 hover:bg-violet-500/20 hover:text-white hover:shadow-md hover:shadow-violet-950/20"
                    :class="$route.name === 'peminjaman'
                      ? 'bg-gradient-to-r from-violet-500 to-indigo-500 font-semibold text-white shadow-md shadow-violet-950/30'
                      : 'text-indigo-100'"
                    @click="closeSidebar"
                  >
                    <!-- Active Indicator -->
                    <span
                      v-if="$route.name === 'peminjaman'"
                      class="absolute bottom-2 left-0 top-2 w-1 rounded-r-full bg-white"
                    ></span>
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-sky-400/20">
                      <span class="text-base leading-none">📝</span>
                    </span>
                    Peminjaman
                  </router-link>
                </li>
              </ul>
            </Transition>
          </div>

          <!-- Monitoring -->
          <div>
            <router-link
              :to="{ name: 'monitoring' }"
              class="group relative flex items-center gap-3 overflow-hidden rounded-xl px-3 py-2.5 text-sm font-bold transition-all duration-200 hover:translate-x-1 hover:bg-white/10 hover:text-white hover:shadow-lg hover:shadow-black/10 active:scale-[0.98]"
              :class="$route.name === 'monitoring'
                ? 'bg-gradient-to-r from-violet-500 to-indigo-500 text-white shadow-md shadow-violet-950/30'
                : 'text-indigo-100'"
              @click="closeSidebar"
            >
              <!-- Active Indicator -->
              <span
                v-if="$route.name === 'monitoring'"
                class="absolute bottom-2 left-0 top-2 w-1 rounded-r-full bg-white"
              ></span>

              <span
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/10 transition-all duration-200 group-hover:scale-110 group-hover:bg-violet-400/20"
              >
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-cyan-400/20 shadow-sm transition-transform duration-200 group-hover:scale-110">
                  <span class="text-lg leading-none">🖥️</span>
                </span>
              </span>
              Monitoring
            </router-link>
          </div>

          <!-- Management -->
          <div v-if="hasPermission('user.view')">
            <button
              type="button"
              class="group flex w-full items-center justify-between rounded-xl px-3 py-2.5 text-sm font-bold tracking-wide transition-all duration-200 hover:translate-x-1 hover:bg-white/10 hover:text-white hover:shadow-lg hover:shadow-black/10 active:scale-[0.98]"
              :class="openMenu.management
                ? 'bg-gradient-to-r from-violet-500/25 to-indigo-500/10 text-white shadow-inner shadow-white/5'
                : 'text-indigo-100'"
              @click="toggleMenu('management')"
            >
              <span class="flex items-center gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/10 transition-all duration-200 group-hover:scale-110 group-hover:bg-violet-400/20">
                  <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-pink-100/90 shadow-sm transition-transform duration-200 group-hover:scale-110">
                    <span class="text-lg leading-none">👥</span>
                  </span>
                </span>
                Management
              </span>

              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0 text-indigo-300 transition-transform duration-300 group-hover:text-white" :class="{ 'rotate-180 text-white': openMenu.management }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
              </svg>
            </button>

            <Transition name="sidebar-menu">
              <ul
                v-if="openMenu.management"
                class="ml-5 mt-1.5 space-y-1 overflow-hidden border-l border-white/20 pl-4"
              >
                <li>
                  <router-link
                    :to="{ name: 'users' }"
                    class="group relative flex items-center gap-3 overflow-hidden rounded-lg px-3 py-2.5 text-sm font-medium transition-all duration-200 hover:translate-x-1 hover:bg-violet-500/20 hover:text-white hover:shadow-md hover:shadow-violet-950/20"
                    :class="$route.name === 'users'
                      ? 'bg-gradient-to-r from-violet-500 to-indigo-500 font-semibold text-white shadow-md shadow-violet-950/30'
                      : 'text-indigo-100'"
                    @click="closeSidebar"
                  >
                    <!-- Active Indicator -->
                    <span
                      v-if="$route.name === 'users'"
                      class="absolute bottom-2 left-0 top-2 w-1 rounded-r-full bg-white"
                    ></span>
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-rose-100/90">
                      <span class="text-base leading-none">👤</span>
                    </span>
                    Users
                  </router-link>
                </li>
              </ul>
            </Transition>
          </div>

        </nav>

        <!-- Sidebar Bottom -->
        <!-- <div class="mt-6 rounded-xl border border-white/10 bg-white/5 p-3">
          <p class="text-xs font-bold text-white">
            Equipment Workspace
          </p>
          <p class="mt-1 text-[11px] leading-relaxed text-indigo-200/70">
            Monitoring and equipment management system.
          </p>
        </div> -->
      </aside>

      <!-- Content -->
      <main class="min-w-0 flex-1 pt-1">
        <div class="min-h-[calc(100vh-190px)]">
          <router-view v-slot="{ Component, route }">
            <Transition name="page" mode="out-in">
              <component :is="Component" :key="route.path" />
            </Transition>
          </router-view>
        </div>
      </main>


    </div>

    <!-- Footer -->
    <footer class="relative z-10 border-t border-slate-200/80 bg-white/80 px-6 py-5 backdrop-blur-lg">
      <div class="mx-auto flex max-w-[1800px] flex-col items-center justify-between gap-2 text-center sm:flex-row">
        <p class="text-xs text-slate-500">
          © {{ new Date().getFullYear() }} Equipment Management. All rights reserved.
        </p>

        <p class="text-xs font-medium text-slate-400">
          Inventory Management System
        </p>
      </div>
    </footer>

  </div>
</template>

<style scoped>
.sidebar-menu-enter-active,
.sidebar-menu-leave-active {
  transition:
    opacity 220ms ease,
    transform 220ms ease;
}

.sidebar-menu-enter-from,
.sidebar-menu-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}

.sidebar-menu-enter-to,
.sidebar-menu-leave-from {
  opacity: 1;
  transform: translateY(0);
}
</style>