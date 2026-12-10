<script setup>
import {
  computed,
  onBeforeUnmount,
  onMounted,
  ref,
  watch,
} from 'vue'
import api from '../services/api'
import auth from '../services/auth'

const kategoriAlat = ref([])
const loading = ref(false)
const errorMessage = ref('')
const showModal = ref(false)
const namaKategori = ref('')
const saving = ref(false)
const editingKategori = ref(null)

watch(showModal, (modalTerbuka) => {
  document.body.style.overflow = modalTerbuka ? 'hidden' : ''
})

onBeforeUnmount(() => {
  document.body.style.overflow = ''
})

const hasPermission = (permission) => {
  const currentUser = auth.getUser()

  return currentUser?.permissions?.includes(permission) ?? false
}

const loadKategoriAlat = async () => {
  loading.value = true
  errorMessage.value = ''

  try {
    const response = await api.get('/kategori-alat')

    kategoriAlat.value = response.data.data
  } catch (error) {
    console.error('Gagal mengambil kategori alat:', error)

    errorMessage.value =
      error.response?.data?.message || 'Gagal mengambil data kategori alat.'
  } finally {
    loading.value = false
  }
}

const openModal = () => {
  if (!hasPermission('kategori_alat.create')) return

  editingKategori.value = null
  namaKategori.value = ''
  errorMessage.value = ''
  showModal.value = true
}

const openEditModal = (kategori) => {
  if (!hasPermission('kategori_alat.edit')) return

  editingKategori.value = kategori
  namaKategori.value = kategori.nama_kategori
  errorMessage.value = ''
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
  editingKategori.value = null
}

const saveKategori = async () => {
  const permission = editingKategori.value
    ? 'kategori_alat.edit'
    : 'kategori_alat.create'

  if (!hasPermission(permission)) return

  if (!namaKategori.value.trim()) {
    return
  }

  saving.value = true
  errorMessage.value = ''

  try {
    if (editingKategori.value) {
      await api.put(`/kategori-alat/${editingKategori.value.id}`, {
        nama_kategori: namaKategori.value.trim(),
      })
    } else {
      await api.post('/kategori-alat', {
        nama_kategori: namaKategori.value.trim(),
      })
    }

    closeModal()
    await loadKategoriAlat()
  } catch (error) {
    console.error('Gagal menyimpan kategori alat:', error)

    errorMessage.value =
      error.response?.data?.message ||
      'Gagal menyimpan kategori alat.'
  } finally {
    saving.value = false
  }
}

const deleteKategori = async (kategori) => {
  if (!hasPermission('kategori_alat.delete')) return
  
  const confirmed = window.confirm(
    `Apakah Anda yakin ingin menghapus kategori "${kategori.nama_kategori}"?`
  )

  if (!confirmed) {
    return
  }

  errorMessage.value = ''

  try {
    await api.delete(`/kategori-alat/${kategori.id}`)

    await loadKategoriAlat()
  } catch (error) {
    console.error('Gagal menghapus kategori alat:', error)

    errorMessage.value =
      error.response?.data?.message ||
      'Gagal menghapus kategori alat.'
  }
}

const itemsPerPage = 10
const currentPage = ref(1)

const totalPages = computed(() =>
  Math.max(1, Math.ceil(kategoriAlat.value.length / itemsPerPage))
)

const paginatedKategoriAlat = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage

  return kategoriAlat.value.slice(start, start + itemsPerPage)
})

const rangeStart = computed(() =>
  kategoriAlat.value.length === 0
    ? 0
    : (currentPage.value - 1) * itemsPerPage + 1
)

const rangeEnd = computed(() =>
  Math.min(
    currentPage.value * itemsPerPage,
    kategoriAlat.value.length
  )
)

watch(kategoriAlat, () => {
  currentPage.value = 1
})

onMounted(() => {
  loadKategoriAlat()
})
</script>

<template>
  <div class="space-y-7">

    <!-- Hero Header -->
    <section class="page-reveal relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-slate-950 via-indigo-950 to-violet-900 px-6 py-7 shadow-xl shadow-indigo-950/10 sm:px-8 sm:py-8" style="--stagger-index: 0">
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
            MASTER DATA
          </div>

          <h1 class="text-2xl font-bold tracking-tight text-white sm:text-3xl">
            Kategori Alat
          </h1>

          <p class="mt-2 max-w-xl text-sm leading-6 text-indigo-100/80">
            Kelola pengelompokan inventaris agar data alat lebih terstruktur dan mudah ditemukan.
          </p>
        </div>

        <div v-if="hasPermission('kategori_alat.create')" class="shrink-0">
          <button
            type="button"
            @click="openModal"
            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-indigo-950 shadow-lg shadow-black/10 transition duration-200 hover:-translate-y-0.5 hover:bg-violet-50 focus:outline-none focus:ring-4 focus:ring-white/20 sm:w-auto"
          >
            <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-indigo-100 text-lg leading-none text-indigo-700">+</span>
            Tambah Kategori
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
        @click="loadKategoriAlat"
        class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100"
      >
        Coba lagi
      </button>
    </div>

    <!-- Summary -->
    <section class="page-reveal grid gap-4 sm:grid-cols-2" style="--stagger-index: 2">
      <div class="page-reveal group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg"
        style="--stagger-index: 3">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-slate-500">Total Kategori</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-slate-800">
              {{ kategoriAlat.length }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Kategori alat terdaftar</p>
          </div>
          <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-xl text-indigo-600">
            ▦
          </div>
        </div>
        <div class="absolute bottom-0 left-0 h-1 w-full bg-gradient-to-r from-indigo-500 to-violet-500"></div>
      </div>

      <div class="page-reveal group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg"
        style="--stagger-index: 4">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-slate-500">Jenis Data</p>
            <p class="mt-3 text-2xl font-bold tracking-tight text-violet-700">
              Master Data
            </p>
            <p class="mt-1 text-xs text-slate-400">Pengelompokan inventaris alat</p>
          </div>
          <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-violet-50 text-xl text-violet-600">
            ◈
          </div>
        </div>
        <div class="absolute bottom-0 left-0 h-1 w-full bg-gradient-to-r from-violet-500 to-fuchsia-500"></div>
      </div>
    </section>

    <!-- Category Table -->
    <section class="page-reveal overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm" style="--stagger-index: 5">

      <!-- Table Header -->
      <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div class="flex items-center gap-3">
          <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-50 text-lg text-violet-600">
            ☷
          </div>
          <div>
            <h2 class="text-base font-bold text-slate-800">Daftar Kategori</h2>
            <p class="mt-0.5 text-xs text-slate-400">
              Seluruh kategori yang digunakan dalam inventaris
            </p>
          </div>
        </div>

        <span class="inline-flex w-fit items-center rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-600">
          {{ kategoriAlat.length }} data
        </span>
      </div>

      <!-- Loading -->
      <div v-if="loading" class="page-reveal flex flex-col items-center justify-center px-6 py-20" style="--stagger-index: 6">
        <div class="h-10 w-10 animate-spin rounded-full border-[3px] border-violet-100 border-t-violet-600"></div>
        <p class="mt-4 text-sm font-medium text-slate-500">Memuat data kategori...</p>
        <p class="mt-1 text-xs text-slate-400">Mohon tunggu sebentar</p>
      </div>

      <!-- Empty -->
      <div v-else-if="kategoriAlat.length === 0" class="px-6 py-20 text-center">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-3xl text-slate-400">
          ▦
        </div>

        <h3 class="mt-5 text-base font-bold text-slate-800">
          Belum ada kategori
        </h3>

        <p class="mx-auto mt-1 max-w-sm text-sm leading-6 text-slate-500">
          Tambahkan kategori alat pertama untuk mulai mengelompokkan inventaris.
        </p>

        <button
          v-if="hasPermission('kategori_alat.create')"
          type="button"
          @click="openModal"
          class="mt-5 inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-violet-500/20 transition hover:-translate-y-0.5 hover:from-indigo-700 hover:to-violet-700"
        >
          <span class="text-lg leading-none">+</span>
          Tambah Kategori
        </button>
      </div>

      <!-- Table -->
      <div v-else class="overflow-x-auto">
        <table class="w-full min-w-[650px]">
          <thead>
            <tr class="border-b border-slate-100 bg-slate-50/80">
              <!-- <th class="w-28 px-6 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">
                ID
              </th> -->
              <th class="px-6 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">
                Nama Kategori
              </th>
              <th class="w-52 px-6 py-4 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">
                Aksi
              </th>
            </tr>
          </thead>

          <tbody class="divide-y divide-slate-100">
            <tr
              v-for="(kategori, index) in paginatedKategoriAlat"
              :key="kategori.id"
              class="page-reveal group transition duration-150 hover:bg-violet-50/30"
              :style="{ '--stagger-index': index + 6 }"
            >
              <!-- ID -->
              <!-- <td class="px-6 py-4">
                <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg bg-slate-100 px-2 text-xs font-bold text-slate-600">
                  {{ kategori.id }}
                </span>
              </td> -->

              <!-- Nama Kategori -->
              <td class="px-6 py-4">
                <div class="flex items-center gap-3">
                  <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-50 to-violet-100 text-sm font-extrabold text-violet-700 ring-1 ring-violet-100">
                    {{ kategori.nama_kategori?.charAt(0)?.toUpperCase() || '?' }}
                  </div>

                  <div class="min-w-0">
                    <p
                      class="truncate text-sm font-bold text-slate-800"
                      :title="kategori.nama_kategori"
                    >
                      {{ kategori.nama_kategori }}
                    </p>
                    <p class="mt-1 text-xs font-medium text-slate-400">
                      Kategori #{{ rangeStart + index }}
                    </p>
                  </div>
                </div>
              </td>

              <!-- Aksi -->
              <td class="px-6 py-4">
                <div class="flex justify-end gap-2">
                  <button
                    v-if="hasPermission('kategori_alat.edit')"
                    type="button"
                    @click="openEditModal(kategori)"
                    class="rounded-lg border border-indigo-100 bg-indigo-50/50 px-3 py-2 text-xs font-semibold text-indigo-600 transition hover:border-indigo-200 hover:bg-indigo-100"
                  >
                    Edit
                  </button>

                  <button
                    v-if="hasPermission('kategori_alat.delete')"
                    type="button"
                    @click="deleteKategori(kategori)"
                    class="rounded-lg border border-rose-100 bg-rose-50/50 px-3 py-2 text-xs font-semibold text-rose-600 transition hover:border-rose-200 hover:bg-rose-100"
                  >
                    Hapus
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Footer Pagination -->
      <div
        v-if="!loading && kategoriAlat.length > 0"
        class="page-reveal flex flex-col gap-3 border-t border-slate-100 bg-slate-50/50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
        style="--stagger-index: 7"
      >
        <p class="text-xs text-slate-500">
          Menampilkan
          <span class="font-bold text-slate-700">
            {{ rangeStart }}–{{ rangeEnd }}
          </span>
          dari
          <span class="font-bold text-slate-700">
            {{ kategoriAlat.length }}
          </span>
          kategori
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

    <Teleport to="body">
    <!-- Modal Tambah / Edit Kategori -->
    <div
    v-if="showModal"
    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/40 p-4 backdrop-blur-sm"
    @click.self="closeModal"
    >
      <div
        class="page-reveal flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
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
            <span class="text-lg font-bold">
                {{ editingKategori ? '✎' : '+' }}
            </span>
            </div>

            <div>
            <h2 class="text-lg font-semibold text-slate-800">
                {{ editingKategori ? 'Edit Kategori' : 'Tambah Kategori' }}
            </h2>

            <p class="mt-0.5 text-sm text-slate-500">
                {{
                editingKategori
                    ? 'Perbarui informasi kategori alat.'
                    : 'Tambahkan kategori alat baru.'
                }}
            </p>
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
          class="page-reveal flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700"
          style="--stagger-index: 1"
        >
        {{ errorMessage }}
        </div>

        <!-- Body -->
        <form class="overflow-y-auto" @submit.prevent="saveKategori">
        <div class="space-y-6 p-4 sm:p-6">
            <section>
            <div class="mb-4">
                <h3 class="text-sm font-semibold text-slate-800">
                Informasi Kategori
                </h3>

                <p class="mt-1 text-xs text-slate-500">
                Masukkan nama kategori yang akan digunakan untuk mengelompokkan
                equipment.
                </p>
            </div>

            <div>
                <label
                for="nama_kategori"
                class="mb-2 block text-sm font-medium text-slate-700"
                >
                Nama Kategori
                <span class="text-red-500">*</span>
                </label>

                <input
                id="nama_kategori"
                v-model="namaKategori"
                type="text"
                placeholder="Contoh: Laptop"
                class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 disabled:bg-slate-50 disabled:text-slate-400"
                :disabled="saving"
                />

                <p class="mt-2 text-xs text-slate-400">
                Gunakan nama yang singkat dan mudah dikenali.
                </p>
            </div>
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
            :disabled="saving || !namaKategori.trim()"
            >
            {{
                saving
                ? 'Menyimpan...'
                : editingKategori
                    ? 'Simpan Perubahan'
                    : 'Simpan Kategori'
            }}
            </button>
        </div>
        </form>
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