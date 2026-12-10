<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import api from '../services/api'

const alat = ref([])
const peminjaman = ref([])

const loading = ref(false)
const errorMessage = ref('')

const loadMonitoring = async () => {
  loading.value = true
  errorMessage.value = ''

  try {
    const [alatResponse, peminjamanResponse] = await Promise.all([
      api.get('/alat'),
      api.get('/peminjaman'),
    ])

    alat.value = alatResponse.data.data
    peminjaman.value = peminjamanResponse.data.data
  } catch (error) {
    console.error('Gagal mengambil data monitoring:', error)

    errorMessage.value =
      error.response?.data?.message ||
      'Gagal mengambil data monitoring.'
  } finally {
    loading.value = false
  }
}

const peminjamanAktif = computed(() => {
  return peminjaman.value.filter(
    (item) => item.status === 'aktif'
  )
})

const peminjamanMenunggu = computed(() => {
  return peminjaman.value.filter(
    (item) => item.status === 'menunggu'
  )
})

const peminjamanTerlambat = computed(() => {
  const today = new Date()
  today.setHours(0, 0, 0, 0)

  return peminjaman.value.filter((item) => {
    if (item.status !== 'aktif') {
      return false
    }

    if (!item.tanggal_rencana_kembali) {
      return false
    }

    const tanggalKembali = new Date(item.tanggal_rencana_kembali)
    tanggalKembali.setHours(0, 0, 0, 0)

    return tanggalKembali < today
  })
})

const peminjamanJatuhTempo = computed(() => {
  const today = new Date()
  today.setHours(0, 0, 0, 0)

  const batas = new Date(today)
  batas.setDate(batas.getDate() + 3)

  return peminjaman.value
    .filter((item) => {
      if (item.status !== 'aktif') {
        return false
      }

      if (!item.tanggal_rencana_kembali) {
        return false
      }

      const tanggalKembali = new Date(item.tanggal_rencana_kembali)
      tanggalKembali.setHours(0, 0, 0, 0)

      return tanggalKembali >= today && tanggalKembali <= batas
    })
    .sort(
      (a, b) =>
        new Date(a.tanggal_rencana_kembali) -
        new Date(b.tanggal_rencana_kembali)
    )
})

const alatBermasalah = computed(() => {
  return alat.value.filter((item) => {
    return (
      item.kondisi === 'rusak_ringan' ||
      item.kondisi === 'rusak_berat' ||
      item.status === 'maintenance'
    )
  })
})

const aktivitasOperasional = computed(() => {
  return peminjaman.value
    .flatMap((item) => {
      return (item.riwayat || []).map((riwayat) => ({
        ...riwayat,
        kode_peminjaman: item.kode_peminjaman,
        peminjam: item.peminjam,
        alat: item.detail?.[0]?.alat,
      }))
    })
    .sort(
      (a, b) =>
        new Date(b.created_at) - new Date(a.created_at)
    )
})

const formatDate = (date) => {
  if (!date) {
    return '-'
  }

  return new Date(date).toLocaleDateString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  })
}

const formatDateTime = (date) => {
  if (!date) return '-'

  return new Date(date).toLocaleString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

const statusLabel = (status) => {
  const labels = {
    menunggu: 'Menunggu',
    disetujui: 'Disetujui',
    ditolak: 'Ditolak',
    aktif: 'Sedang Dipinjam',
    dikembalikan: 'Dikembalikan',
  }

  return labels[status] || status
}

const kondisiLabel = (kondisi) => {
  const labels = {
    baik: 'Baik',
    rusak_ringan: 'Rusak Ringan',
    rusak_berat: 'Rusak Berat',
  }

  return labels[kondisi] || kondisi
}

const relativeDate = (date) => {
  if (!date) {
    return '-'
  }

  const today = new Date()
  today.setHours(0, 0, 0, 0)

  const target = new Date(date)
  target.setHours(0, 0, 0, 0)

  const diff =
    Math.round((target - today) / (1000 * 60 * 60 * 24))

  if (diff === 0) {
    return 'Hari ini'
  }

  if (diff === 1) {
    return 'Besok'
  }

  if (diff === 2) {
    return '2 hari lagi'
  }

  if (diff === 3) {
    return '3 hari lagi'
  }

  return formatDate(date)
}

const itemsPerPage = 5

const alatBermasalahPage = ref(1)
const aktivitasPage = ref(1)

const totalHalamanAlat = computed(() =>
  Math.max(1, Math.ceil(alatBermasalah.value.length / itemsPerPage))
)

const totalHalamanAktivitas = computed(() =>
  Math.max(1, Math.ceil(aktivitasOperasional.value.length / itemsPerPage))
)

const paginatedAlatBermasalah = computed(() => {
  const start = (alatBermasalahPage.value - 1) * itemsPerPage
  return alatBermasalah.value.slice(start, start + itemsPerPage)
})

const paginatedAktivitas = computed(() => {
  const start = (aktivitasPage.value - 1) * itemsPerPage
  return aktivitasOperasional.value.slice(start, start + itemsPerPage)
})

const alatRangeStart = computed(() =>
  alatBermasalah.value.length === 0
    ? 0
    : (alatBermasalahPage.value - 1) * itemsPerPage + 1
)

const aktivitasRangeStart = computed(() =>
  aktivitasOperasional.value.length === 0
    ? 0
    : (aktivitasPage.value - 1) * itemsPerPage + 1
)

watch(alatBermasalah, () => {
  alatBermasalahPage.value = 1
})

watch(aktivitasOperasional, () => {
  aktivitasPage.value = 1
})

onMounted(() => {
  loadMonitoring()
})
</script>


<template>
  <div class="space-y-6">

    <!-- Hero -->
    <section
      class="page-reveal relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-[#171943] via-[#30266F] to-[#6546B8] px-6 py-7 text-white shadow-lg sm:px-8 sm:py-8"
      style="--stagger-index: 0"
    >
      <div class="pointer-events-none absolute -right-16 -top-28 h-72 w-72 rounded-full border-[35px] border-white/5"></div>
      <div class="pointer-events-none absolute -bottom-32 right-1/3 h-64 w-64 rounded-full bg-violet-400/10 blur-3xl"></div>

      <div class="relative flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
        <div class="max-w-2xl">
          <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-semibold text-violet-100">
            <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
            OPERATIONAL CENTER
          </div>

          <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">
            Monitoring Operasional
          </h1>

          <p class="mt-2 max-w-xl text-sm leading-relaxed text-violet-100/80">
            Pantau kondisi inventaris, aktivitas peminjaman, dan hal-hal yang membutuhkan perhatian Admin.
          </p>
        </div>

        <button
          type="button"
          :disabled="loading"
          @click="loadMonitoring"
          class="inline-flex w-full shrink-0 items-center justify-center gap-2 rounded-xl border border-white/20 bg-white/10 px-5 py-3 text-sm font-semibold text-white shadow-sm backdrop-blur transition hover:bg-white/20 disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto"
        >
          <svg
            xmlns="http://www.w3.org/2000/svg"
            class="h-4 w-4"
            :class="{ 'animate-spin': loading }"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="2"
          >
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h5M20 20v-5h-5" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M5.6 9A7 7 0 0 1 18 6l2 3M18.4 15A7 7 0 0 1 6 18l-2-3" />
          </svg>
          {{ loading ? 'Memuat...' : 'Refresh Data' }}
        </button>
      </div>

      <svg class="pointer-events-none absolute bottom-0 right-0 h-24 w-1/2 opacity-10" viewBox="0 0 500 100" fill="none">
        <path d="M0 80C100 20 180 120 280 60C370 10 420 20 500 0" stroke="white" stroke-width="2"/>
        <path d="M0 100C100 40 180 140 280 80C370 30 420 40 500 20" stroke="white" stroke-width="2"/>
      </svg>
    </section>

    <!-- Loading -->
    <div
      v-if="loading"
      class="page-reveal flex items-center gap-3 rounded-2xl border border-violet-100 bg-violet-50/80 px-5 py-4 text-sm text-violet-700"
      style="--stagger-index: 1"
    >
      <div class="h-5 w-5 animate-spin rounded-full border-2 border-violet-200 border-t-violet-600"></div>
      <span class="font-medium">Memuat data monitoring...</span>
    </div>

    <!-- Error -->
    <div
      v-if="errorMessage && !loading"
      class="flex flex-col gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 sm:flex-row sm:items-center sm:justify-between"
    >
      <div class="flex items-start gap-3">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-600">
          !
        </span>
        <div>
          <p class="text-sm font-semibold text-red-800">Gagal memuat monitoring</p>
          <p class="mt-1 text-sm text-red-700">{{ errorMessage }}</p>
        </div>
      </div>

      <button
        type="button"
        @click="loadMonitoring"
        class="shrink-0 rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-red-700"
      >
        Coba Lagi
      </button>
    </div>

    <!-- Statistik -->
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">

      <div class="page-reveal group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md"
        style="--stagger-index: 2"
      >
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-slate-500">Sedang Dipinjam</p>
            <p class="mt-3 text-3xl font-bold text-violet-700">{{ peminjamanAktif.length }}</p>
          </div>
          <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <rect x="3" y="5" width="18" height="14" rx="2"/>
              <path d="M7 9h10M7 13h6"/>
            </svg>
          </div>
        </div>
        <div class="mt-4 h-1 rounded-full bg-violet-100">
          <div class="h-1 w-full rounded-full bg-violet-500"></div>
        </div>
        <p class="mt-3 text-xs text-slate-400">Peminjaman yang sedang berlangsung</p>
      </div>

      <div class="page-reveal group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md"
        style="--stagger-index: 3"
      >
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-slate-500">Menunggu Persetujuan</p>
            <p class="mt-3 text-3xl font-bold text-amber-600">{{ peminjamanMenunggu.length }}</p>
          </div>
          <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="9"/>
              <path d="M12 7v5l3 2"/>
            </svg>
          </div>
        </div>
        <div class="mt-4 h-1 rounded-full bg-amber-100">
          <div class="h-1 w-full rounded-full bg-amber-500"></div>
        </div>
        <p class="mt-3 text-xs text-slate-400">Peminjaman yang belum diproses</p>
      </div>

      <div class="page-reveal group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md"
        style="--stagger-index: 4"
      >
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-slate-500">Terlambat</p>
            <p class="mt-3 text-3xl font-bold text-red-600">{{ peminjamanTerlambat.length }}</p>
          </div>
          <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-red-50 text-red-600">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M12 3 2.8 19h18.4L12 3Z"/>
              <path d="M12 9v4m0 3h.01"/>
            </svg>
          </div>
        </div>
        <div class="mt-4 h-1 rounded-full bg-red-100">
          <div class="h-1 w-full rounded-full bg-red-500"></div>
        </div>
        <p class="mt-3 text-xs text-slate-400">Melewati tanggal rencana kembali</p>
      </div>

      <div class="page-reveal group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-md"
        style="--stagger-index: 5"
      >
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-slate-500">Alat Bermasalah</p>
            <p class="mt-3 text-3xl font-bold text-orange-600">{{ alatBermasalah.length }}</p>
          </div>
          <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-orange-50 text-orange-600">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M12 3 2.8 19h18.4L12 3Z"/>
              <path d="M12 9v4m0 3h.01"/>
            </svg>
          </div>
        </div>
        <div class="mt-4 h-1 rounded-full bg-orange-100">
          <div class="h-1 w-full rounded-full bg-orange-500"></div>
        </div>
        <p class="mt-3 text-xs text-slate-400">Rusak atau dalam maintenance</p>
      </div>

    </section>

    <!-- Perlu Perhatian -->
    <section class="page-reveal overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" style="--stagger-index: 6">
      <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
          <div class="flex flex-wrap items-center gap-2">
            <span class="h-2 w-2 rounded-full bg-orange-500"></span>
            <h2 class="text-base font-bold text-slate-800">Perlu Perhatian</h2>
          </div>
          <p class="mt-1 text-sm text-slate-500">Hal-hal yang membutuhkan tindakan Admin.</p>
        </div>
        <span class="w-fit rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700">
          {{ peminjamanTerlambat.length + peminjamanMenunggu.length + alatBermasalah.length }} perhatian
        </span>
      </div>

      <div class="divide-y divide-slate-100">

        <div v-if="peminjamanTerlambat.length > 0" class="flex flex-col gap-3 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
          <div class="flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600">
              !
            </div>
            <div>
              <p class="text-sm font-semibold text-slate-800">{{ peminjamanTerlambat.length }} peminjaman terlambat</p>
              <p class="mt-1 text-sm text-slate-500">Ada peminjaman yang melewati tanggal rencana kembali.</p>
            </div>
          </div>
          <span class="w-fit rounded-full bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700">Perlu tindakan</span>
        </div>

        <div v-if="peminjamanMenunggu.length > 0" class="flex flex-col gap-3 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
          <div class="flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">◷</div>
            <div>
              <p class="text-sm font-semibold text-slate-800">{{ peminjamanMenunggu.length }} peminjaman menunggu persetujuan</p>
              <p class="mt-1 text-sm text-slate-500">Peminjaman baru yang belum diproses oleh Admin.</p>
            </div>
          </div>
          <span class="w-fit rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700">Menunggu</span>
        </div>

        <div v-if="alatBermasalah.length > 0" class="flex flex-col gap-3 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
          <div class="flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-orange-50 text-orange-600">⚠</div>
            <div>
              <p class="text-sm font-semibold text-slate-800">{{ alatBermasalah.length }} alat membutuhkan perhatian</p>
              <p class="mt-1 text-sm text-slate-500">Alat dengan kondisi rusak atau sedang maintenance.</p>
            </div>
          </div>
          <span class="w-fit rounded-full bg-orange-50 px-3 py-1.5 text-xs font-semibold text-orange-700">Perlu perhatian</span>
        </div>

        <div
          v-if="peminjamanTerlambat.length === 0 && peminjamanMenunggu.length === 0 && alatBermasalah.length === 0"
          class="px-5 py-10 text-center sm:px-6"
        >
          <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6"/>
            </svg>
          </div>
          <p class="mt-3 text-sm font-semibold text-slate-700">Semua kondisi terlihat aman</p>
          <p class="mt-1 text-xs text-slate-400">Tidak ada hal yang membutuhkan perhatian saat ini.</p>
        </div>

      </div>
    </section>

    <!-- Peminjaman Aktif -->
    <section class="page-reveal overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" style="--stagger-index: 7">
      <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
          <h2 class="text-base font-bold text-slate-800">Peminjaman Aktif</h2>
          <p class="mt-1 text-sm text-slate-500">Alat yang sedang digunakan saat ini.</p>
        </div>
        <span class="w-fit rounded-full bg-violet-50 px-3 py-1.5 text-xs font-semibold text-violet-700">
          {{ peminjamanAktif.length }} aktif
        </span>
      </div>

      <div v-if="peminjamanAktif.length > 0" class="overflow-x-auto">
        <table class="min-w-[850px] w-full text-left">
          <thead class="bg-slate-50">
            <tr>
              <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-500">Peminjaman</th>
              <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-500">Peminjam</th>
              <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-500">Alat</th>
              <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-500">Tanggal Pinjam</th>
              <th class="px-6 py-4 text-[11px] font-bold uppercase tracking-wider text-slate-500">Rencana Kembali</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="item in peminjamanAktif" :key="item.id" class="transition hover:bg-violet-50/30">
              <td class="px-6 py-4">
                <p class="text-sm font-bold text-slate-800">{{ item.kode_peminjaman }}</p>
                <span class="mt-1 inline-flex rounded-full bg-violet-50 px-2 py-0.5 text-[10px] font-semibold text-violet-700">Aktif</span>
              </td>
              <td class="px-6 py-4">
                <p class="text-sm font-semibold text-slate-700">{{ item.peminjam?.name || '-' }}</p>
                <p class="mt-1 text-xs text-slate-400">{{ item.peminjam?.no_induk || '-' }}</p>
              </td>
              <td class="px-6 py-4">
                <p class="text-sm font-medium text-slate-700">{{ item.detail?.[0]?.alat?.nama_alat || '-' }}</p>
                <p class="mt-1 text-xs text-slate-400">{{ item.detail?.[0]?.alat?.kode_alat || '-' }}</p>
              </td>
              <td class="px-6 py-4 text-sm text-slate-600">{{ formatDate(item.tanggal_pinjam) }}</td>
              <td class="px-6 py-4">
                <p class="text-sm font-semibold text-slate-700">{{ formatDate(item.tanggal_rencana_kembali) }}</p>
                <p
                  class="mt-1 text-xs font-medium"
                  :class="peminjamanTerlambat.some(t => t.id === item.id) ? 'text-red-600' : 'text-slate-400'"
                >
                  {{ peminjamanTerlambat.some(t => t.id === item.id) ? 'Terlambat' : relativeDate(item.tanggal_rencana_kembali) }}
                </p>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-else class="px-6 py-12 text-center">
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-violet-50 text-violet-500">
          <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <rect x="3" y="5" width="18" height="14" rx="2"/>
            <path d="M7 9h10M7 13h6"/>
          </svg>
        </div>
        <p class="mt-3 text-sm font-semibold text-slate-700">Tidak ada peminjaman aktif</p>
        <p class="mt-1 text-xs text-slate-400">Belum ada alat yang sedang dipinjam.</p>
      </div>
    </section>

    <!-- Jatuh Tempo -->
    <section class="page-reveal overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" style="--stagger-index: 8">
      <div class="border-b border-slate-100 px-5 py-5 sm:px-6">
        <div class="flex w-full items-center justify-between gap-2 sm:w-auto sm:justify-start">
          <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-50 text-blue-600">◷</div>
          <div>
            <h2 class="text-base font-bold text-slate-800">Jatuh Tempo</h2>
            <p class="mt-1 text-sm text-slate-500">Peminjaman yang akan jatuh tempo dalam 3 hari ke depan.</p>
          </div>
        </div>
      </div>

      <div v-if="peminjamanJatuhTempo.length > 0" class="divide-y divide-slate-100">
        <div
          v-for="item in peminjamanJatuhTempo"
          :key="item.id"
          class="flex flex-col gap-4 px-5 py-5 transition hover:bg-blue-50/30 sm:flex-row sm:items-center sm:px-6"
        >
          <div class="w-full shrink-0 rounded-xl border border-blue-100 bg-blue-50 px-4 py-3 sm:w-32">
            <p class="text-xs font-semibold text-blue-600">{{ relativeDate(item.tanggal_rencana_kembali) }}</p>
            <p class="mt-1 text-sm font-bold text-blue-900">{{ formatDate(item.tanggal_rencana_kembali) }}</p>
          </div>

          <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
              <p class="text-sm font-bold text-slate-800">{{ item.kode_peminjaman }}</p>
              <span class="rounded-full bg-violet-50 px-2.5 py-1 text-[10px] font-semibold text-violet-700">Aktif</span>
            </div>
            <p class="mt-1 text-sm text-slate-600">{{ item.peminjam?.name || '-' }}</p>
            <p class="mt-1 text-xs text-slate-400">
              {{ item.detail?.[0]?.alat?.nama_alat || '-' }} · {{ item.detail?.[0]?.alat?.kode_alat || '-' }}
            </p>
          </div>
        </div>
      </div>

      <div v-else class="px-6 py-12 text-center">
        <p class="text-sm font-semibold text-slate-700">Tidak ada peminjaman yang jatuh tempo</p>
        <p class="mt-1 text-xs text-slate-400">Belum ada pengembalian yang perlu diperhatikan dalam 3 hari ke depan.</p>
      </div>
    </section>

    <!-- Alat Bermasalah -->
    <section class="page-reveal overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" style="--stagger-index: 9">
      <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
          <h2 class="text-base font-bold text-slate-800">Alat Bermasalah</h2>
          <p class="mt-1 text-sm text-slate-500">Inventaris dengan kondisi rusak atau sedang maintenance.</p>
        </div>
        <span class="w-fit rounded-full bg-orange-50 px-3 py-1.5 text-xs font-semibold text-orange-700">
          {{ alatBermasalah.length }} alat
        </span>
      </div>

      <div v-if="alatBermasalah.length > 0" class="divide-y divide-slate-100">
        <div
          v-for="item in paginatedAlatBermasalah"
          :key="item.id"
          class="flex flex-col gap-4 px-5 py-5 transition hover:bg-orange-50/30 sm:flex-row sm:items-center sm:justify-between sm:px-6"
        >
          <div class="flex min-w-0 items-start gap-3">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-orange-50 text-orange-600">
              ⚠
            </div>
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <p class="text-sm font-bold text-slate-800">{{ item.nama_alat }}</p>
                <span class="rounded-md bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-600">{{ item.kode_alat }}</span>
              </div>
              <p class="mt-1 text-xs text-slate-500">
                {{ item.kategori?.nama_kategori || 'Tanpa kategori' }} · {{ item.lokasi || 'Lokasi belum diatur' }}
              </p>
            </div>
          </div>

          <div class="flex shrink-0 flex-wrap items-center gap-2">
            <span
              v-if="item.kondisi"
              class="rounded-full px-3 py-1.5 text-xs font-semibold"
              :class="{
                'bg-amber-50 text-amber-700': item.kondisi === 'rusak_ringan',
                'bg-red-50 text-red-700': item.kondisi === 'rusak_berat',
                'bg-emerald-50 text-emerald-700': item.kondisi === 'baik',
              }"
            >
              {{ kondisiLabel(item.kondisi) }}
            </span>

            <span v-if="item.status === 'maintenance'" class="rounded-full bg-violet-50 px-3 py-1.5 text-xs font-semibold text-violet-700">
              Maintenance
            </span>
          </div>
        </div>
      </div>

      <div v-else class="px-6 py-12 text-center">
        <p class="text-sm font-semibold text-slate-700">Tidak ada alat bermasalah</p>
        <p class="mt-1 text-xs text-slate-400">Semua inventaris dalam kondisi normal.</p>
      </div>

      <div
        v-if="alatBermasalah.length > 0"
        class="flex flex-col gap-3 border-t border-slate-100 bg-slate-50/50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
      >
        <p class="text-xs text-slate-500">
          Menampilkan
          <span class="font-semibold text-slate-700">
            {{ alatRangeStart }}–{{ Math.min(alatBermasalahPage * itemsPerPage, alatBermasalah.length) }}
          </span>
          dari
          <span class="font-semibold text-slate-700">{{ alatBermasalah.length }}</span>
          alat
        </p>

        <div class="flex w-full items-center justify-between gap-2 sm:w-auto sm:justify-start">
          <button
            type="button"
            @click="alatBermasalahPage--"
            :disabled="alatBermasalahPage === 1"
            class="flex-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-center text-xs font-medium text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40 sm:flex-none"
          >
            Sebelumnya
          </button>

          <span class="whitespace-nowrap text-xs font-semibold text-slate-600">
            {{ alatBermasalahPage }} / {{ totalHalamanAlat }}
          </span>

          <button
            type="button"
            @click="alatBermasalahPage++"
            :disabled="alatBermasalahPage >= totalHalamanAlat"
            class="flex-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-center text-xs font-medium text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40 sm:flex-none"
          >
            Berikutnya
          </button>
        </div>
      </div>
    </section>

    <!-- Aktivitas Operasional -->
    <section class="page-reveal overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" style="--stagger-index: 10">
      <div class="border-b border-slate-100 px-5 py-5 sm:px-6">
        <div class="flex items-center gap-3">
          <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="9"/>
              <path d="M12 7v5l3 2"/>
            </svg>
          </div>
          <div>
            <h2 class="text-base font-bold text-slate-800">Aktivitas Operasional</h2>
            <p class="mt-1 text-sm text-slate-500">Riwayat aktivitas terbaru pada proses peminjaman.</p>
          </div>
        </div>
      </div>

      <div v-if="aktivitasOperasional.length > 0" class="divide-y divide-slate-100">
        <div
          v-for="aktivitas in paginatedAktivitas"
          :key="aktivitas.id"
          class="flex gap-4 px-5 py-5 transition hover:bg-slate-50 sm:px-6"
        >
          <div class="relative flex shrink-0 flex-col items-center">
            <div class="flex h-10 w-10 items-center justify-center rounded-full border-4 border-indigo-50 bg-indigo-100 text-indigo-700">
              <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 8v4l3 2"/>
                <circle cx="12" cy="12" r="9"/>
              </svg>
            </div>
          </div>

          <div class="min-w-0 flex-1">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
              <div class="min-w-0">
                <p class="text-sm font-semibold text-slate-800">{{ aktivitas.keterangan }}</p>
                <p class="mt-1 text-sm text-slate-500">
                  {{ aktivitas.kode_peminjaman }}
                  <span v-if="aktivitas.alat?.nama_alat"> · {{ aktivitas.alat.nama_alat }}</span>
                </p>
              </div>
              <span class="text-xs text-slate-400 sm:shrink-0">{{ formatDateTime(aktivitas.created_at) }}</span>
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
              <span class="rounded-lg bg-slate-100 px-2.5 py-1.5 font-medium text-slate-600">
                Oleh: {{ aktivitas.pengguna?.name || '-' }}
              </span>

              <template v-if="aktivitas.status_ke">
                <span class="text-slate-400">{{ statusLabel(aktivitas.status_dari) || '—' }}</span>
                <span class="text-slate-400">→</span>
                <span class="rounded-lg bg-blue-50 px-2.5 py-1.5 font-semibold text-blue-700">
                  {{ statusLabel(aktivitas.status_ke) }}
                </span>
              </template>
            </div>
          </div>
        </div>
      </div>

      <div v-else class="px-6 py-12 text-center">
        <p class="text-sm font-semibold text-slate-700">Belum ada aktivitas operasional</p>
        <p class="mt-1 text-xs text-slate-400">Riwayat aktivitas akan muncul di sini.</p>
      </div>

      <div
        v-if="aktivitasOperasional.length > 0"
        class="flex flex-col gap-3 border-t border-slate-100 bg-slate-50/50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
      >
        <p class="text-xs text-slate-500">
          Menampilkan
          <span class="font-semibold text-slate-700">
            {{ aktivitasRangeStart }}–{{ Math.min(aktivitasPage * itemsPerPage, aktivitasOperasional.length) }}
          </span>
          dari
          <span class="font-semibold text-slate-700">{{ aktivitasOperasional.length }}</span>
          aktivitas
        </p>

        <div class="flex w-full items-center justify-between gap-2 sm:w-auto sm:justify-start">
          <button
            type="button"
            @click="aktivitasPage--"
            :disabled="aktivitasPage === 1"
            class="flex-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-center text-xs font-medium text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40 sm:flex-none"
          >
            Sebelumnya
          </button>

          <span class="whitespace-nowrap text-xs font-semibold text-slate-600">
            {{ aktivitasPage }} / {{ totalHalamanAktivitas }}
          </span>

          <button
            type="button"
            @click="aktivitasPage++"
            :disabled="aktivitasPage >= totalHalamanAktivitas"
            class="flex-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-center text-xs font-medium text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40 sm:flex-none"
          >
            Berikutnya
          </button>
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
.page-reveal {
  opacity: 0;
  animation: pageFadeUp 0.55s ease-out both;
  animation-delay: calc(var(--stagger-index, 0) * 90ms);
}

@keyframes pageFadeUp {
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
  .page-reveal {
    opacity: 1;
    animation: none;
    transform: none;
  }
}
</style>