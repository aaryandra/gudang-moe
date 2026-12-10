<script setup>
import {
  computed,
  onMounted,
  onBeforeUnmount,
  ref,
  watch,
} from 'vue'
import api from '../services/api'
import auth from '../services/auth'

const alat = ref([])
const kategoriAlat = ref([])

const loading = ref(false)
const loadingKategori = ref(false)
const saving = ref(false)

const errorMessage = ref('')
const errorDetail = ref('')
const errorKategori = ref('')

const search = ref('')
const filterStatus = ref('')
const filterKondisi = ref('')

const showModal = ref(false)
const editingAlat = ref(null)
const detailAlat = ref(null)
const loadingDetail = ref(false)
const showDetailModal = ref(false)

const selectedAlat = ref(null)

watch(
  [showModal, showDetailModal],
  ([modalForm, modalDetail]) => {
    const modalTerbuka = modalForm || modalDetail

    document.body.style.overflow = modalTerbuka ? 'hidden' : ''
  }
)

onBeforeUnmount(() => {
  document.body.style.overflow = ''
})

const deleting = ref(false)

const hasPermission = (permission) => {
  return auth.getUser()?.permissions?.includes(permission) ?? false
}

const form = ref({
  kode_alat: '',
  nama_alat: '',
  kategori_id: '',
  status: 'tersedia',
  kondisi: 'baik',
  lokasi: '',
  deskripsi: '',
})

const loadAlat = async () => {
  loading.value = true
  errorMessage.value = ''

  try {
    const response = await api.get('/alat')
    alat.value = response.data.data
  } catch (error) {
    console.error('Gagal mengambil data alat:', error)

    errorMessage.value =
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
    console.error('Gagal mengambil kategori alat:', error)

    errorKategori.value =
      error.response?.data?.message ||
      'Gagal mengambil data kategori alat.'
  } finally {
    loadingKategori.value = false
  }
}

const filteredAlat = computed(() => {
  const keyword = search.value.trim().toLowerCase()

  return alat.value.filter((item) => {
    const cocokSearch =
      !keyword ||
      item.kode_alat?.toLowerCase().includes(keyword) ||
      item.nama_alat?.toLowerCase().includes(keyword) ||
      item.kategori?.nama_kategori?.toLowerCase().includes(keyword)

    const cocokStatus =
      !filterStatus.value ||
      item.status === filterStatus.value

    const cocokKondisi =
      !filterKondisi.value ||
      item.kondisi === filterKondisi.value

    return cocokSearch && cocokStatus && cocokKondisi
  })
})

const itemsPerPage = 10
const currentPage = ref(1)

const totalPages = computed(() =>
  Math.max(1, Math.ceil(filteredAlat.value.length / itemsPerPage))
)

const paginatedAlat = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage

  return filteredAlat.value.slice(start, start + itemsPerPage)
})

const rangeStart = computed(() =>
  filteredAlat.value.length === 0
    ? 0
    : (currentPage.value - 1) * itemsPerPage + 1
)

const rangeEnd = computed(() =>
  Math.min(currentPage.value * itemsPerPage, filteredAlat.value.length)
)

watch(filteredAlat, () => {
  currentPage.value = 1
})

const statusLabel = (status) => {
  const labels = {
    tersedia: 'Tersedia',
    dipinjam: 'Dipinjam',
    maintenance: 'Maintenance',
  }

  return labels[status] || status
}

const statusClass = (status) => {
  const classes = {
    tersedia: 'bg-emerald-50 text-emerald-700',
    dipinjam: 'bg-amber-50 text-amber-700',
    maintenance: 'bg-red-50 text-red-700',
  }

  return classes[status] || 'bg-slate-100 text-slate-600'
}

const kondisiLabel = (kondisi) => {
  const labels = {
    baik: 'Baik',
    rusak_ringan: 'Rusak Ringan',
    rusak_berat: 'Rusak Berat',
  }

  return labels[kondisi] || kondisi
}

const kondisiClass = (kondisi) => {
  const classes = {
    baik: 'bg-emerald-50 text-emerald-700',
    rusak_ringan: 'bg-amber-50 text-amber-700',
    rusak_berat: 'bg-red-50 text-red-700',
  }

  return classes[kondisi] || 'bg-slate-100 text-slate-600'
}

const resetForm = () => {
  form.value = {
    kode_alat: '',
    nama_alat: '',
    kategori_id: '',
    status: 'tersedia',
    kondisi: 'baik',
    lokasi: '',
    deskripsi: '',
  }
}

const openCreateModal = async () => {
  if (!hasPermission('alat.create')) return

  editingAlat.value = null
  resetForm()
  errorMessage.value = ''
  showModal.value = true

  if (kategoriAlat.value.length === 0) {
    await loadKategoriAlat()
  }
}

const openEditModal = async (item) => {
  if (!hasPermission('alat.edit')) return

  editingAlat.value = item
  errorMessage.value = ''

  form.value = {
    kode_alat: item.kode_alat || '',
    nama_alat: item.nama_alat || '',
    kategori_id: item.kategori_id || '',
    status: item.status || 'tersedia',
    kondisi: item.kondisi || 'baik',
    lokasi: item.lokasi || '',
    deskripsi: item.deskripsi || '',
  }

  showModal.value = true

  if (kategoriAlat.value.length === 0) {
    await loadKategoriAlat()
  }
}

const openDetailModal = async (item) => {
  if (!hasPermission('alat.view')) return

  selectedAlat.value = item
  showDetailModal.value = true
  detailAlat.value = null
  errorDetail.value = ''
  loadingDetail.value = true

  try {
    const response = await api.get(`/alat/${item.id}`)
    detailAlat.value = response.data.data
  } catch (error) {
    console.error('Gagal mengambil detail alat:', error)

    errorDetail.value =
      error.response?.data?.message ||
      'Gagal mengambil detail alat.'
  } finally {
    loadingDetail.value = false
  }
}

const closeDetailModal = () => {
  showDetailModal.value = false
  detailAlat.value = null
  selectedAlat.value = null
  errorDetail.value = ''
}

const closeModal = () => {
  if (saving.value) return

  showModal.value = false
  editingAlat.value = null
  resetForm()
}

const saveAlat = async () => {
  errorMessage.value = ''

  if (saving.value) return

  const permission = editingAlat.value
    ? 'alat.edit'
    : 'alat.create'

  if (!hasPermission(permission)) return

  if (!form.value.kode_alat.trim()) {
    errorMessage.value = 'Kode alat wajib diisi.'
    return
  }

  if (!form.value.nama_alat.trim()) {
    errorMessage.value = 'Nama alat wajib diisi.'
    return
  }

  saving.value = true

  try {
    const payload = {
      kode_alat: form.value.kode_alat.trim(),
      nama_alat: form.value.nama_alat.trim(),
      kategori_id: form.value.kategori_id
        ? Number(form.value.kategori_id)
        : null,
      status: form.value.status,
      kondisi: form.value.kondisi,
      lokasi: form.value.lokasi.trim() || null,
      deskripsi: form.value.deskripsi.trim() || null,
    }

    if (editingAlat.value) {
        await api.put(`/alat/${editingAlat.value.id}`, payload)
    } else {
        await api.post('/alat', payload)
    }

    saving.value = false

    closeModal()
    await loadAlat()
  } catch (error) {
    console.error('Gagal menyimpan alat:', error)

    errorMessage.value =
      error.response?.data?.message ||
      (editingAlat.value
        ? 'Gagal memperbarui alat.'
        : 'Gagal menambahkan alat.')
  } finally {
    saving.value = false
  }
}

const deleteAlat = async (item) => {
  if (!hasPermission('alat.delete')) return
  if (deleting.value) return

  const confirmed = window.confirm(
    `Apakah Anda yakin ingin menghapus alat "${item.nama_alat}"?`
  )

  if (!confirmed) return

  deleting.value = true
  errorMessage.value = ''

  try {
    await api.delete(`/alat/${item.id}`)
    await loadAlat()
  } catch (error) {
    console.error('Gagal menghapus alat:', error)

    errorMessage.value =
      error.response?.data?.message ||
      'Gagal menghapus alat.'
  } finally {
    deleting.value = false
  }
}

const formatTanggal = (tanggal) => {
  if (!tanggal) return '-'

  return new Date(tanggal).toLocaleString('id-ID', {
    day: '2-digit',
    month: 'long',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    timeZone: 'Asia/Jakarta',
  })
}

onMounted(() => {
  loadAlat()
  
  if (hasPermission('kategori_alat.view')) {
    loadKategoriAlat()
  }
})
</script>

<template>
  <div class="min-w-0">
    <div class="space-y-7">

    <!-- Hero Header -->
    <section
      class="page-reveal relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-slate-950 via-indigo-950 to-violet-900 px-6 py-7 shadow-xl shadow-indigo-950/10 sm:px-8 sm:py-8"
      style="--stagger-index: 0"
    >
      <div class="absolute -right-16 -top-24 h-72 w-72 rounded-full bg-violet-500/20 blur-3xl"></div>
      <div class="absolute -bottom-32 right-1/3 h-64 w-64 rounded-full bg-blue-500/20 blur-3xl"></div>

      <svg class="absolute inset-0 -z-10 h-full w-full opacity-20" viewBox="0 0 1000 300" preserveAspectRatio="none">
        <path d="M0 220 C180 100 300 300 500 180 S800 80 1000 190" fill="none" stroke="white" stroke-width="1.5"/>
        <path d="M0 260 C200 140 350 320 550 210 S800 120 1000 230" fill="none" stroke="white" stroke-width="1"/>
      </svg>

      <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
        <div class="max-w-2xl">
          <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-semibold text-violet-100 backdrop-blur">
            <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
            INVENTORY MANAGEMENT
          </div>

          <h1 class="text-2xl font-bold tracking-tight text-white sm:text-3xl">
            Manajemen Alat
          </h1>

          <p class="mt-2 max-w-xl text-sm leading-6 text-indigo-100/80">
            Kelola inventaris, pantau kondisi, dan pastikan seluruh peralatan tercatat dengan baik.
          </p>
        </div>

        <div v-if="hasPermission('alat.create')" class="shrink-0">
          <button
            type="button"
            @click="openCreateModal"
            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-indigo-950 shadow-lg shadow-black/10 transition duration-200 hover:-translate-y-0.5 hover:bg-violet-50 focus:outline-none focus:ring-4 focus:ring-white/20 sm:w-auto"
          >
            <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-indigo-100 text-lg leading-none text-indigo-700">+</span>
            Tambah Alat
          </button>
        </div>
      </div>
    </section>

    <!-- Error -->
    <div
      v-if="errorMessage"
      class="page-reveal flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700"
      style="--stagger-index: 1"
    >
      <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-red-100 font-bold">!</span>
      <div class="flex-1">
        <p class="font-semibold">Terjadi kesalahan</p>
        <p class="mt-0.5">{{ errorMessage }}</p>
      </div>
      <button
        type="button"
        @click="loadAlat"
        class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100"
      >
        Coba lagi
      </button>
    </div>

    <!-- Summary Cards -->
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <div
        class="page-reveal group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg"
        style="--stagger-index: 2"
      >
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-slate-500">Total Alat</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-slate-800">{{ alat.length }}</p>
            <p class="mt-1 text-xs text-slate-400">Seluruh inventaris</p>
          </div>
          <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-xl text-indigo-600">📦</div>
        </div>
        <div class="absolute bottom-0 left-0 h-1 w-full bg-gradient-to-r from-indigo-500 to-violet-500"></div>
      </div>

      <div
        class="page-reveal group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg"
        style="--stagger-index: 3"
      >
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-slate-500">Tersedia</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-emerald-600">{{ alat.filter(item => item.status === 'tersedia').length }}</p>
            <p class="mt-1 text-xs text-slate-400">Siap digunakan</p>
          </div>
          <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-xl text-emerald-600">✓</div>
        </div>
        <div class="absolute bottom-0 left-0 h-1 w-full bg-gradient-to-r from-emerald-400 to-teal-500"></div>
      </div>

      <div
        class="page-reveal group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg"
        style="--stagger-index: 4"
      >
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-slate-500">Dipinjam</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-amber-600">{{ alat.filter(item => item.status === 'dipinjam').length }}</p>
            <p class="mt-1 text-xs text-slate-400">Sedang digunakan</p>
          </div>
          <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-50 text-xl text-amber-600">↗</div>
        </div>
        <div class="absolute bottom-0 left-0 h-1 w-full bg-gradient-to-r from-amber-400 to-orange-500"></div>
      </div>

      <div
        class="page-reveal group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg"
        style="--stagger-index: 5"
      >
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-slate-500">Maintenance</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-rose-600">{{ alat.filter(item => item.status === 'maintenance').length }}</p>
            <p class="mt-1 text-xs text-slate-400">Perlu penanganan</p>
          </div>
          <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-50 text-xl text-rose-600">⚙</div>
        </div>
        <div class="absolute bottom-0 left-0 h-1 w-full bg-gradient-to-r from-rose-400 to-pink-500"></div>
      </div>
    </section>

    <!-- Inventory Table -->
    <section
      class="page-reveal overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm"
      style="--stagger-index: 6"
    >

      <!-- Table Header -->
      <div class="border-b border-slate-100 px-5 py-5 sm:px-6">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
          <div>
            <div class="flex items-center gap-2">
              <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-violet-50 text-violet-600">☷</div>
              <div>
                <h2 class="text-base font-bold text-slate-800">Daftar Inventaris</h2>
                <p class="mt-0.5 text-xs text-slate-400">Informasi dan status seluruh alat</p>
              </div>
            </div>
          </div>

          <div class="grid gap-3 sm:grid-cols-2 xl:flex">
            <div class="relative sm:col-span-2 xl:w-72">
              <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">⌕</span>
              <input
                v-model="search"
                type="text"
                placeholder="Cari kode, nama, kategori..."
                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pl-10 pr-4 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-violet-400 focus:bg-white focus:ring-4 focus:ring-violet-100"
              />
            </div>

            <select
              v-model="filterKondisi"
              class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-600 outline-none transition focus:border-violet-400 focus:bg-white focus:ring-4 focus:ring-violet-100"
            >
              <option value="">Semua Kondisi</option>
              <option value="baik">Baik</option>
              <option value="rusak_ringan">Rusak Ringan</option>
              <option value="rusak_berat">Rusak Berat</option>
            </select>

            <select
              v-model="filterStatus"
              class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-600 outline-none transition focus:border-violet-400 focus:bg-white focus:ring-4 focus:ring-violet-100"
            >
              <option value="">Semua Status</option>
              <option value="tersedia">Tersedia</option>
              <option value="dipinjam">Dipinjam</option>
              <option value="maintenance">Maintenance</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Loading -->
      <div
        v-if="loading"
        class="page-reveal flex flex-col items-center justify-center px-6 py-20"
        style="--stagger-index: 7"
      >
        <div class="h-10 w-10 animate-spin rounded-full border-[3px] border-violet-100 border-t-violet-600"></div>
        <p class="mt-4 text-sm font-medium text-slate-500">Memuat data inventaris...</p>
        <p class="mt-1 text-xs text-slate-400">Mohon tunggu sebentar</p>
      </div>

      <!-- Empty -->
      <div
        v-else-if="filteredAlat.length === 0"
        class="page-reveal px-6 py-20 text-center"
        style="--stagger-index: 1"
      >
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-3xl">📦</div>
        <h3 class="mt-5 text-base font-bold text-slate-800">Data alat tidak ditemukan</h3>
        <p class="mx-auto mt-1 max-w-sm text-sm text-slate-500">
          Belum ada data yang sesuai dengan pencarian atau filter yang dipilih.
        </p>
        <button
          v-if="search || filterStatus || filterKondisi"
          type="button"
          @click="search = ''; filterStatus = ''; filterKondisi = ''"
          class="mt-4 rounded-xl bg-violet-50 px-4 py-2 text-xs font-semibold text-violet-700 transition hover:bg-violet-100"
        >
          Reset Filter
        </button>
      </div>

      <!-- Table -->
      <div v-else class="overflow-x-auto">
        <table class="w-full min-w-[1000px]">
          <thead>
            <tr class="border-b border-slate-100 bg-slate-50/80">
              <th class="px-6 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Alat</th>
              <th class="px-5 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Kategori</th>
              <th class="px-5 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Lokasi</th>
              <th class="px-5 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Kondisi</th>
              <th class="px-5 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Status</th>
              <th class="px-6 py-4 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Aksi</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="(item, index) in paginatedAlat"
              :key="item.id"
              class="page-reveal group transition duration-150 hover:bg-violet-50/30"
              :style="{ '--stagger-index': Math.min(index, 4) + 7 }"
            >
              <!-- Alat -->
              <td class="px-6 py-4">
                <div class="flex items-center gap-3">
                  <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-50 to-violet-100 text-sm font-extrabold text-violet-700 ring-1 ring-violet-100">
                    {{ item.nama_alat?.charAt(0)?.toUpperCase() || '?' }}
                  </div>
                  <div class="min-w-0">
                    <p class="max-w-[220px] truncate text-sm font-bold text-slate-800" :title="item.nama_alat">
                      {{ item.nama_alat }}
                    </p>
                    <p class="mt-1 text-xs font-medium tracking-wide text-slate-400">
                      {{ item.kode_alat }}
                    </p>
                  </div>
                </div>
              </td>

              <!-- Kategori -->
              <td class="px-5 py-4">
                <span v-if="item.kategori?.nama_kategori" class="inline-flex rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-600">
                  {{ item.kategori.nama_kategori }}
                </span>
                <span v-else class="text-sm text-slate-300">Belum dikategorikan</span>
              </td>

              <!-- Lokasi -->
              <td class="px-5 py-4">
                <div class="flex max-w-[180px] items-center gap-2 text-sm text-slate-600">
                  <span class="text-slate-400">⌖</span>
                  <span class="truncate" :title="item.lokasi || '-'">{{ item.lokasi || '-' }}</span>
                </div>
              </td>

              <!-- Kondisi -->
              <td class="px-5 py-4">
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold" :class="kondisiClass(item.kondisi)">
                  <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                  {{ kondisiLabel(item.kondisi) }}
                </span>
              </td>

              <!-- Status -->
              <td class="px-5 py-4">
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold" :class="statusClass(item.status)">
                  <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                  {{ statusLabel(item.status) }}
                </span>
              </td>

              <!-- Aksi -->
              <td class="px-6 py-4">
                <div class="flex justify-end gap-1.5">
                  <button
                    v-if="hasPermission('alat.view')"
                    type="button"
                    @click="openDetailModal(item)"
                    class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-violet-200 hover:bg-violet-50 hover:text-violet-700"
                  >
                    Detail
                  </button>

                  <button
                    v-if="hasPermission('alat.edit')"
                    type="button"
                    @click="openEditModal(item)"
                    class="rounded-lg border border-indigo-100 bg-indigo-50/50 px-3 py-2 text-xs font-semibold text-indigo-600 transition hover:border-indigo-200 hover:bg-indigo-100"
                  >
                    Edit
                  </button>

                  <button
                    v-if="hasPermission('alat.delete')"
                    type="button"
                    @click="deleteAlat(item)"
                    :disabled="deleting"
                    class="rounded-lg border border-rose-100 bg-rose-50/50 px-3 py-2 text-xs font-semibold text-rose-600 transition hover:border-rose-200 hover:bg-rose-100 disabled:cursor-not-allowed disabled:opacity-50"
                  >
                    {{ deleting ? 'Menghapus...' : 'Hapus' }}
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      
      <!-- Footer Pagination -->
      <div
        v-if="!loading && filteredAlat.length > 0"
        class="page-reveal flex flex-col gap-3 border-t border-slate-100 bg-slate-50/50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
        style="--stagger-index: 17"
      >
        <p class="text-xs text-slate-500">
          Menampilkan
          <span class="font-bold text-slate-700">
            {{ rangeStart }}–{{ rangeEnd }}
          </span>
          dari
          <span class="font-bold text-slate-700">
            {{ filteredAlat.length }}
          </span>
          data alat
        </p>

        <div class="flex items-center gap-2">
          <button
            type="button"
            @click="currentPage--"
            :disabled="currentPage === 1"
            class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-violet-50 hover:text-violet-700 disabled:cursor-not-allowed disabled:opacity-40"
          >
            Sebelumnya
          </button>

          <span class="min-w-[70px] text-center text-xs font-semibold text-slate-600">
            {{ currentPage }} / {{ totalPages }}
          </span>

          <button
            type="button"
            @click="currentPage++"
            :disabled="currentPage >= totalPages"
            class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-violet-50 hover:text-violet-700 disabled:cursor-not-allowed disabled:opacity-40"
          >
            Berikutnya
          </button>
        </div>
      </div>

    </section>
  </div> 

  <Teleport to="body">
  <!-- Modal Tambah / Edit Alat -->
  <div
    v-if="showModal"
    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/40 p-4 backdrop-blur-sm"
    @click.self="closeModal"
  >
    <div
      class="page-reveal flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
      style="--stagger-index: 0"
    >
      <!-- Header -->
      <div class="flex items-start justify-between border-b border-slate-200 px-6 py-5">
        <div>
          <div class="flex items-center gap-3">
            <div
              class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600"
            >
              <span class="text-lg font-bold">
                {{ editingAlat ? '✎' : '+' }}
              </span>
            </div>

            <div>
              <h2 class="text-lg font-semibold text-slate-800">
                {{ editingAlat ? 'Edit Alat' : 'Tambah Alat' }}
              </h2>

              <p class="mt-0.5 text-sm text-slate-500">
                {{
                  editingAlat
                    ? 'Perbarui informasi equipment yang dipilih.'
                    : 'Tambahkan equipment baru ke inventaris.'
                }}
              </p>
            </div>
          </div>
        </div>

        <button
          type="button"
          class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 disabled:cursor-not-allowed disabled:opacity-50"
          :disabled="saving"
          aria-label="Tutup"
          @click="closeModal"
        >
          ✕
        </button>
      </div>

      <!-- Error -->
      <div
        v-if="errorMessage"
        class="mx-6 mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
      >
        {{ errorMessage }}
      </div>

      <!-- Form -->
      <form
        class="overflow-y-auto"
        @submit.prevent="saveAlat"
      >
        <div class="space-y-7 p-4 sm:p-6">
          <!-- Informasi Dasar -->
          <section>
            <div class="mb-4">
              <h3 class="text-sm font-semibold text-slate-800">
                Informasi Dasar
              </h3>

              <p class="mt-1 text-xs text-slate-500">
                Identitas utama equipment.
              </p>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
              <!-- Kode -->
              <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">
                  Kode Alat
                  <span class="text-red-500">*</span>
                </label>

                <input
                  v-model="form.kode_alat"
                  type="text"
                  placeholder="Contoh: ALT-LPT-004"
                  class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 disabled:bg-slate-50 disabled:text-slate-400"
                  :disabled="saving"
                />
              </div>

              <!-- Nama -->
              <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">
                  Nama Alat
                  <span class="text-red-500">*</span>
                </label>

                <input
                  v-model="form.nama_alat"
                  type="text"
                  placeholder="Contoh: Laptop Dell Latitude"
                  class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 disabled:bg-slate-50 disabled:text-slate-400"
                  :disabled="saving"
                />
              </div>

              <!-- Kategori -->
              <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">
                  Kategori
                </label>

                <select
                  v-model="form.kategori_id"
                  class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 disabled:bg-slate-50 disabled:text-slate-400"
                  :disabled="saving || loadingKategori"
                >
                  <option value="">
                    Tanpa kategori
                  </option>

                  <option
                    v-for="kategori in kategoriAlat"
                    :key="kategori.id"
                    :value="kategori.id"
                  >
                    {{ kategori.nama_kategori }}
                  </option>
                </select>

                <p
                  v-if="loadingKategori"
                  class="mt-1.5 text-xs text-slate-400"
                >
                  Memuat kategori...
                </p>

                <p
                  v-if="errorKategori"
                  class="mt-1 text-sm text-red-500"
                >
                  {{ errorKategori }}
                </p>

                <button
                  v-if="errorKategori"
                  type="button"
                  @click="loadKategoriAlat"
                  class="mt-2 rounded-lg bg-blue-600 px-2 py-1 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                >
                  Coba Muat Ulang Kategori
                </button>
              </div>

              <!-- Lokasi -->
              <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">
                  Lokasi
                </label>

                <input
                  v-model="form.lokasi"
                  type="text"
                  placeholder="Contoh: Ruang IT"
                  class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 disabled:bg-slate-50 disabled:text-slate-400"
                  :disabled="saving"
                />
              </div>
            </div>
          </section>

          <!-- Status & Kondisi -->
          <section>
            <div class="mb-4">
              <h3 class="text-sm font-semibold text-slate-800">
                Status & Kondisi
              </h3>

              <p class="mt-1 text-xs text-slate-500">
                Kondisi operasional dan status equipment saat ini.
              </p>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
              <!-- Status -->
              <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">
                  Status
                </label>

                <select
                  v-model="form.status"
                  class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 disabled:bg-slate-50 disabled:text-slate-400"
                  :disabled="saving"
                >
                  <option value="tersedia">
                    Tersedia
                  </option>

                  <option value="dipinjam">
                    Dipinjam
                  </option>

                  <option value="maintenance">
                    Maintenance
                  </option>
                </select>
              </div>

              <!-- Kondisi -->
              <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">
                  Kondisi
                </label>

                <select
                  v-model="form.kondisi"
                  class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100 disabled:bg-slate-50 disabled:text-slate-400"
                  :disabled="saving"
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
              </div>
            </div>
          </section>

          <!-- Deskripsi -->
          <section>
            <div class="mb-4">
              <h3 class="text-sm font-semibold text-slate-800">
                Deskripsi
              </h3>

              <p class="mt-1 text-xs text-slate-500">
                Tambahkan informasi tambahan mengenai equipment.
              </p>
            </div>

            <textarea
              v-model="form.deskripsi"
              rows="4"
              placeholder="Masukkan deskripsi alat..."
              class="w-full resize-none rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm leading-6 text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 disabled:bg-slate-50 disabled:text-slate-400"
              :disabled="saving"
            ></textarea>
          </section>
        </div>

        <!-- Footer -->
        <div
          class="flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-4 py-4 sm:flex-row sm:justify-end sm:px-6"
        >
          <button
            type="button"
            class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
            :disabled="saving"
            @click="closeModal"
          >
            Batal
          </button>

          <button
            type="submit"
            class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
            :disabled="saving"
          >
            {{ saving
              ? 'Menyimpan...'
              : editingAlat
                ? 'Simpan Perubahan'
                : 'Simpan Alat'
            }}
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Detail Alat -->
  <div
  v-if="showDetailModal"
  class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/40 p-4 backdrop-blur-sm"
  @click.self="closeDetailModal"
  >
    <div
      class="page-reveal flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
      style="--stagger-index: 0"
    >
      <!-- Header -->
      <div
      class="flex items-start justify-between border-b border-slate-200 px-6 py-5"
      >
      <div class="flex items-center gap-3">
          <div
          class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600"
          >
          <span class="text-sm font-bold">ALT</span>
          </div>

          <div>
          <h2 class="text-lg font-semibold text-slate-800">
              Detail Alat
          </h2>

          <p class="mt-0.5 text-sm text-slate-500">
              Informasi lengkap equipment.
          </p>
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
      <!-- Loading -->
      <div
          v-if="loadingDetail"
          class="flex min-h-[280px] items-center justify-center p-6"
      >
          <div class="text-center">
          <div
              class="mx-auto h-8 w-8 animate-spin rounded-full border-2 border-slate-200 border-t-blue-600"
          ></div>

          <p class="mt-3 text-sm text-slate-500">
              Memuat detail alat...
          </p>
          </div>
      </div>

      <!-- Error -->
      <div
        v-else-if="errorDetail"
        class="px-4 py-10 text-center sm:px-6"
      >
        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-600">
          !
        </div>

        <p class="mt-3 text-sm font-medium text-red-600">
          {{ errorDetail }}
        </p>

        <button
          type="button"
          :disabled="loadingDetail"
          @click="openDetailModal(selectedAlat)"
          class="mt-4 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-50"
        >
          Coba Lagi
        </button>
      </div>

      <!-- Detail -->
      <div
          v-else-if="detailAlat"
          class="space-y-6 p-4 sm:p-6"
      >
          <!-- Identity -->
          <section>
          <div
              class="rounded-xl border border-slate-200 bg-slate-50 p-5"
          >
              <div
              class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
              >
              <div>
                  <p class="text-xs font-medium uppercase tracking-wide text-slate-400">
                  Equipment
                  </p>

                  <h3 class="mt-1 text-xl font-semibold text-slate-800">
                  {{ detailAlat.nama_alat }}
                  </h3>

                  <p class="mt-1 text-sm text-slate-500">
                  {{ detailAlat.kode_alat }}
                  </p>
              </div>

              <div class="flex flex-wrap gap-2">
                  <span
                  class="rounded-full px-3 py-1 text-xs font-semibold"
                  :class="statusClass(detailAlat.status)"
                  >
                  {{ statusLabel(detailAlat.status) }}
                  </span>

                  <span
                  class="rounded-full px-3 py-1 text-xs font-semibold"
                  :class="kondisiClass(detailAlat.kondisi)"
                  >
                  {{ kondisiLabel(detailAlat.kondisi) }}
                  </span>
              </div>
              </div>
          </div>
          </section>

          <!-- Informasi -->
          <section>
          <div class="mb-4">
              <h3 class="text-sm font-semibold text-slate-800">
              Informasi Alat
              </h3>

              <p class="mt-1 text-xs text-slate-500">
              Informasi dasar mengenai equipment.
              </p>
          </div>

          <div class="grid gap-4 sm:grid-cols-2">
              <div
              class="rounded-xl border border-slate-200 bg-white p-4"
              >
              <p class="text-xs font-medium text-slate-400">
                  Kode Alat
              </p>

              <p class="mt-1 text-sm font-semibold text-slate-700">
                  {{ detailAlat.kode_alat || '-' }}
              </p>
              </div>

              <div
              class="rounded-xl border border-slate-200 bg-white p-4"
              >
              <p class="text-xs font-medium text-slate-400">
                  Kategori
              </p>

              <p class="mt-1 text-sm font-semibold text-slate-700">
                  {{ detailAlat.kategori?.nama_kategori || '-' }}
              </p>
              </div>

              <div
              class="rounded-xl border border-slate-200 bg-white p-4"
              >
              <p class="text-xs font-medium text-slate-400">
                  Lokasi
              </p>

              <p class="mt-1 text-sm font-semibold text-slate-700">
                  {{ detailAlat.lokasi || '-' }}
              </p>
              </div>

              <div
              class="rounded-xl border border-slate-200 bg-white p-4"
              >
              <p class="text-xs font-medium text-slate-400">
                  Kondisi
              </p>

              <p class="mt-1">
                  <span
                  class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold"
                  :class="kondisiClass(detailAlat.kondisi)"
                  >
                  {{ kondisiLabel(detailAlat.kondisi) }}
                  </span>
              </p>
              </div>
          </div>
          </section>

          <!-- Deskripsi -->
          <section>
          <div class="mb-4">
              <h3 class="text-sm font-semibold text-slate-800">
              Deskripsi
              </h3>
          </div>

          <div
              class="rounded-xl border border-slate-200 bg-slate-50 p-4"
          >
              <p
              class="whitespace-pre-line text-sm leading-6 text-slate-600"
              >
              {{ detailAlat.deskripsi || 'Tidak ada deskripsi.' }}
              </p>
          </div>
          </section>

          <!-- Metadata -->
          <section>
          <div class="mb-4">
              <h3 class="text-sm font-semibold text-slate-800">
              Metadata
              </h3>
          </div>

          <div
              class="grid gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2"
          >
              <div>
              <p class="text-xs font-medium text-slate-400">
                  Dibuat
              </p>

              <p class="mt-1 text-sm text-slate-600">
                  {{ formatTanggal(detailAlat.created_at) || '-' }}
              </p>
              </div>

              <div>
              <p class="text-xs font-medium text-slate-400">
                  Diperbarui
              </p>

              <p class="mt-1 text-sm text-slate-600">
                  {{ formatTanggal(detailAlat.updated_at) || '-' }}
              </p>
              </div>
          </div>
          </section>
      </div>

      <!-- Empty -->
      <div
          v-else
          class="flex min-h-[280px] items-center justify-center p-6"
      >
          <div class="text-center">
          <div
              class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100"
          >
              <span class="text-sm font-bold text-slate-400">
              ALT
              </span>
          </div>

          <p class="mt-3 text-sm font-medium text-slate-600">
              Detail alat tidak tersedia.
          </p>
          </div>
      </div>
      </div>

      <!-- Footer -->
      <div
      class="flex justify-end border-t border-slate-200 bg-slate-50 px-4 py-4 sm:px-6"
      >
      <button
          type="button"
          class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50"
          @click="closeDetailModal"
      >
          Tutup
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