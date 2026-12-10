<script setup>
import { computed, onMounted, onBeforeUnmount, ref, watch } from 'vue'
import api from '../services/api'
import auth from '../services/auth'

const peminjaman = ref([])
const loading = ref(false)
const errorMessage = ref('')

const hasPermission = (permission) => {
  const user = auth.getUser()

  return user?.permissions?.includes(permission) || false
}

const search = ref('')
const filterStatus = ref('')

const showDetailModal = ref(false)
const selectedPeminjaman = ref(null)

const approving = ref(false)
const handingOver = ref(false)
const rejecting = ref(false)

const showCreateModal = ref(false)
const saving = ref(false)

const alatTersedia = ref([])
const loadingAlatTersedia = ref(false)

const showReturnModal = ref(false)
const selectedReturnPeminjaman = ref(null)

// Kunci scroll halaman ketika salah satu modal terbuka
watch(
  [showDetailModal, showCreateModal, showReturnModal],
  ([detail, create, returning]) => {
    const modalTerbuka = detail || create || returning

    document.body.style.overflow = modalTerbuka ? 'hidden' : ''
  }
)

// Pulihkan scroll ketika halaman ditinggalkan
onBeforeUnmount(() => {
  document.body.style.overflow = ''
})

const returnDetails = ref([])
const returning = ref(false)

const form = ref({
  tanggal_pinjam: '',
  tanggal_rencana_kembali: '',
  alat_id: '',
  catatan: '',
})


const getErrorMessage = (error, fallback = 'Terjadi kesalahan.') => {
  const status = error.response?.status
  const data = error.response?.data

  if (!error.response) {
    return 'Tidak dapat terhubung ke server. Periksa koneksi internet atau server API.'
  }

  if (status === 422) {
    if (data?.errors) {
      return Object.values(data.errors)
        .flat()
        .join(' ')
    }

    return data?.message || 'Data yang dikirim tidak valid.'
  }

  if (status === 403) {
    return data?.message || 'Anda tidak memiliki izin untuk melakukan tindakan ini.'
  }

  if (status === 404) {
    return data?.message || 'Data atau halaman yang diminta tidak ditemukan.'
  }

  if (status >= 500) {
    return 'Terjadi kesalahan pada server. Silakan coba beberapa saat lagi.'
  }

  return data?.message || fallback
}

const loadPeminjaman = async () => {
  loading.value = true
  errorMessage.value = ''

  try {
    const response = await api.get('/peminjaman')
    peminjaman.value = response.data.data
  } catch (error) {
    console.error('Gagal mengambil data peminjaman:', error)
    errorMessage.value = getErrorMessage(
      error,
      'Gagal mengambil data peminjaman.'
    )
  } finally {
    loading.value = false
  }
}

const filteredPeminjaman = computed(() => {
  const keyword = search.value.trim().toLowerCase()

  return peminjaman.value.filter((item) => {
    const cocokSearch =
        !keyword ||
        item.detail?.some((detail) =>
            detail.alat?.nama_alat?.toLowerCase().includes(keyword) ||
            detail.alat?.kode_alat?.toLowerCase().includes(keyword)
        ) ||
        item.peminjam?.name?.toLowerCase().includes(keyword)

    const cocokStatus =
      !filterStatus.value ||
      item.status === filterStatus.value

    return cocokSearch && cocokStatus
  })
})

const itemsPerPage = 10
const currentPage = ref(1)

const totalPages = computed(() =>
  Math.max(1, Math.ceil(filteredPeminjaman.value.length / itemsPerPage))
)

const paginatedPeminjaman = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage

  return filteredPeminjaman.value.slice(
    start,
    start + itemsPerPage
  )
})

const rangeStart = computed(() =>
  filteredPeminjaman.value.length
    ? (currentPage.value - 1) * itemsPerPage + 1
    : 0
)

const rangeEnd = computed(() =>
  Math.min(
    currentPage.value * itemsPerPage,
    filteredPeminjaman.value.length
  )
)

// Kembali ke halaman pertama ketika data atau filter berubah
watch(filteredPeminjaman, () => {
  currentPage.value = 1
})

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

const statusClass = (status) => {
  const classes = {
    menunggu: 'bg-amber-50 text-amber-700',
    disetujui: 'bg-blue-50 text-blue-700',
    ditolak: 'bg-red-50 text-red-700',
    aktif: 'bg-violet-50 text-violet-700',
    dikembalikan: 'bg-emerald-50 text-emerald-700',
  }

  return classes[status] || 'bg-slate-100 text-slate-600'
}

const kondisiLabel = (kondisi) => {
  const labels = {
    baik: 'Baik',
    rusak_ringan: 'Rusak Ringan',
    rusak_berat: 'Rusak Berat',
  }

  return labels[kondisi] || kondisi || '-'
}

const kondisiClass = (kondisi) => {
  const classes = {
    baik: 'bg-emerald-50 text-emerald-700',
    rusak_ringan: 'bg-amber-50 text-amber-700',
    rusak_berat: 'bg-red-50 text-red-700',
  }

  return classes[kondisi] || 'bg-slate-100 text-slate-600'
}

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

const loadAlatTersedia = async () => {
  loadingAlatTersedia.value = true

  try {
    const response = await api.get('/alat')

    alatTersedia.value = response.data.data.filter(
      (item) => item.status === 'tersedia' && item.kondisi === 'baik'
    )
  } catch (error) {
    console.error('Gagal mengambil alat tersedia:', error)
    errorMessage.value = getErrorMessage(
      error,
      'Gagal mengambil data alat tersedia.'
    )
  } finally {
    loadingAlatTersedia.value = false
  }
}

const openCreateModal = () => {
  if (!hasPermission('peminjaman.create')) return

  errorMessage.value = ''

  form.value = {
    tanggal_pinjam: '',
    tanggal_rencana_kembali: '',
    alat_id: '',
    catatan: '',
  }

  alatTersedia.value = []

  // Buka modal terlebih dahulu
  showCreateModal.value = true

  // Ambil data alat setelah modal terbuka
  loadAlatTersedia()
}

const closeCreateModal = () => {
  showCreateModal.value = false
}

const savePeminjaman = async () => {
  if (!hasPermission('peminjaman.create')) return
  errorMessage.value = ''

  if (!form.value.tanggal_pinjam) {
    errorMessage.value = 'Tanggal pinjam wajib diisi.'
    return
  }

  if (!form.value.tanggal_rencana_kembali) {
    errorMessage.value = 'Tanggal rencana kembali wajib diisi.'
    return
  }

  if (!form.value.alat_id) {
    errorMessage.value = 'Alat wajib dipilih.'
    return
  }

  saving.value = true

  try {
    const user = auth.getUser()

    if (!user?.user?.id) {
    errorMessage.value = 'Data user aktif tidak ditemukan.'
    return
    }

    await api.post('/peminjaman', {
    user_id: user.user.id,
    tanggal_pinjam: form.value.tanggal_pinjam,
    tanggal_rencana_kembali: form.value.tanggal_rencana_kembali,
    catatan: form.value.catatan.trim() || null,
    alat_id: [Number(form.value.alat_id)],
    })

    closeCreateModal()
    await loadPeminjaman()
  } catch (error) {
    console.error('Gagal membuat peminjaman:', error)
    errorMessage.value = getErrorMessage(
      error,
      'Gagal membuat peminjaman.'
    )
  } finally {
    saving.value = false
  }
}

const openDetailModal = (item) => {
  if (!hasPermission('peminjaman.view')) return
  selectedPeminjaman.value = item
  showDetailModal.value = true
}

const closeDetailModal = () => {
  showDetailModal.value = false
  selectedPeminjaman.value = null
}

const approvePeminjaman = async (item) => {
  if (!hasPermission('peminjaman.approve') || approving.value) return

  const confirmed = window.confirm(
    `Apakah Anda yakin ingin menyetujui peminjaman ${item.kode_peminjaman}?`
  )

  if (!confirmed) return

  errorMessage.value = ''
  approving.value = true

  try {
    await api.post(`/peminjaman/${item.id}/setujui`)

    closeDetailModal()
    await loadPeminjaman()
  } catch (error) {
    console.error('Gagal menyetujui peminjaman:', error)
    errorMessage.value = getErrorMessage(
      error,
      'Gagal menyetujui peminjaman.'
    )
  } finally {
    approving.value = false
  }
}

const serahTerimaPeminjaman = async (item) => {
  if (!hasPermission('peminjaman.serah_terima') || handingOver.value) return

  const confirmed = window.confirm(
    `Apakah Anda yakin ingin melakukan serah terima ${item.kode_peminjaman}?`
  )

  if (!confirmed) return

  const user = auth.getUser()

  if (!user?.user?.id) {
    errorMessage.value = 'Data user aktif tidak ditemukan.'
    return
  }

  errorMessage.value = ''
  handingOver.value = true

  try {
    await api.post(`/peminjaman/${item.id}/serah-terima`, {
      oleh: user.user.id,
    })

    closeDetailModal()
    await loadPeminjaman()
  } catch (error) {
    console.error('Gagal melakukan serah terima:', error)
    errorMessage.value = getErrorMessage(
      error,
      'Gagal melakukan serah terima.'
    )
  } finally {
    handingOver.value = false
  }
}

const rejectPeminjaman = async (item) => {
  if (!hasPermission('peminjaman.reject') || rejecting.value) return

  const alasan = window.prompt(
    `Masukkan alasan penolakan untuk ${item.kode_peminjaman}:`
  )

  if (!alasan || !alasan.trim()) return

  errorMessage.value = ''
  rejecting.value = true

  try {
    await api.post(`/peminjaman/${item.id}/tolak`, {
      alasan_ditolak: alasan.trim(),
    })

    closeDetailModal()
    await loadPeminjaman()
  } catch (error) {
    console.error('Gagal menolak peminjaman:', error)
    errorMessage.value = getErrorMessage(
      error,
      'Gagal menolak peminjaman.'
    )
  } finally {
    rejecting.value = false
  }
}


const openReturnModal = (item) => {
  if (!hasPermission('peminjaman.pengembalian')) return
  selectedReturnPeminjaman.value = item

  returnDetails.value = item.detail?.map((itemDetail) => ({
    detail_id: itemDetail.id,
    nama_alat: itemDetail.alat?.nama_alat || '-',
    kode_alat: itemDetail.alat?.kode_alat || '-',
    kondisi_saat_kembali:
      itemDetail.kondisi_saat_pinjam || 'baik',
    catatan: '',
  })) || []

  showReturnModal.value = true
}

const closeReturnModal = () => {
  showReturnModal.value = false
  selectedReturnPeminjaman.value = null
  returnDetails.value = []
}

const kembalikanPeminjaman = async () => {
  if (!hasPermission('peminjaman.pengembalian') || returning.value) return

  if (!selectedReturnPeminjaman.value) {
    return
  }

  if (returnDetails.value.length === 0) {
    errorMessage.value = 'Tidak ada alat yang dapat dikembalikan.'
    return
  }

  errorMessage.value = ''
  returning.value = true

  try {
    const user = auth.getUser()

    if (!user?.user?.id) {
      errorMessage.value = 'Data user aktif tidak ditemukan.'
      return
    }

    await api.post(
      `/peminjaman/${selectedReturnPeminjaman.value.id}/pengembalian`,
      {
        oleh: user.user.id,
        detail: returnDetails.value.map((item) => ({
          detail_id: item.detail_id,
          kondisi_saat_kembali: item.kondisi_saat_kembali,
          catatan: item.catatan?.trim() || null,
        })),
      }
    )

    closeReturnModal()
    closeDetailModal()

    await loadPeminjaman()
  } catch (error) {
    console.error('Gagal melakukan pengembalian:', error)
    errorMessage.value = getErrorMessage(
      error,
      'Gagal melakukan pengembalian.'
    )
  } finally {
    returning.value = false
  }
}

onMounted(() => {
  loadPeminjaman()
})
</script>

<template>
  <div class="min-w-0">
    <div class="space-y-6">

    <!-- Hero Header -->
    <section
      class="page-reveal relative isolate overflow-hidden rounded-2xl bg-gradient-to-br from-slate-950 via-indigo-950 to-violet-800 px-6 py-7 shadow-lg sm:px-8"
      :style="{ '--stagger-index': 0 }"
    >
      <div class="pointer-events-none absolute -right-16 -top-24 h-64 w-64 rounded-full bg-violet-400/20 blur-3xl"></div>
      <div class="pointer-events-none absolute -bottom-28 right-1/3 h-56 w-56 rounded-full bg-blue-400/20 blur-3xl"></div>

      <svg class="pointer-events-none absolute bottom-0 right-0 h-full w-2/3 opacity-20" viewBox="0 0 600 220" fill="none" preserveAspectRatio="none">
        <path d="M0 160C120 100 190 210 310 145C430 80 500 110 600 30V220H0V160Z" fill="white"/>
        <path d="M0 190C130 130 210 220 350 160C470 110 530 140 600 80" stroke="white" stroke-width="2"/>
      </svg>

      <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-medium text-violet-100 backdrop-blur">
            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
            Manajemen Transaksi
          </div>

          <h1 class="text-2xl font-bold tracking-tight text-white sm:text-3xl">
            Peminjaman
          </h1>

          <p class="mt-2 max-w-xl text-sm leading-6 text-indigo-100/80">
            Kelola pengajuan, persetujuan, serah terima, dan pengembalian alat dalam satu tempat.
          </p>
        </div>

        <button
          v-if="hasPermission('peminjaman.create')"
          type="button"
          class="inline-flex w-full shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-indigo-700 shadow-lg shadow-indigo-950/20 transition duration-200 hover:-translate-y-0.5 hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-white/70 focus:ring-offset-2 focus:ring-offset-indigo-900 sm:w-auto"
          @click="openCreateModal"
        >
          <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <path d="M12 5v14M5 12h14" stroke-linecap="round"/>
          </svg>
          Tambah Peminjaman
        </button>
      </div>

      <div class="relative mt-7 flex flex-wrap items-center gap-x-6 gap-y-2 border-t border-white/15 pt-4 text-xs text-indigo-100/80">
        <span class="inline-flex items-center gap-2">
          <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <rect x="3" y="4" width="18" height="17" rx="2"/>
            <path d="M16 2v4M8 2v4M3 10h18"/>
          </svg>
          {{ peminjaman.length }} transaksi tercatat
        </span>
        <span class="inline-flex items-center gap-2">
          <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <path d="M12 8v4l3 2"/>
            <circle cx="12" cy="12" r="9"/>
          </svg>
          Monitoring status peminjaman
        </span>
      </div>
    </section>

    <!-- Error Message -->
    <div
      v-if="errorMessage"
      class="page-reveal flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3.5 text-sm text-red-700"
      :style="{ '--stagger-index': 1 }"
    >
      <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <circle cx="12" cy="12" r="9"/>
        <path d="M12 8v5M12 16h.01" stroke-linecap="round"/>
      </svg>
      <div>
        <p class="font-semibold">Terjadi kendala</p>
        <p class="mt-0.5">{{ errorMessage }}</p>
      </div>
    </div>

    <!-- Summary Cards -->
    <section>
      <div class="mb-4 flex items-center justify-between">
        <div>
          <h2 class="text-base font-bold text-slate-800">Ringkasan Peminjaman</h2>
          <p class="mt-1 text-xs text-slate-500">Ikhtisar status seluruh transaksi.</p>
        </div>
      </div>

      <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <!-- Total -->
        <div
          class="page-reveal group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-md"
          :style="{ '--stagger-index': 2 }"
        >
          <div class="absolute -right-5 -top-5 h-24 w-24 rounded-full bg-indigo-50 transition group-hover:scale-125"></div>
          <div class="relative flex items-start justify-between">
            <div>
              <p class="text-sm font-medium text-slate-500">Total Peminjaman</p>
              <p class="mt-3 text-3xl font-bold tracking-tight text-slate-800">
                {{ peminjaman.length }}
              </p>
              <p class="mt-2 text-xs text-slate-400">Seluruh transaksi</p>
            </div>
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-100 text-indigo-600">
              <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M8 6h13M8 12h13M8 18h13"/>
                <path d="M3 6h.01M3 12h.01M3 18h.01" stroke-width="3" stroke-linecap="round"/>
              </svg>
            </div>
          </div>
          <div class="absolute bottom-0 left-0 h-1 w-full bg-indigo-500"></div>
        </div>

        <!-- Menunggu -->
        <div
          class="page-reveal group relative overflow-hidden rounded-2xl border border-amber-100 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-md"
          :style="{ '--stagger-index': 3 }"
        >
          <div class="absolute -right-5 -top-5 h-24 w-24 rounded-full bg-amber-50 transition group-hover:scale-125"></div>
          <div class="relative flex items-start justify-between">
            <div>
              <p class="text-sm font-medium text-slate-500">Menunggu</p>
              <p class="mt-3 text-3xl font-bold tracking-tight text-amber-600">
                {{ peminjaman.filter(item => item.status === 'menunggu').length }}
              </p>
              <p class="mt-2 text-xs text-slate-400">Menanti persetujuan</p>
            </div>
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-100 text-amber-600">
              <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 7v5l3 2" stroke-linecap="round"/>
              </svg>
            </div>
          </div>
          <div class="absolute bottom-0 left-0 h-1 w-full bg-amber-400"></div>
        </div>

        <!-- Aktif -->
        <div
          class="page-reveal group relative overflow-hidden rounded-2xl border border-violet-100 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-md"
          :style="{ '--stagger-index': 4 }"
        >
          <div class="absolute -right-5 -top-5 h-24 w-24 rounded-full bg-violet-50 transition group-hover:scale-125"></div>
          <div class="relative flex items-start justify-between">
            <div>
              <p class="text-sm font-medium text-slate-500">Sedang Dipinjam</p>
              <p class="mt-3 text-3xl font-bold tracking-tight text-violet-600">
                {{ peminjaman.filter(item => item.status === 'aktif').length }}
              </p>
              <p class="mt-2 text-xs text-slate-400">Transaksi masih aktif</p>
            </div>
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-100 text-violet-600">
              <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5v-9Z"/>
                <path d="m4.5 7.5 7.5 4 7.5-4M12 12v9M8 5.2l8 4.5"/>
              </svg>
            </div>
          </div>
          <div class="absolute bottom-0 left-0 h-1 w-full bg-violet-500"></div>
        </div>

        <!-- Dikembalikan -->
        <div
          class="page-reveal group relative overflow-hidden rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-md"
          :style="{ '--stagger-index': 5 }"
        >
          <div class="absolute -right-5 -top-5 h-24 w-24 rounded-full bg-emerald-50 transition group-hover:scale-125"></div>
          <div class="relative flex items-start justify-between">
            <div>
              <p class="text-sm font-medium text-slate-500">Dikembalikan</p>
              <p class="mt-3 text-3xl font-bold tracking-tight text-emerald-600">
                {{ peminjaman.filter(item => item.status === 'dikembalikan').length }}
              </p>
              <p class="mt-2 text-xs text-slate-400">Transaksi selesai</p>
            </div>
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">
              <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path d="m5 12 4 4L19 6" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="12" cy="12" r="9"/>
              </svg>
            </div>
          </div>
          <div class="absolute bottom-0 left-0 h-1 w-full bg-emerald-500"></div>
        </div>
      </div>
    </section>

    <!-- Filter & Search -->
    <section
      class="page-reveal rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6"
      :style="{ '--stagger-index': 6 }"
    >
      <div class="mb-5 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h2 class="text-base font-bold text-slate-800">Daftar Transaksi</h2>
          <p class="mt-1 text-xs text-slate-500">Cari dan filter data peminjaman.</p>
        </div>

        <span class="w-fit rounded-full bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-600">
          {{ filteredPeminjaman.length }} data ditemukan
        </span>
      </div>

      <div class="grid gap-4 md:grid-cols-[1fr_240px]">
        <div>
          <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-500">
            Pencarian
          </label>

          <div class="relative">
            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="11" cy="11" r="7"/>
              <path d="m16 16 4 4" stroke-linecap="round"/>
            </svg>

            <input
              v-model="search"
              type="text"
              placeholder="Cari alat, kode alat, atau nama peminjam..."
              class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-3 pl-10 pr-4 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-violet-400 focus:bg-white focus:ring-4 focus:ring-violet-100"
            />
          </div>
        </div>

        <div>
          <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-500">
            Filter Status
          </label>

          <div class="relative">
            <select
              v-model="filterStatus"
              class="w-full appearance-none rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 pr-10 text-sm text-slate-700 outline-none transition hover:border-slate-300 focus:border-violet-400 focus:bg-white focus:ring-4 focus:ring-violet-100"
            >
              <option value="">Semua Status</option>
              <option value="menunggu">Menunggu</option>
              <option value="disetujui">Disetujui</option>
              <option value="ditolak">Ditolak</option>
              <option value="aktif">Sedang Dipinjam</option>
              <option value="dikembalikan">Dikembalikan</option>
            </select>

            <svg class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="m7 10 5 5 5-5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          </div>
        </div>
      </div>
    </section>

    <!-- Table -->
    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
      <div
        class="page-reveal flex flex-col gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
        :style="{ '--stagger-index': 7 }"
      >
        <div>
          <h2 class="text-sm font-bold text-slate-800">Data Peminjaman</h2>
          <p class="mt-1 text-xs text-slate-500">Informasi transaksi dan status terkini.</p>
        </div>

        <span class="inline-flex w-fit items-center gap-2 rounded-lg bg-slate-50 px-3 py-2 text-xs font-medium text-slate-500">
          <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
          Data transaksi
        </span>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full min-w-[900px]">
          <thead class="bg-slate-50/80">
            <tr>
              <th class="px-6 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Alat</th>
              <th class="px-6 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Peminjam</th>
              <th class="px-6 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Tanggal Pinjam</th>
              <th class="px-6 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Rencana Kembali</th>
              <th class="px-6 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">Status</th>
              <th class="px-6 py-4 text-right text-[11px] font-bold uppercase tracking-wider text-slate-500">Aksi</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-slate-100">
            <!-- Loading -->
            <tr v-if="loading" class="page-reveal" :style="{ '--stagger-index': 8 }">
              <td colspan="6" class="px-6 py-16 text-center">
                <div class="flex flex-col items-center">
                  <div class="h-8 w-8 animate-spin rounded-full border-[3px] border-violet-100 border-t-violet-600"></div>
                  <p class="mt-3 text-sm font-medium text-slate-600">Memuat data peminjaman...</p>
                  <p class="mt-1 text-xs text-slate-400">Mohon tunggu sebentar</p>
                </div>
              </td>
            </tr>

            <!-- Empty -->
            <tr v-else-if="filteredPeminjaman.length === 0" class="page-reveal" :style="{ '--stagger-index': 8 }">
              <td colspan="6" class="px-6 py-16 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                  <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                    <path d="M8 6h13M8 12h13M8 18h13"/>
                    <path d="M3 6h.01M3 12h.01M3 18h.01" stroke-width="3" stroke-linecap="round"/>
                  </svg>
                </div>

                <p class="mt-4 text-sm font-semibold text-slate-700">
                  {{ search || filterStatus ? 'Data tidak ditemukan' : 'Belum ada data peminjaman' }}
                </p>

                <p class="mt-1 text-xs text-slate-400">
                  {{ search || filterStatus ? 'Coba ubah kata kunci atau filter status.' : 'Transaksi peminjaman akan ditampilkan di sini.' }}
                </p>
              </td>
            </tr>

            <!-- Data -->
            <tr
              v-for="(item, index) in paginatedPeminjaman"
              :key="item.id"
              class="page-reveal group transition duration-150 hover:bg-violet-50/30"
              :style="{ '--stagger-index': index + 8 }"
            >
              <td class="px-6 py-4">
                <div class="flex items-center gap-3">
                  <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 transition group-hover:bg-indigo-100">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                      <path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5v-9Z"/>
                      <path d="m4.5 7.5 7.5 4 7.5-4M12 12v9"/>
                    </svg>
                  </div>

                  <div class="min-w-0">
                    <p class="max-w-[230px] truncate text-sm font-semibold text-slate-800">
                      {{ item.detail?.[0]?.alat?.nama_alat || '-' }}
                    </p>
                    <p class="mt-1 text-xs font-medium text-slate-400">
                      {{ item.detail?.[0]?.alat?.kode_alat || '-' }}
                    </p>
                    <p v-if="item.detail?.length > 1" class="mt-1 text-[11px] font-medium text-indigo-500">
                      +{{ item.detail.length - 1 }} alat lainnya
                    </p>
                  </div>
                </div>
              </td>

              <td class="px-6 py-4">
                <div class="flex items-center gap-2.5">
                  <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-violet-100 to-indigo-100 text-xs font-bold text-indigo-700">
                    {{ (item.peminjam?.name || '?').charAt(0).toUpperCase() }}
                  </div>
                  <p class="text-sm font-medium text-slate-700">
                    {{ item.peminjam?.name || '-' }}
                  </p>
                </div>
              </td>

              <td class="px-6 py-4">
                <p class="text-sm font-medium text-slate-700">
                  {{ formatDate(item.tanggal_pinjam) }}
                </p>
              </td>

              <td class="px-6 py-4">
                <p class="text-sm font-medium text-slate-700">
                  {{ formatDate(item.tanggal_rencana_kembali) }}
                </p>
              </td>

              <td class="px-6 py-4">
                <span
                  class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold"
                  :class="statusClass(item.status)"
                >
                  <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                  {{ statusLabel(item.status) }}
                </span>
              </td>

              <td class="px-6 py-4 text-right">
                <button
                  type="button"
                  class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 shadow-sm transition hover:border-violet-200 hover:bg-violet-50 hover:text-violet-700 focus:outline-none focus:ring-2 focus:ring-violet-200"
                  @click="openDetailModal(item)"
                >
                  Detail
                  <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="m9 18 6-6-6-6" stroke-linecap="round" stroke-linejoin="round"/>
                  </svg>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div
        class="page-reveal flex flex-col gap-4 border-t border-slate-100 bg-slate-50/50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
        :style="{ '--stagger-index': 18 }"
      >
        <p class="text-xs text-slate-500">
          Menampilkan
          <span class="font-semibold text-slate-700">{{ rangeStart }}–{{ rangeEnd }}</span>
          dari
          <span class="font-semibold text-slate-700">{{ filteredPeminjaman.length }}</span>
          data peminjaman
        </p>

        <div class="flex items-center gap-2">
          <button
            type="button"
            class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-violet-200 hover:bg-violet-50 hover:text-violet-700 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-slate-200 disabled:hover:bg-white disabled:hover:text-slate-600"
            :disabled="currentPage === 1"
            @click="currentPage--"
          >
            Sebelumnya
          </button>

          <span class="min-w-[70px] text-center text-xs font-semibold text-slate-600">
            {{ currentPage }} / {{ totalPages }}
          </span>

          <button
            type="button"
            class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-violet-200 hover:bg-violet-50 hover:text-violet-700 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-slate-200 disabled:hover:bg-white disabled:hover:text-slate-600"
            :disabled="currentPage === totalPages"
            @click="currentPage++"
          >
            Berikutnya
          </button>
        </div>
      </div>
    </section>

  </div>

  <Teleport to="body">
    <!-- Detail Modal -->
    <div
    v-if="showDetailModal && selectedPeminjaman"
    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/40 p-4 backdrop-blur-sm"
    @click.self="closeDetailModal"
    >
      <div
          class="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
      >
          <!-- Header -->
          <div
          class="flex items-start justify-between border-b border-slate-200 px-6 py-5"
          >
          <div class="flex items-center gap-3">
              <div
              class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600"
              >
              <span class="text-sm font-bold">
                  PJM
              </span>
              </div>

              <div>
              <h2 class="text-lg font-semibold text-slate-800">
                  Detail Peminjaman
              </h2>

              <div class="mt-1 flex flex-wrap items-center gap-2">
                  <span class="text-sm text-slate-500">
                  {{ selectedPeminjaman.kode_peminjaman }}
                  </span>

                  <span
                  class="rounded-full px-2.5 py-1 text-xs font-semibold"
                  :class="statusClass(selectedPeminjaman.status)"
                  >
                  {{ statusLabel(selectedPeminjaman.status) }}
                  </span>
              </div>
              </div>
          </div>

          <button
              type="button"
              class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
              aria-label="Tutup"
              @click="closeDetailModal"
          >
              ✕
          </button>
          </div>

          <!-- Content -->
          <div class="overflow-y-auto">
          <div class="space-y-7 p-4 sm:p-6">

              <!-- Informasi Peminjaman -->
              <section>
              <div class="mb-4">
                  <h3 class="text-sm font-semibold text-slate-800">
                  Informasi Peminjaman
                  </h3>

                  <p class="mt-1 text-xs text-slate-500">
                  Informasi utama mengenai transaksi peminjaman.
                  </p>
              </div>

              <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                  <!-- Peminjam -->
                  <div
                  class="rounded-xl border border-slate-200 bg-slate-50 p-4"
                  >
                  <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                      Peminjam
                  </p>

                  <p class="mt-1 text-sm font-semibold text-slate-800">
                      {{ selectedPeminjaman.peminjam?.name || '-' }}
                  </p>

                  <p class="mt-1 text-xs text-slate-500">
                      No. Induk:
                      {{ selectedPeminjaman.peminjam?.no_induk || '-' }}
                  </p>
                  </div>

                  <!-- Tanggal Pinjam -->
                  <div
                  class="rounded-xl border border-slate-200 bg-slate-50 p-4"
                  >
                  <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                      Tanggal Pinjam
                  </p>

                  <p class="mt-1 text-sm font-semibold text-slate-700">
                      {{ formatDate(selectedPeminjaman.tanggal_pinjam) }}
                  </p>
                  </div>

                  <!-- Rencana Kembali -->
                  <div
                  class="rounded-xl border border-slate-200 bg-slate-50 p-4"
                  >
                  <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                      Rencana Kembali
                  </p>

                  <p class="mt-1 text-sm font-semibold text-slate-700">
                      {{ formatDate(selectedPeminjaman.tanggal_rencana_kembali) }}
                  </p>
                  </div>

                  <!-- Kembali Aktual -->
                  <div
                  class="rounded-xl border border-slate-200 bg-white p-4"
                  >
                  <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                      Kembali Aktual
                  </p>

                  <p class="mt-1 text-sm font-semibold text-slate-700">
                      {{ formatDate(selectedPeminjaman.tanggal_kembali_aktual) }}
                  </p>
                  </div>

                  <!-- Disetujui Oleh -->
                  <div
                  class="rounded-xl border border-slate-200 bg-white p-4"
                  >
                  <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                      Disetujui Oleh
                  </p>

                  <p class="mt-1 text-sm font-semibold text-slate-700">
                      {{ selectedPeminjaman.penyetuju?.name || '-' }}
                  </p>
                  </div>

                  <!-- Kode -->
                  <div
                  class="rounded-xl border border-slate-200 bg-white p-4"
                  >
                  <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                      Kode Peminjaman
                  </p>

                  <p class="mt-1 text-sm font-semibold text-slate-700">
                      {{ selectedPeminjaman.kode_peminjaman }}
                  </p>
                  </div>
              </div>
              </section>

              <!-- Alat -->
              <section>
              <div class="mb-4 flex items-end justify-between gap-4">
                  <div>
                  <h3 class="text-sm font-semibold text-slate-800">
                      Alat yang Dipinjam
                  </h3>

                  <p class="mt-1 text-xs text-slate-500">
                      Daftar equipment yang terkait dengan peminjaman ini.
                  </p>
                  </div>

                  <span
                  class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600"
                  >
                  {{ selectedPeminjaman.detail?.length || 0 }} alat
                  </span>
              </div>

              <div
                  class="overflow-hidden rounded-xl border border-slate-200"
              >
                  <div class="overflow-x-auto">
                  <table class="w-full min-w-[680px] text-left">
                      <thead class="bg-slate-50">
                      <tr>
                          <th
                          class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500"
                          >
                          Alat
                          </th>

                          <th
                          class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500"
                          >
                          Kondisi Saat Pinjam
                          </th>

                          <th
                          class="px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500"
                          >
                          Kondisi Saat Kembali
                          </th>
                      </tr>
                      </thead>

                      <tbody class="divide-y divide-slate-100 bg-white">
                      <tr
                          v-for="detail in selectedPeminjaman.detail"
                          :key="detail.id"
                          class="transition hover:bg-slate-50"
                      >
                          <!-- Alat -->
                          <td class="px-4 py-4">
                          <div class="flex items-center gap-3">
                              <div
                              class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-xs font-bold text-blue-600"
                              >
                              ALT
                              </div>

                              <div>
                              <p class="text-sm font-semibold text-slate-700">
                                  {{ detail.alat?.nama_alat || '-' }}
                              </p>

                              <p class="mt-1 text-xs text-slate-500">
                                  {{ detail.alat?.kode_alat || '-' }}
                              </p>
                              </div>
                          </div>
                          </td>

                          <!-- Kondisi Pinjam -->
                          <td class="px-4 py-4">
                          <span
                          class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold"
                          :class="kondisiClass(detail.kondisi_saat_pinjam)"
                          >
                          {{ kondisiLabel(detail.kondisi_saat_pinjam) }}
                          </span>
                          </td>

                          <!-- Kondisi Kembali -->
                          <td class="px-4 py-4">
                          <span
                          v-if="detail.kondisi_saat_kembali"
                          class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold"
                          :class="kondisiClass(detail.kondisi_saat_kembali)"
                          >
                          {{ kondisiLabel(detail.kondisi_saat_kembali) }}
                          </span>

                          <span
                          v-else
                          class="text-sm text-slate-400"
                          >
                          Belum dikembalikan
                          </span>
                          </td>
                      </tr>

                      <tr
                          v-if="!selectedPeminjaman.detail?.length"
                      >
                          <td
                          colspan="3"
                          class="px-4 py-10 text-center text-sm text-slate-500"
                          >
                          Tidak ada alat pada peminjaman ini.
                          </td>
                      </tr>
                      </tbody>
                  </table>
                  </div>
              </div>
              </section>

              <!-- Catatan -->
              <section>
              <div class="mb-3">
                  <h3 class="text-sm font-semibold text-slate-800">
                  Catatan
                  </h3>
              </div>

              <div
                  class="rounded-xl border border-slate-200 bg-slate-50 p-4"
              >
                  <p class="whitespace-pre-line text-sm leading-6 text-slate-600">
                  {{ selectedPeminjaman.catatan || 'Tidak ada catatan.' }}
                  </p>
              </div>
              </section>

              <!-- Alasan Ditolak -->
              <section
              v-if="selectedPeminjaman.alasan_ditolak"
              >
              <div class="mb-3">
                  <h3 class="text-sm font-semibold text-red-700">
                  Alasan Ditolak
                  </h3>
              </div>

              <div
                  class="rounded-xl border border-red-200 bg-red-50 p-4"
              >
                  <p class="whitespace-pre-line text-sm leading-6 text-red-700">
                  {{ selectedPeminjaman.alasan_ditolak }}
                  </p>
              </div>
              </section>

          </div>
          </div>

          <!-- Footer -->
          <div
          class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4 sm:flex-row sm:items-center sm:justify-end"
          >
          <button
              type="button"
              class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50"
              @click="closeDetailModal"
          >
              Tutup
          </button>

          <button
            v-if="
              selectedPeminjaman.status === 'menunggu' &&
              hasPermission('peminjaman.approve')
            "
            type="button"
            class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
            @click="approvePeminjaman(selectedPeminjaman)"
            :disabled="approving"
          >
            {{ approving ? 'Menyetujui...' : 'Setujui Peminjaman' }}
          </button>

          <button
            v-if="
              selectedPeminjaman.status === 'disetujui' &&
              hasPermission('peminjaman.serah_terima')
            "
            type="button"
            class="rounded-lg bg-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-violet-700 disabled:cursor-not-allowed disabled:opacity-60"
            @click="serahTerimaPeminjaman(selectedPeminjaman)"
            :disabled="handingOver"
          >
            {{ handingOver ? 'Memproses...' : 'Serah Terima' }}
          </button>

          <button
            v-if="
              selectedPeminjaman.status === 'menunggu' &&
              hasPermission('peminjaman.reject')
            "
            type="button"
            class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-60"
            @click="rejectPeminjaman(selectedPeminjaman)"
            :disabled="rejecting"
          >
            {{ rejecting ? 'Memproses...' : 'Tolak' }}
          </button>

          <button
              v-if="
                selectedPeminjaman.status === 'aktif' &&
                hasPermission('peminjaman.pengembalian')
              "
              type="button"
              class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700"
              @click="openReturnModal(selectedPeminjaman)"
          >
              Pengembalian
          </button>
          </div>
      </div>
    </div>

    <!-- Modal Tambah Peminjaman -->
    <div
    v-if="showCreateModal"
    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/40 p-4 backdrop-blur-sm"
    @click.self="closeCreateModal"
    >
      <div
          class="flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
      >
          <!-- Header -->
          <div
          class="flex items-start justify-between border-b border-slate-200 px-6 py-5"
          >
            <div class="flex items-center gap-3">
              <div
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600"
                >
                <span class="text-lg font-bold">
                    +
                </span>
              </div>

              <div>
                <h2 class="text-lg font-semibold text-slate-800">
                    Tambah Peminjaman
                </h2>

                <p class="mt-0.5 text-sm text-slate-500">
                    Buat pengajuan peminjaman equipment baru.
                </p>
              </div>
            </div>

            <button
              type="button"
              class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 disabled:cursor-not-allowed disabled:opacity-50"
              :disabled="saving"
              aria-label="Tutup"
              @click="closeCreateModal"
            >
              ✕
            </button>
          </div>

          <!-- Body -->
          <div class="overflow-y-auto">
            <div class="space-y-7 p-4 sm:p-6">

                <!-- Informasi Alat -->
                <section>
                  <div class="mb-4">
                      <h3 class="text-sm font-semibold text-slate-800">
                      Equipment
                      </h3>

                      <p class="mt-1 text-xs text-slate-500">
                      Pilih equipment yang ingin dipinjam.
                      </p>
                  </div>

                  <div>
                      <label
                      for="alat_id"
                      class="mb-2 block text-sm font-medium text-slate-700"
                      >
                      Alat
                      <span class="text-red-500">*</span>
                      </label>

                      <select
                        id="alat_id"
                        v-model="form.alat_id"
                        :disabled="saving || loadingAlatTersedia"
                        class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 disabled:bg-slate-50 disabled:text-slate-400"
                      >
                        <option value="">
                          {{
                            loadingAlatTersedia
                              ? 'Memuat daftar alat...'
                              : alatTersedia.length
                                ? 'Pilih alat'
                                : 'Tidak ada alat tersedia'
                          }}
                        </option>

                        <option
                          v-for="item in alatTersedia"
                          :key="item.id"
                          :value="item.id"
                        >
                          {{ item.kode_alat }} - {{ item.nama_alat }}
                        </option>
                      </select>

                      <p class="mt-2 text-xs text-slate-400">
                      Hanya alat yang tersedia yang dapat dipilih.
                      </p>
                  </div>
                </section>

                <!-- Periode Peminjaman -->
                <section>
                  <div class="mb-4">
                      <h3 class="text-sm font-semibold text-slate-800">
                      Periode Peminjaman
                      </h3>

                      <p class="mt-1 text-xs text-slate-500">
                      Tentukan tanggal penggunaan dan rencana pengembalian.
                      </p>
                  </div>

                  <div class="grid gap-5 sm:grid-cols-2">
                      <div>
                      <label
                          for="tanggal_pinjam"
                          class="mb-2 block text-sm font-medium text-slate-700"
                      >
                          Tanggal Pinjam
                          <span class="text-red-500">*</span>
                      </label>

                      <input
                          id="tanggal_pinjam"
                          v-model="form.tanggal_pinjam"
                          type="date"
                          class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 disabled:bg-slate-50 disabled:text-slate-400"
                          :disabled="saving"
                      />
                      </div>

                      <div>
                      <label
                          for="tanggal_rencana_kembali"
                          class="mb-2 block text-sm font-medium text-slate-700"
                      >
                          Rencana Kembali
                          <span class="text-red-500">*</span>
                      </label>

                      <input
                          id="tanggal_rencana_kembali"
                          v-model="form.tanggal_rencana_kembali"
                          type="date"
                          class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 disabled:bg-slate-50 disabled:text-slate-400"
                          :disabled="saving"
                      />
                      </div>
                  </div>
                </section>

                <!-- Catatan -->
                <section>
                  <div class="mb-4">
                      <h3 class="text-sm font-semibold text-slate-800">
                      Catatan
                      </h3>

                      <p class="mt-1 text-xs text-slate-500">
                      Tambahkan informasi tambahan jika diperlukan.
                      </p>
                  </div>

                  <textarea
                      v-model="form.catatan"
                      rows="4"
                      placeholder="Contoh: Digunakan untuk kegiatan meeting..."
                      class="w-full resize-none rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm leading-6 text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 disabled:bg-slate-50 disabled:text-slate-400"
                      :disabled="saving"
                  ></textarea>
                </section>

            </div>
          </div>

          <!-- Footer -->
          <div
          class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4 sm:flex-row sm:justify-end"
          >
          <button
              type="button"
              class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
              :disabled="saving"
              @click="closeCreateModal"
          >
              Batal
          </button>

          <button
            v-if="hasPermission('peminjaman.create')"
            type="button"
            class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
            :disabled="saving"
            @click="savePeminjaman"
          >
            <span v-if="saving">
              Menyimpan...
            </span>

            <span v-else>
              Tambah Peminjaman
            </span>
          </button>
          </div>
      </div>
      </div>

      <!-- Modal Pengembalian -->
      <div
      v-if="showReturnModal"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/40 p-4 backdrop-blur-sm"
      @click.self="closeReturnModal"
      >
      <div
          class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
      >
          <!-- Header -->
          <div
          class="flex items-start justify-between border-b border-slate-200 px-6 py-5"
          >
          <div class="flex items-center gap-3">
              <div
              class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"
              >
              <span class="text-sm font-bold">
                  RET
              </span>
              </div>

              <div>
              <h2 class="text-lg font-semibold text-slate-800">
                  Pengembalian Peminjaman
              </h2>

              <div class="mt-1 flex flex-wrap items-center gap-2">
                  <span class="text-sm text-slate-500">
                  {{ selectedReturnPeminjaman?.kode_peminjaman || '-' }}
                  </span>

                  <span
                  class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700"
                  >
                  Pengembalian
                  </span>
              </div>
              </div>
          </div>

          <button
              type="button"
              class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 disabled:cursor-not-allowed disabled:opacity-50"
              aria-label="Tutup"
              @click="closeReturnModal"
          >
              ✕
          </button>
          </div>

          <!-- Body -->
          <div class="overflow-y-auto">
          <div class="space-y-7 p-4 sm:p-6">
              <!-- Informasi -->
              <section>
              <div class="mb-4">
                  <h3 class="text-sm font-semibold text-slate-800">
                  Pemeriksaan Alat
                  </h3>

                  <p class="mt-1 text-xs text-slate-500">
                  Periksa kondisi setiap alat saat dikembalikan dan tambahkan
                  catatan jika diperlukan.
                  </p>
              </div>

              <div class="space-y-4">
                  <div
                  v-for="(detail, index) in returnDetails"
                  :key="detail.detail_id"
                  class="overflow-hidden rounded-xl border border-slate-200 bg-white"
                  >
                  <!-- Equipment Header -->
                  <div
                      class="flex flex-col gap-3 border-b border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
                  >
                      <div class="flex items-center gap-3">
                      <div
                          class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-xs font-bold text-blue-600"
                      >
                          ALT
                      </div>

                      <div>
                          <p class="text-sm font-semibold text-slate-800">
                          {{ detail.nama_alat }}
                          </p>

                          <p class="mt-1 text-xs text-slate-500">
                          {{ detail.kode_alat }}
                          </p>
                      </div>
                      </div>

                      <span
                      class="w-fit rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-500"
                      >
                      Alat {{ index + 1 }}
                      </span>
                  </div>

                  <!-- Equipment Form -->
                  <div class="grid gap-5 p-5 md:grid-cols-2">
                      <!-- Kondisi -->
                      <div>
                      <label
                          class="mb-2 block text-sm font-medium text-slate-700"
                      >
                          Kondisi Saat Kembali
                          <span class="text-red-500">*</span>
                      </label>

                      <select
                          v-model="detail.kondisi_saat_kembali"
                          :disabled="returning"
                          class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                      >
                          <option value="baik">
                          Baik
                          </option>

                          <option value="rusak_ringan">
                          Rusak Ringan
                          </option>

                          <option value="rusak_berat">
                          Rusak Berat
                          </option>
                      </select>

                      <p class="mt-2 text-xs text-slate-400">
                          Pilih kondisi aktual alat saat diterima kembali.
                      </p>
                      </div>

                      <!-- Catatan -->
                      <div>
                      <label
                          class="mb-2 block text-sm font-medium text-slate-700"
                      >
                          Catatan
                      </label>

                      <input
                          v-model="detail.catatan"
                          type="text"
                          :disabled="returning"
                          placeholder="Contoh: Tidak ada kerusakan."
                          class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                      />

                      <p class="mt-2 text-xs text-slate-400">
                          Opsional. Isi jika ada kondisi atau informasi khusus.
                      </p>
                      </div>
                  </div>
                  </div>

                  <!-- Empty State -->
                  <div
                  v-if="returnDetails.length === 0"
                  class="rounded-xl border border-amber-200 bg-amber-50 p-5"
                  >
                  <div class="flex items-start gap-3">
                      <div
                      class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700"
                      >
                      !
                      </div>

                      <div>
                      <p class="text-sm font-semibold text-amber-800">
                          Tidak ada alat
                      </p>

                      <p class="mt-1 text-sm leading-6 text-amber-700">
                          Tidak ada detail alat pada peminjaman ini.
                      </p>
                      </div>
                  </div>
                  </div>
              </div>
              </section>

              <!-- Info -->
              <section
              v-if="returnDetails.length > 0"
              class="rounded-xl border border-blue-100 bg-blue-50 p-4"
              >
              <div class="flex items-start gap-3">
                  <div
                  class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-sm font-bold text-blue-700"
                  >
                  i
                  </div>

                  <div>
                  <p class="text-sm font-semibold text-blue-800">
                      Periksa sebelum konfirmasi
                  </p>

                  <p class="mt-1 text-sm leading-6 text-blue-700">
                      Pastikan kondisi setiap alat sudah sesuai dengan kondisi
                      sebenarnya sebelum proses pengembalian dikonfirmasi.
                  </p>
                  </div>
              </div>
              </section>
          </div>
          </div>

          <!-- Footer -->
          <div
          class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-6 py-4 sm:flex-row sm:justify-end"
          >
            <button
              type="button"
              class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
              :disabled="returning"
              @click="closeReturnModal"
            >
              Batal
            </button>

            <button
              v-if="hasPermission('peminjaman.pengembalian')"
              type="button"
              class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"
              :disabled="returnDetails.length === 0 || returning"
              @click="kembalikanPeminjaman"
            >
              <svg
                v-if="returning"
                class="h-4 w-4 animate-spin"
                viewBox="0 0 24 24"
                fill="none"
              >
                <circle
                  class="opacity-25"
                  cx="12"
                  cy="12"
                  r="10"
                  stroke="currentColor"
                  stroke-width="4"
                />
                <path
                  class="opacity-75"
                  fill="currentColor"
                  d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                />
              </svg>

              {{ returning ? 'Memproses...' : 'Konfirmasi Pengembalian' }}
            </button>
          </div>
      </div>
    </div>
  </Teleport>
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