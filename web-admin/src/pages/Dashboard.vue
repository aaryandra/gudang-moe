<script setup>
import { computed, onMounted, ref } from 'vue'
import api from '../services/api'
import auth from '../services/auth'

const hasPermission = (permission) => {
  const currentUser = auth.getUser()

  return currentUser?.permissions?.includes(permission) ?? false
}

const quickActions = computed(() => {
  const actions = []

  if (hasPermission('alat.create')) {
    actions.push({
      label: 'Tambah Alat',
      description: 'Tambahkan alat baru',
      path: '/alat',
      icon: '🔧',
    })
  }

  if (hasPermission('kategori_alat.create')) {
    actions.push({
      label: 'Tambah Kategori',
      description: 'Buat kategori alat baru',
      path: '/kategori-alat',
      icon: '🗂️',
    })
  }

  if (hasPermission('peminjaman.create')) {
    actions.push({
      label: 'Buat Peminjaman',
      description: 'Ajukan peminjaman alat',
      path: '/peminjaman',
      icon: '📝',
    })
  }

  if (hasPermission('user.create')) {
    actions.push({
      label: 'Tambah User',
      description: 'Buat akun pengguna baru',
      path: '/users',
      icon: '👤',
    })
  }

  return actions
})

const alat = ref([])
const kategoriAlat = ref([])
const peminjaman = ref([])

const loading = ref(false)
const loadingKategori = ref(false)
const loadingPeminjaman = ref(false)

const isDashboardLoading = computed(() => {
  return (
    loading.value ||
    loadingKategori.value ||
    loadingPeminjaman.value
  )
})

const errorAlat = ref('')
const errorKategori = ref('')
const errorPeminjaman = ref('')

const errorMessage = computed(() => {
  return [
    errorAlat.value,
    errorKategori.value,
    errorPeminjaman.value,
  ].filter(Boolean).join(' ')
})

const loadAlat = async () => {
  loading.value = true
  errorAlat.value = ''

  try {
    const response = await api.get('/alat')
    alat.value = response.data.data
  } catch (error) {
    console.error('Gagal mengambil data alat:', error)

    errorAlat.value =
      error.response?.data?.message ||
      'Gagal mengambil data alat.'
  } finally {
    loading.value = false
  }
}

const loadKategoriAlat = async () => {
  loadingKategori.value = true
  errorKategori.value = ''

  try {
    const response = await api.get('/kategori-alat')
    kategoriAlat.value = response.data.data
  } catch (error) {
    console.error('Gagal mengambil data kategori:', error)

    errorKategori.value =
      error.response?.data?.message ||
      'Gagal mengambil data kategori alat.'
  } finally {
    loadingKategori.value = false
  }
}

const loadPeminjaman = async () => {
  loadingPeminjaman.value = true
  errorPeminjaman.value = ''

  try {
    const response = await api.get('/peminjaman')

    peminjaman.value = response.data.data
  } catch (error) {
    console.error('Gagal mengambil data peminjaman:', error)

   errorPeminjaman.value =
    error.response?.data?.message ||
    'Gagal mengambil data peminjaman.'
  } finally {
    loadingPeminjaman.value = false
  }
}

const retryDashboard = async () => {
  await Promise.all([
    loadAlat(),
    loadKategoriAlat(),
    loadPeminjaman(),
  ])
}

const totalAlat = computed(() => {
  return alat.value.length
})

const totalTersedia = computed(() => {
  return alat.value.filter(
    (item) => item.status === 'tersedia'
  ).length
})

const totalDipinjam = computed(() => {
  return alat.value.filter(
    (item) => item.status === 'dipinjam'
  ).length
})

const totalMaintenance = computed(() => {
  return alat.value.filter(
    (item) => item.status === 'maintenance'
  ).length
})

const persentaseKetersediaan = computed(() => {
  if (totalAlat.value === 0) {
    return 0
  }

  return Math.round(
    (totalTersedia.value / totalAlat.value) * 100
  )
})

const totalKategori = computed(() => {
  return kategoriAlat.value.length
})

const totalPeminjamanMenunggu = computed(() => {
  return peminjaman.value.filter(
    (item) => item.status === 'menunggu'
  ).length
})

const totalPeminjamanDisetujui = computed(() => {
  return peminjaman.value.filter(
    (item) => item.status === 'disetujui'
  ).length
})

const totalPeminjamanAktif = computed(() => {
  return peminjaman.value.filter(
    (item) => item.status === 'aktif'
  ).length
})

const totalPeminjamanDikembalikan = computed(() => {
  return peminjaman.value.filter(
    (item) => item.status === 'dikembalikan'
  ).length
})

const totalPeminjamanDitolak = computed(() => {
  return peminjaman.value.filter(
    (item) => item.status === 'ditolak'
  ).length
})

const percentage = (value) => {
  if (totalAlat.value === 0) {
    return 0
  }

  return Math.round(
    (value / totalAlat.value) * 100
  )
}

const statistics = computed(() => [
  {
    label: 'Total Alat',
    value: totalAlat.value,
    description: 'Seluruh alat terdaftar',
    icon: '📦',
  },
  {
    label: 'Tersedia',
    value: totalTersedia.value,
    description: 'Siap untuk dipinjam',
    icon: '✅',
  },
  {
    label: 'Sedang Dipinjam',
    value: totalDipinjam.value,
    description: 'Sedang digunakan',
    icon: '📋',
  },
  {
    label: 'Kategori',
    value: totalKategori.value,
    description: 'Kategori alat',
    icon: '🗂️',
  },
])

const statusAlat = computed(() => [
  {
    label: 'Tersedia',
    value: totalTersedia.value,
    percentage: percentage(totalTersedia.value),
    badge: 'bg-emerald-50 text-emerald-700',
    bar: 'bg-emerald-500',
  },
  {
    label: 'Dipinjam',
    value: totalDipinjam.value,
    percentage: percentage(totalDipinjam.value),
    badge: 'bg-amber-50 text-amber-700',
    bar: 'bg-amber-500',
  },
  {
    label: 'Maintenance',
    value: totalMaintenance.value,
    percentage: percentage(totalMaintenance.value),
    badge: 'bg-red-50 text-red-700',
    bar: 'bg-red-500',
  },
])

const aktivitasLabel = (status) => {
  const labels = {
    menunggu: 'Menunggu',
    disetujui: 'Disetujui',
    aktif: 'Dipinjam',
    dikembalikan: 'Dikembalikan',
    ditolak: 'Ditolak',
  }

  return labels[status] || status || '-'
}

const aktivitasBadge = (status) => {
  const classes = {
    menunggu: 'bg-blue-50 text-blue-700',
    disetujui: 'bg-blue-50 text-blue-700',
    aktif: 'bg-amber-50 text-amber-700',
    dikembalikan: 'bg-emerald-50 text-emerald-700',
    ditolak: 'bg-red-50 text-red-700',
  }

  return classes[status] || 'bg-slate-100 text-slate-600'
}

const formatRelativeTime = (date) => {
  if (!date) {
    return '-'
  }

  const time = new Date(date).getTime()
  const now = Date.now()
  const diffMs = now - time

  if (diffMs < 0) {
    return 'Baru saja'
  }

  const diffMinutes = Math.floor(
    diffMs / (1000 * 60)
  )

  if (diffMinutes < 1) {
    return 'Baru saja'
  }

  if (diffMinutes < 60) {
    return `${diffMinutes} menit lalu`
  }

  const diffHours = Math.floor(
    diffMinutes / 60
  )

  if (diffHours < 24) {
    return `${diffHours} jam lalu`
  }

  const diffDays = Math.floor(
    diffHours / 24
  )

  if (diffDays < 7) {
    return `${diffDays} hari lalu`
  }

  return new Date(date).toLocaleDateString(
    'id-ID',
    {
      day: '2-digit',
      month: 'short',
      year: 'numeric',
    }
  )
}

const aktivitasTerbaru = computed(() => {
  return peminjaman.value
    .flatMap((item) => {
      return (item.riwayat || []).map((riwayat) => {
        const alatItem = item.detail?.[0]?.alat

        return {
          id: riwayat.id,

          alat:
            alatItem?.nama_alat ||
            '-',

          kode:
            alatItem?.kode_alat ||
            item.kode_peminjaman ||
            '-',

          peminjam:
            item.peminjam?.name ||
            '-',

          aktivitas:
            aktivitasLabel(riwayat.status_ke),

          waktu:
            formatRelativeTime(
              riwayat.created_at
            ),

          badge:
            aktivitasBadge(
              riwayat.status_ke
            ),
        }
      })
    })
    .sort((a, b) => {
      const aktivitasA = peminjaman.value
        .flatMap((item) => item.riwayat || [])
        .find((item) => item.id === a.id)

      const aktivitasB = peminjaman.value
        .flatMap((item) => item.riwayat || [])
        .find((item) => item.id === b.id)

      return (
        new Date(
          aktivitasB?.created_at
        ) -
        new Date(
          aktivitasA?.created_at
        )
      )
    })
    .slice(0, 4)
})

onMounted(() => {
  loadAlat()
  loadKategoriAlat()
  loadPeminjaman()
})
</script>


<template>
  <div class="space-y-7">

    <!-- Hero Header -->
    <section class="dashboard-reveal relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-[#17134B] via-[#3730A3] to-[#6D28D9] px-6 py-8 text-white shadow-xl shadow-indigo-950/10 sm:px-8 lg:px-10">
      <!-- Decorative background -->
      <div class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
        <div class="absolute -right-20 -top-32 h-80 w-80 rounded-full bg-fuchsia-500/25 blur-3xl"></div>
        <div class="absolute -bottom-40 left-1/3 h-80 w-80 rounded-full bg-blue-400/20 blur-3xl"></div>

        <svg class="absolute inset-x-0 bottom-0 h-36 w-full opacity-20" viewBox="0 0 1200 180" preserveAspectRatio="none">
          <path d="M0 100 C180 20 300 170 500 90 S850 20 1200 100 L1200 180 L0 180Z" fill="#A5B4FC"/>
          <path d="M0 125 C220 50 350 180 600 110 S950 55 1200 125 L1200 180 L0 180Z" fill="#C4B5FD"/>
        </svg>
      </div>

      <div class="relative flex flex-col justify-between gap-8 lg:flex-row lg:items-center">
        <div class="max-w-2xl">
          <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-semibold tracking-wide text-indigo-100 backdrop-blur-md">
            <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
            INVENTORY MANAGEMENT SYSTEM
          </div>

          <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">
            Dashboard
          </h1>

          <p class="mt-3 max-w-xl text-sm leading-6 text-indigo-100 sm:text-base">
            Pantau kondisi inventaris, aktivitas peminjaman, dan ketersediaan alat dalam satu tempat.
          </p>
        </div>

        <div class="flex w-fit items-center gap-3 rounded-2xl border border-white/15 bg-white/10 px-4 py-3 shadow-lg backdrop-blur-xl">
          <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/15 text-xl">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/15 text-xl">
              <span class="text-xl leading-none">📊</span>
            </div>
          </div>
          <div>
            <p class="text-xs text-indigo-200">Ringkasan sistem</p>
            <p class="mt-0.5 text-sm font-semibold">Monitoring Inventaris</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Loading -->
    <div
      v-if="isDashboardLoading"
      class="dashboard-reveal flex items-center gap-3 rounded-2xl border border-indigo-100 bg-indigo-50/80 px-5 py-4 text-sm text-indigo-700"
      style="--stagger-index: 1"
    >
      <div class="h-5 w-5 animate-spin rounded-full border-2 border-indigo-200 border-t-indigo-600"></div>
      <span class="font-medium">Memuat data dashboard...</span>
    </div>

    <!-- Error -->
    <div
      v-if="errorMessage && !isDashboardLoading"
      class="flex flex-col justify-between gap-4 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 sm:flex-row sm:items-center"
    >
      <div class="flex items-start gap-3">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100">
          <span class="text-xl leading-none">⚠️</span>
        </div>
        <div>
          <p class="text-sm font-bold text-red-800">Gagal memuat data dashboard</p>
          <p class="mt-1 text-xs leading-5 text-red-600">{{ errorMessage }}</p>
        </div>
      </div>

      <button
        type="button"
        class="shrink-0 rounded-xl bg-red-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-red-700 active:scale-95"
        @click="retryDashboard"
      >
        Coba lagi
      </button>
    </div>

    <!-- Quick Actions -->
    <section v-if="quickActions.length > 0" class="dashboard-reveal" style="--stagger-index: 1">
      <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <p class="text-xs font-bold uppercase tracking-widest text-violet-600">Shortcuts</p>
          <h2 class="mt-1 text-lg font-bold text-slate-800">Akses Cepat</h2>
          <p class="mt-1 text-sm text-slate-500">Akses fitur berdasarkan hak akses Anda.</p>
        </div>
      </div>

      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <button
          v-for="(action, index) in quickActions"
          :key="action.path"
          type="button"
          class="dashboard-reveal group flex items-center gap-4 rounded-2xl border border-slate-200/80 bg-white p-4 text-left shadow-sm transition duration-300 hover:-translate-y-1 hover:border-violet-200 hover:shadow-lg hover:shadow-violet-100/60"
            :style="{ '--stagger-index': index + 2 }"
          @click="$router.push(action.path)"
        >
          <div
            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-xl transition duration-300 group-hover:scale-110"
            :class="[
              index % 4 === 0 ? 'bg-violet-200/20' :
              index % 4 === 1 ? 'bg-blue-200/20' :
              index % 4 === 2 ? 'bg-fuchsia-200/20' :
              'bg-indigo-200/20'
            ]"
          >
            <span class="text-xl leading-none">{{ action.icon }}</span>
          </div>

          <div class="min-w-0 flex-1">
            <p class="text-sm font-bold text-slate-800 transition group-hover:text-violet-700">
              {{ action.label }}
            </p>
            <p class="mt-1 text-xs text-slate-500">
              {{ action.description }}
            </p>
          </div>

          <svg class="h-4 w-4 shrink-0 text-slate-300 transition group-hover:translate-x-1 group-hover:text-violet-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="m9 18 6-6-6-6"/>
          </svg>
        </button>
      </div>
    </section>

    <!-- Statistics -->
    <section class="dashboard-reveal" style="--stagger-index: 2">
      <div class="mb-4">
        <p class="text-xs font-bold uppercase tracking-widest text-violet-600">Inventory Overview</p>
        <h2 class="mt-1 text-lg font-bold text-slate-800">Statistik Inventaris</h2>
        <p class="mt-1 text-sm text-slate-500">Gambaran umum jumlah alat dan kategori.</p>
      </div>

      <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div
          v-for="(stat, index) in statistics"
          :key="stat.label"
          class="dashboard-reveal group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg"
            :style="{ '--stagger-index': index + 3 }"
        >
          <div
            class="absolute right-0 top-0 h-24 w-24 rounded-bl-full opacity-70 transition duration-300 group-hover:scale-125"
            :class="[
              index === 0 ? 'bg-blue-50' :
              index === 1 ? 'bg-emerald-50' :
              index === 2 ? 'bg-amber-50' :
              'bg-violet-50'
            ]"
          ></div>

          <div class="relative flex items-start justify-between gap-3">
            <div>
              <p class="text-sm font-medium text-slate-500">{{ stat.label }}</p>
              <p class="mt-3 text-3xl font-extrabold tracking-tight text-slate-800">
                {{ stat.value }}
              </p>
              <p class="mt-2 text-xs text-slate-400">{{ stat.description }}</p>
            </div>

            <div
              class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-xl shadow-sm transition duration-300 group-hover:rotate-6 group-hover:scale-110"
              :class="[
                index === 0 ? 'bg-blue-400/20' :
                index === 1 ? 'bg-emerald-400/20' :
                index === 2 ? 'bg-amber-400/20' :
                'bg-violet-400/20'
              ]"
            >
              <span class="text-xl leading-none">{{ stat.icon }}</span>
            </div>
          </div>
          
          <div
            class="absolute bottom-0 left-0 h-1 w-full"
            :class="[
              index === 0 ? 'bg-blue-500' :
              index === 1 ? 'bg-emerald-500' :
              index === 2 ? 'bg-amber-500' :
              'bg-violet-500'
            ]"
          ></div>
        </div>
      </div>
    </section>

    <!-- Borrowing Statistics -->
    <section class="dashboard-reveal" style="--stagger-index: 3">
      <div class="mb-4">
        <p class="text-xs font-bold uppercase tracking-widest text-violet-600">Borrowing Overview</p>
        <h2 class="mt-1 text-lg font-bold text-slate-800">Statistik Peminjaman</h2>
        <p class="mt-1 text-sm text-slate-500">Ringkasan status seluruh transaksi peminjaman.</p>
      </div>

      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <div class="rounded-2xl border border-blue-100 bg-gradient-to-br from-white to-blue-50/70 p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
          <div class="flex items-center justify-between">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-400/20">
              <span class="text-xl leading-none">⏳</span>
            </div>
            <span class="rounded-full bg-blue-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-blue-700">Pending</span>
          </div>
          <p class="mt-4 text-sm font-semibold text-slate-600">Menunggu</p>
          <p class="mt-1 text-3xl font-extrabold text-slate-800">{{ totalPeminjamanMenunggu }}</p>
          <p class="mt-1 text-xs text-slate-400">Menunggu persetujuan</p>
        </div>

        <div class="rounded-2xl border border-indigo-100 bg-gradient-to-br from-white to-indigo-50/70 p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
          <div class="flex items-center justify-between">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-400/20">
              <span class="text-xl leading-none">👍</span>
            </div>
            <span class="rounded-full bg-indigo-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-indigo-700">Approved</span>
          </div>
          <p class="mt-4 text-sm font-semibold text-slate-600">Disetujui</p>
          <p class="mt-1 text-3xl font-extrabold text-slate-800">{{ totalPeminjamanDisetujui }}</p>
          <p class="mt-1 text-xs text-slate-400">Menunggu serah terima</p>
        </div>

        <div class="rounded-2xl border border-amber-100 bg-gradient-to-br from-white to-amber-50/70 p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
          <div class="flex items-center justify-between">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-500/20">
              <span class="text-xl leading-none">🚀</span>
            </div>
            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-amber-700">Active</span>
          </div>
          <p class="mt-4 text-sm font-semibold text-slate-600">Sedang Dipinjam</p>
          <p class="mt-1 text-3xl font-extrabold text-slate-800">{{ totalPeminjamanAktif }}</p>
          <p class="mt-1 text-xs text-slate-400">Sedang digunakan</p>
        </div>

        <div class="rounded-2xl border border-emerald-100 bg-gradient-to-br from-white to-emerald-50/70 p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
          <div class="flex items-center justify-between">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-400/20">
              <span class="text-xl leading-none">📥</span>
            </div>
            <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-emerald-700">Completed</span>
          </div>
          <p class="mt-4 text-sm font-semibold text-slate-600">Dikembalikan</p>
          <p class="mt-1 text-3xl font-extrabold text-slate-800">{{ totalPeminjamanDikembalikan }}</p>
          <p class="mt-1 text-xs text-slate-400">Transaksi selesai</p>
        </div>

        <div class="rounded-2xl border border-red-100 bg-gradient-to-br from-white to-red-50/70 p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
          <div class="flex items-center justify-between">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-400/20">
              <span class="text-xl leading-none">🚫</span>
            </div>
            <span class="rounded-full bg-red-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-red-700">Rejected</span>
          </div>
          <p class="mt-4 text-sm font-semibold text-slate-600">Ditolak</p>
          <p class="mt-1 text-3xl font-extrabold text-slate-800">{{ totalPeminjamanDitolak }}</p>
          <p class="mt-1 text-xs text-slate-400">Tidak disetujui</p>
        </div>
      </div>
    </section>

    <!-- Main Panels -->
    <section class="dashboard-reveal grid gap-6 xl:grid-cols-2" style="--stagger-index: 4">
      <!-- Tool Status -->
      <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-6 py-5">
          <div>
            <p class="text-xs font-bold uppercase tracking-widest text-violet-600">Condition</p>
            <h2 class="mt-1 text-base font-bold text-slate-800">Status Alat</h2>
            <p class="mt-1 text-xs text-slate-500">Distribusi kondisi inventaris saat ini.</p>
          </div>

          <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-300/20">
            <span class="text-xl leading-none">📡</span>
          </div>
        </div>

        <div class="p-6">
          <div class="mb-7 flex items-center gap-5 rounded-2xl bg-gradient-to-r from-violet-50 to-indigo-50 p-4">
            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white text-violet-700 shadow-sm">
              <span class="text-xl leading-none">🧮</span>
            </div>
            <div>
              <p class="text-xs font-medium text-slate-500">Total inventaris</p>
              <p class="mt-1 text-2xl font-extrabold text-slate-800">{{ totalAlat }} <span class="text-sm font-semibold text-slate-500">alat</span></p>
            </div>
          </div>

          <div class="space-y-6">
            <div v-for="status in statusAlat" :key="status.label">
              <div class="mb-2 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                  <span class="h-2.5 w-2.5 rounded-full" :class="status.bar"></span>
                  <span class="text-sm font-semibold text-slate-700">{{ status.label }}</span>
                </div>

                <div class="flex items-center gap-2">
                  <span class="text-sm font-bold text-slate-800">{{ status.value }}</span>
                  <span class="min-w-12 rounded-full px-2 py-1 text-center text-[11px] font-bold" :class="status.badge">
                    {{ status.percentage }}%
                  </span>
                </div>
              </div>

              <div class="h-3 overflow-hidden rounded-full bg-slate-100">
                <div
                  class="h-full rounded-full transition-all duration-700"
                  :class="status.bar"
                  :style="{ width: `${status.percentage}%` }"
                ></div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Recent Activities -->
      <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-6 py-5">
          <div>
            <p class="text-xs font-bold uppercase tracking-widest text-violet-600">Latest Updates</p>
            <h2 class="mt-1 text-base font-bold text-slate-800">Aktivitas Terbaru</h2>
            <p class="mt-1 text-xs text-slate-500">Riwayat aktivitas peminjaman alat.</p>
          </div>

          <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-300/20 text-blue-700">
            <span class="text-xl leading-none">🕘</span>
          </div>
        </div>

        <div class="px-6">
          <!-- Loading -->
          <div v-if="loadingPeminjaman" class="flex min-h-64 flex-col items-center justify-center">
            <div class="h-7 w-7 animate-spin rounded-full border-2 border-violet-100 border-t-violet-600"></div>
            <p class="mt-3 text-sm text-slate-500">Memuat aktivitas...</p>
          </div>

          <!-- Error -->
          <div v-else-if="errorPeminjaman" class="flex min-h-64 flex-col items-center justify-center text-center">
            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-red-50 text-red-500">
              <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 8v5m0 3h.01"/>
              </svg>
            </div>
            <p class="mt-3 text-sm font-bold text-slate-700">Gagal memuat aktivitas</p>
            <p class="mt-1 text-xs text-slate-500">Silakan coba muat ulang dashboard.</p>
          </div>

          <!-- Activity List -->
          <div v-else-if="aktivitasTerbaru.length > 0" class="divide-y divide-slate-100">
            <div
              v-for="aktivitas in aktivitasTerbaru"
              :key="aktivitas.id"
              class="group flex items-center gap-3 py-4 transition hover:bg-slate-50/80"
            >
              <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-50 to-violet-100 text-xs font-extrabold text-violet-700 transition group-hover:scale-105">
                ALT
              </div>

              <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-bold text-slate-800">{{ aktivitas.alat }}</p>
                <p class="mt-1 truncate text-xs text-slate-500">
                  {{ aktivitas.kode }} <span class="mx-1 text-slate-300">•</span> {{ aktivitas.peminjam }}
                </p>
                <p class="mt-1 text-[11px] text-slate-400">{{ aktivitas.waktu }}</p>
              </div>

              <span
                class="shrink-0 rounded-full px-2.5 py-1.5 text-[10px] font-bold"
                :class="aktivitas.badge"
              >
                {{ aktivitas.aktivitas }}
              </span>
            </div>
          </div>

          <!-- Empty State -->
          <div v-else class="flex min-h-64 flex-col items-center justify-center text-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
              <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path d="M8 6h13M8 12h13M8 18h13"/>
                <path d="M3 6h.01M3 12h.01M3 18h.01"/>
              </svg>
            </div>
            <p class="mt-4 text-sm font-bold text-slate-700">Belum ada aktivitas</p>
            <p class="mt-1 max-w-xs text-xs leading-5 text-slate-500">
              Aktivitas peminjaman yang tercatat akan ditampilkan di sini.
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- Inventory Summary -->
    <section class="dashboard-reveal overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" style="--stagger-index: 5">
      <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-6 py-5">
        <div>
          <p class="text-xs font-bold uppercase tracking-widest text-violet-600">Quick Insights</p>
          <h2 class="mt-1 text-base font-bold text-slate-800">Ringkasan Inventaris</h2>
          <p class="mt-1 text-xs text-slate-500">Informasi singkat kondisi penggunaan alat.</p>
        </div>

        <div class="hidden h-11 w-11 items-center justify-center rounded-xl bg-fuchsia-300/20 sm:flex">
          <span class="text-xl leading-none">📈</span>
        </div>
      </div>

      <div class="grid gap-px bg-slate-100 sm:grid-cols-3">
        <div class="bg-white p-6 transition hover:bg-emerald-50/30">
          <div class="flex items-center gap-2">
            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
            <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Tingkat Ketersediaan</p>
          </div>

          <div class="mt-3 flex items-baseline gap-2">
            <p class="text-3xl font-extrabold tracking-tight text-slate-800">{{ persentaseKetersediaan }}%</p>
            <span class="text-xs font-bold text-emerald-600">Tersedia</span>
          </div>

          <p class="mt-2 text-xs text-slate-400">{{ totalTersedia }} dari {{ totalAlat }} alat tersedia</p>

          <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100">
            <div class="h-full rounded-full bg-emerald-500 transition-all duration-700" :style="{ width: `${persentaseKetersediaan}%` }"></div>
          </div>
        </div>

        <div class="bg-white p-6 transition hover:bg-amber-50/30">
          <div class="flex items-center gap-2">
            <span class="h-2 w-2 rounded-full bg-amber-500"></span>
            <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Sedang Digunakan</p>
          </div>

          <div class="mt-3 flex items-baseline gap-2">
            <p class="text-3xl font-extrabold tracking-tight text-slate-800">{{ totalDipinjam }}</p>
            <span class="text-xs font-bold text-amber-600">Alat</span>
          </div>

          <p class="mt-2 text-xs text-slate-400">Alat yang sedang dalam peminjaman</p>

          <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100">
            <div class="h-full rounded-full bg-amber-500 transition-all duration-700" :style="{ width: `${percentage(totalDipinjam)}%` }"></div>
          </div>
        </div>

        <div class="bg-white p-6 transition hover:bg-red-50/30">
          <div class="flex items-center gap-2">
            <span class="h-2 w-2 rounded-full bg-red-500"></span>
            <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Perlu Perhatian</p>
          </div>

          <div class="mt-3 flex items-baseline gap-2">
            <p class="text-3xl font-extrabold tracking-tight text-slate-800">{{ totalMaintenance }}</p>
            <span class="text-xs font-bold text-red-600">Alat</span>
          </div>

          <p class="mt-2 text-xs text-slate-400">Alat dalam kondisi maintenance</p>

          <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100">
            <div class="h-full rounded-full bg-red-500 transition-all duration-700" :style="{ width: `${percentage(totalMaintenance)}%` }"></div>
          </div>
        </div>
      </div>
    </section>

  </div>
</template>

<style scoped>
.dashboard-reveal {
  opacity: 0;
  animation: dashboardFadeUp 0.55s ease-out both;
  animation-delay: calc(var(--stagger-index, 0) * 90ms);
}

@keyframes dashboardFadeUp {
  from {
    opacity: 0;
    transform: translateY(18px);
  }

  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@media (prefers-reduced-motion: reduce) {
  .dashboard-reveal {
    opacity: 1;
    animation: none;
    transform: none;
  }
}
</style>
