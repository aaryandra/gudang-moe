<script setup>
import { computed, onMounted, onBeforeUnmount, ref, watch } from 'vue'
import api from '../services/api'
import auth from '../services/auth'

const users = ref([])
const loading = ref(true)
const error = ref('')
const search = ref('')
const roleFilter = ref('all')

const showCreateModal = ref(false)
const showEditModal = ref(false)
const saving = ref(false)

const showDeleteModal = ref(false)
const deleting = ref(false)
const selectedUser = ref(null)

const hasPermission = (permission) => {
  const currentUser = auth.getUser()

  return currentUser?.permissions?.includes(permission) ?? false
}

watch(
  [showCreateModal, showEditModal, showDeleteModal],
  ([create, edit, remove]) => {
    const modalTerbuka = create || edit || remove

    document.body.style.overflow = modalTerbuka ? 'hidden' : ''
  }
)

onBeforeUnmount(() => {
  document.body.style.overflow = ''
})

const form = ref({
  name: '',
  email: '',
  password: '',
  no_induk: '',
  telepon: '',
  role: 'peminjam',
})

const formError = ref('')

const fetchUsers = async () => {
  loading.value = true
  error.value = ''

  try {
    const response = await api.get('/users')
    users.value = response.data.data
  } catch (err) {
    console.error('Gagal mengambil data users:', err)

    error.value =
      err.response?.data?.message ||
      'Gagal mengambil data users.'
  } finally {
    loading.value = false
  }
}

const filteredUsers = computed(() => {
  const keyword = search.value.trim().toLowerCase()

  return users.value.filter((user) => {
    const matchesSearch =
      !keyword ||
      user.name?.toLowerCase().includes(keyword) ||
      user.email?.toLowerCase().includes(keyword) ||
      user.no_induk?.toLowerCase().includes(keyword) ||
      user.telepon?.toLowerCase().includes(keyword)

    const matchesRole =
      roleFilter.value === 'all' ||
      user.role === roleFilter.value

    return matchesSearch && matchesRole
  })
})

const itemsPerPage = 10
const currentPage = ref(1)

const totalPages = computed(() =>
  Math.max(1, Math.ceil(filteredUsers.value.length / itemsPerPage))
)

const paginatedUsers = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage

  return filteredUsers.value.slice(start, start + itemsPerPage)
})

const rangeStart = computed(() =>
  filteredUsers.value.length === 0
    ? 0
    : (currentPage.value - 1) * itemsPerPage + 1
)

const rangeEnd = computed(() =>
  Math.min(
    currentPage.value * itemsPerPage,
    filteredUsers.value.length
  )
)

watch(filteredUsers, () => {
  currentPage.value = 1
})

const totalUsers = computed(() => users.value.length)

const totalAdmins = computed(() => {
  return users.value.filter((user) => user.role === 'admin').length
})

const totalPeminjam = computed(() => {
  return users.value.filter((user) => user.role === 'peminjam').length
})

const initials = (name) => {
  if (!name) return '?'

  const parts = name.trim().split(/\s+/)

  if (parts.length === 1) {
    return parts[0].charAt(0).toUpperCase()
  }

  return (
    parts[0].charAt(0) +
    parts[parts.length - 1].charAt(0)
  ).toUpperCase()
}

const roleLabel = (role) => {
  if (role === 'admin') return 'Admin'
  if (role === 'peminjam') return 'Peminjam'

  return role || '-'
}

const openCreateModal = () => {
  if (!hasPermission('user.create')) return
  form.value = {
    name: '',
    email: '',
    password: '',
    no_induk: '',
    telepon: '',
    role: 'peminjam',
  }

  formError.value = ''
  showCreateModal.value = true
}

const closeCreateModal = () => {
  if (saving.value) return

  showCreateModal.value = false
  formError.value = ''
}

const openEditModal = (user) => {
  if (!hasPermission('user.edit')) return
  form.value = {
    id: user.id,
    name: user.name,
    email: user.email,
    password: '',
    no_induk: user.no_induk,
    telepon: user.telepon ?? '',
    role: user.role ?? 'peminjam',
  }

  formError.value = ''
  showEditModal.value = true
}

const closeEditModal = () => {
  if (saving.value) return

  showEditModal.value = false
  formError.value = ''
}

const openDeleteModal = (user) => {
  if (!hasPermission('user.delete')) return

  selectedUser.value = user
  showDeleteModal.value = true
}

const closeDeleteModal = () => {
  if (deleting.value) return

  showDeleteModal.value = false
  selectedUser.value = null
}

const createUser = async () => {
  if (!hasPermission('user.create')) return
  saving.value = true
  formError.value = ''

  try {
    await api.post('/users', form.value)

    await fetchUsers()

    showCreateModal.value = false
    formError.value = ''
  } catch (err) {
    console.error('Gagal menambahkan user:', err)

    const validationErrors = err.response?.data?.errors

    if (validationErrors) {
      formError.value = Object.values(validationErrors)
        .flat()
        .join(' ')
    } else {
      formError.value =
        err.response?.data?.message ||
        'Gagal menambahkan user.'
    }
  } finally {
    saving.value = false
  }
}

const updateUser = async () => {
  if (!hasPermission('user.edit')) return
  saving.value = true
  formError.value = ''

  try {
    const payload = {
      name: form.value.name,
      email: form.value.email,
      no_induk: form.value.no_induk,
      telepon: form.value.telepon,
      role: form.value.role,
    }

    if (form.value.password) {
      payload.password = form.value.password
    }

    await api.put(`/users/${form.value.id}`, payload)

    await fetchUsers()

    showEditModal.value = false
    formError.value = ''
  } catch (err) {
    console.error('Gagal memperbarui user:', err)

    const validationErrors = err.response?.data?.errors

    if (validationErrors) {
      formError.value = Object.values(validationErrors)
        .flat()
        .join(' ')
    } else {
      formError.value =
        err.response?.data?.message ||
        'Gagal memperbarui user.'
    }
  } finally {
    saving.value = false
  }
}

const deleteUser = async () => {
  if (!hasPermission('user.delete')) return
  if (!selectedUser.value) return

  deleting.value = true
  formError.value = ''

  try {
    await api.delete(`/users/${selectedUser.value.id}`)

    await fetchUsers()

    showDeleteModal.value = false
    selectedUser.value = null
  } catch (err) {
    console.error('Gagal menghapus user:', err)

    formError.value =
      err.response?.data?.message ||
      'Gagal menghapus user.'
  } finally {
    deleting.value = false
  }
}

onMounted(() => {
  fetchUsers()
})
</script>

<template>
  <div class="min-w-0">
    <div class="space-y-6">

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
            USER MANAGEMENT
          </div>

          <h1 class="text-2xl font-bold tracking-tight text-white sm:text-3xl">
            Manajemen Users
          </h1>

          <p class="mt-2 max-w-xl text-sm leading-6 text-indigo-100/80">
            Kelola akun pengguna, informasi identitas, dan hak akses dalam sistem Monitoring & Peminjaman Alat.
          </p>
        </div>

        <div class="shrink-0">
          <button
            v-if="hasPermission('user.create')"
            type="button"
            @click="openCreateModal"
            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-indigo-950 shadow-lg shadow-black/10 transition duration-200 hover:-translate-y-0.5 hover:bg-violet-50 focus:outline-none focus:ring-4 focus:ring-white/20 sm:w-auto"
          >
            <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-indigo-100 text-lg leading-none text-indigo-700">+</span>
            Tambah User
          </button>
        </div>
      </div>
    </section>

    <!-- Error -->
    <div
      v-if="error"
      class="page-reveal flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-700"
      style="--stagger-index: 1"
    >
      <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-red-100 font-bold">!</span>
      <div class="flex-1">
        <p class="font-semibold">Terjadi kesalahan</p>
        <p class="mt-0.5">{{ error }}</p>
      </div>
      <button
        type="button"
        @click="fetchUsers"
        class="shrink-0 rounded-lg px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100"
      >
        Coba lagi
      </button>
    </div>

    <!-- Summary Cards -->
    <section class="grid gap-4 sm:grid-cols-3">

      <!-- Total User -->
      <div class="page-reveal group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg" style="--stagger-index: 2">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-slate-500">Total User</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-indigo-600">
              {{ totalUsers }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Seluruh pengguna sistem</p>
          </div>
          <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-xl text-indigo-600">👥</div>
        </div>
        <div class="absolute bottom-0 left-0 h-1 w-full bg-gradient-to-r from-indigo-500 to-violet-500"></div>
      </div>

      <!-- Admin -->
      <div class="page-reveal group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg" style="--stagger-index: 3">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-slate-500">Administrator</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-blue-600">
              {{ totalAdmins }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Pengelola sistem</p>
          </div>
          <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-50 text-xl text-blue-600">♙</div>
        </div>
        <div class="absolute bottom-0 left-0 h-1 w-full bg-gradient-to-r from-blue-400 to-indigo-500"></div>
      </div>

      <!-- Peminjam -->
      <div class="page-reveal group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg" style="--stagger-index: 4">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-sm font-medium text-slate-500">Peminjam</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-emerald-600">
              {{ totalPeminjam }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Pengguna layanan peminjaman</p>
          </div>
          <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-xl text-emerald-600">♧</div>
        </div>
        <div class="absolute bottom-0 left-0 h-1 w-full bg-gradient-to-r from-emerald-400 to-teal-500"></div>
      </div>
    </section>

    <!-- User Table -->
    <section
      class="page-reveal overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm"
      style="--stagger-index: 5"
    >
      <!-- Toolbar -->
      <div class="border-b border-slate-100 px-5 py-5 sm:px-6">
        <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
          <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-50 text-lg text-violet-600">
              ☷
            </div>
            <div>
              <h2 class="text-base font-bold text-slate-800">Daftar Pengguna</h2>
              <p class="mt-0.5 text-xs text-slate-400">
                Informasi akun dan hak akses pengguna
              </p>
            </div>
          </div>

          <div class="grid gap-3 sm:grid-cols-2 xl:flex">
            <!-- Search -->
            <div class="relative sm:col-span-2 xl:w-80">
              <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">⌕</span>
              <input
                v-model="search"
                type="text"
                placeholder="Cari nama, email, no. induk..."
                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pl-10 pr-4 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-violet-400 focus:bg-white focus:ring-4 focus:ring-violet-100"
              />
            </div>

            <!-- Role Filter -->
            <select
              v-model="roleFilter"
              class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-600 outline-none transition focus:border-violet-400 focus:bg-white focus:ring-4 focus:ring-violet-100"
            >
              <option value="all">Semua Role</option>
              <option value="admin">Admin</option>
              <option value="peminjam">Peminjam</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Loading -->
      <div
        v-if="loading"
        class="page-reveal flex flex-col items-center justify-center px-6 py-20"
        style="--stagger-index: 6"
      >
        <div class="h-10 w-10 animate-spin rounded-full border-[3px] border-violet-100 border-t-violet-600"></div>
        <p class="mt-4 text-sm font-medium text-slate-500">Memuat data pengguna...</p>
        <p class="mt-1 text-xs text-slate-400">Mohon tunggu sebentar</p>
      </div>

      <!-- Empty -->
      <div v-else-if="filteredUsers.length === 0" class="px-6 py-20 text-center">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-3xl">
          👤
        </div>
        <h3 class="mt-5 text-base font-bold text-slate-800">
          Tidak ada user ditemukan
        </h3>
        <p class="mx-auto mt-1 max-w-sm text-sm leading-6 text-slate-500">
          Belum ada pengguna yang sesuai dengan pencarian atau filter yang dipilih.
        </p>
        <button
          v-if="search || roleFilter !== 'all'"
          type="button"
          @click="search = ''; roleFilter = 'all'"
          class="mt-4 rounded-xl bg-violet-50 px-4 py-2 text-xs font-semibold text-violet-700 transition hover:bg-violet-100"
        >
          Reset Filter
        </button>
      </div>

      <!-- Table -->
      <div v-else class="overflow-x-auto">
        <table class="w-full min-w-[980px]">
          <thead>
            <tr class="border-b border-slate-100 bg-slate-50/80">
              <th class="px-6 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Pengguna</th>
              <th class="px-5 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Kontak</th>
              <th class="px-5 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">No. Induk</th>
              <th class="px-5 py-4 text-left text-[11px] font-bold uppercase tracking-wider text-slate-400">Role</th>
              <th class="px-6 py-4 text-right text-[11px] font-bold uppercase tracking-wider text-slate-400">Aksi</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-slate-100 bg-white">
            <tr
              v-for="(user, index) in paginatedUsers"
              :key="user.id"
              class="page-reveal group transition duration-150 hover:bg-violet-50/30"
              :style="{ '--stagger-index': Math.min(index, 4) + 7 }"
            >
              <!-- User -->
              <td class="px-6 py-4">
                <div class="flex items-center gap-3">
                  <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-50 to-violet-100 text-sm font-extrabold text-violet-700 ring-1 ring-violet-100">
                    {{ initials(user.name) }}
                  </div>
                  <div class="min-w-0">
                    <p class="max-w-[220px] truncate text-sm font-bold text-slate-800" :title="user.name">
                      {{ user.name }}
                    </p>
                    <p class="mt-1 text-xs font-medium text-slate-400">
                      User ID #{{ user.id }}
                    </p>
                  </div>
                </div>
              </td>

              <!-- Contact -->
              <td class="px-5 py-4">
                <div class="space-y-1">
                  <p class="text-sm font-medium text-slate-700">{{ user.email }}</p>
                  <p class="text-xs text-slate-400">{{ user.telepon || 'Telepon belum diisi' }}</p>
                </div>
              </td>

              <!-- No Induk -->
              <td class="px-5 py-4">
                <span class="inline-flex rounded-lg bg-slate-100 px-2.5 py-1.5 font-mono text-xs font-semibold text-slate-600">
                  {{ user.no_induk || '-' }}
                </span>
              </td>

              <!-- Role -->
              <td class="px-5 py-4">
                <span
                  class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold"
                  :class="user.role === 'admin' ? 'bg-indigo-50 text-indigo-700' : 'bg-emerald-50 text-emerald-700'"
                >
                  <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                  {{ roleLabel(user.role) }}
                </span>
              </td>

              <!-- Actions -->
              <td class="px-6 py-4">
                <div class="flex justify-end gap-2">
                  <button
                    v-if="hasPermission('user.edit')"
                    type="button"
                    @click="openEditModal(user)"
                    class="rounded-lg border border-indigo-100 bg-indigo-50/50 px-3 py-2 text-xs font-semibold text-indigo-600 transition hover:border-indigo-200 hover:bg-indigo-100"
                  >
                    Edit
                  </button>

                  <button
                    v-if="hasPermission('user.delete')"
                    type="button"
                    @click="openDeleteModal(user)"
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
        v-if="!loading && filteredUsers.length > 0"
        class="page-reveal flex flex-col gap-3 border-t border-slate-100 bg-slate-50/50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
        style="--stagger-index: 12"
      >
        <p class="text-xs text-slate-500">
          Menampilkan
          <span class="font-bold text-slate-700">
            {{ rangeStart }}–{{ rangeEnd }}
          </span>
          dari
          <span class="font-bold text-slate-700">
            {{ filteredUsers.length }}
          </span>
          pengguna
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
    <!-- Create User Modal -->
    <div
    v-if="showCreateModal"
    class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/40 p-4 backdrop-blur-sm"
    @click.self="closeCreateModal"
    >
      <div
        class="page-reveal flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
        style="--stagger-index: 0"
      >
        <!-- Header -->
        <div
        class="flex items-start justify-between border-b border-slate-200 px-6 py-5"
        >
        <div>
            <h2 class="text-lg font-semibold text-slate-800">
            Tambah User
            </h2>

            <p class="mt-0.5 text-sm text-slate-500">
            Tambahkan akun pengguna baru ke dalam sistem.
            </p>
        </div>

        <button
            type="button"
            class="flex h-9 w-9 items-center justify-center rounded-lg text-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
            :disabled="saving"
            @click="closeCreateModal"
        >
            ✕
        </button>
        </div>

        <!-- Error -->
        <div
        v-if="formError"
        class="mx-6 mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
        >
        {{ formError }}
        </div>

        <!-- Form -->
        <form
        class="overflow-y-auto px-4 py-5 sm:px-6 sm:py-6"
        @submit.prevent="createUser"
        >
        <div class="space-y-5 mt-5">
            <!-- Informasi Akun -->
            <section>
            <div class="mb-4">
                <h3 class="text-sm font-semibold text-slate-800">
                Informasi Akun
                </h3>

                <p class="mt-1 text-xs text-slate-500">
                Data dasar akun pengguna.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <!-- Nama -->
                <div class="sm:col-span-2">
                <label
                    for="user-name"
                    class="mb-1.5 block text-sm font-medium text-slate-700"
                >
                    Nama
                    <span class="text-red-500">*</span>
                </label>

                <input
                    id="user-name"
                    v-model="form.name"
                    type="text"
                    placeholder="Masukkan nama lengkap"
                    required
                    class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                />
                </div>

                <!-- Email -->
                <div>
                <label
                    for="user-email"
                    class="mb-1.5 block text-sm font-medium text-slate-700"
                >
                    Email
                    <span class="text-red-500">*</span>
                </label>

                <input
                    id="user-email"
                    v-model="form.email"
                    type="email"
                    placeholder="nama@email.com"
                    required
                    class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                />
                </div>

                <!-- Password -->
                <div>
                <label
                    for="user-password"
                    class="mb-1.5 block text-sm font-medium text-slate-700"
                >
                    Password
                    <span class="text-red-500">*</span>
                </label>

                <input
                    id="user-password"
                    v-model="form.password"
                    type="password"
                    placeholder="Minimal 8 karakter"
                    minlength="8"
                    required
                    class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                />
                </div>
            </div>
            </section>

            <!-- Informasi Pengguna -->
            <section>
            <div class="mb-4">
                <h3 class="text-sm font-semibold text-slate-800">
                Informasi Pengguna
                </h3>

                <p class="mt-1 text-xs text-slate-500">
                Identitas dan kontak pengguna.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <!-- No Induk -->
                <div>
                <label
                    for="user-no-induk"
                    class="mb-1.5 block text-sm font-medium text-slate-700"
                >
                    No. Induk
                    <span class="text-red-500">*</span>
                </label>

                <input
                    id="user-no-induk"
                    v-model="form.no_induk"
                    type="text"
                    placeholder="Contoh: USR002"
                    required
                    class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                />
                </div>

                <!-- Telepon -->
                <div>
                <label
                    for="user-telepon"
                    class="mb-1.5 block text-sm font-medium text-slate-700"
                >
                    Telepon
                </label>

                <input
                    id="user-telepon"
                    v-model="form.telepon"
                    type="text"
                    placeholder="Contoh: 081234567890"
                    class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                />
                </div>

                <!-- Role -->
                <div class="sm:col-span-2">
                <label
                    for="user-role"
                    class="mb-1.5 block text-sm font-medium text-slate-700"
                >
                    Role
                    <span class="text-red-500">*</span>
                </label>

                <select
                    id="user-role"
                    v-model="form.role"
                    required
                    class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                >
                    <option value="peminjam">
                    Peminjam
                    </option>

                    <option value="admin">
                    Admin
                    </option>
                </select>
                </div>
            </div>
            </section>
        </div>

        <!-- Footer -->
        <div
            class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 -mx-4 -mb-5 px-4 py-4 sm:-mx-6 sm:-mb-6 sm:flex-row sm:justify-end sm:px-6"
        >
            <button
            type="button"
            class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
            :disabled="saving"
            @click="closeCreateModal"
            >
            Batal
            </button>

            <button
            type="submit"
            class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
            :disabled="saving"
            >
            <span
                v-if="saving"
                class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"
            ></span>

            {{ saving ? 'Menyimpan...' : 'Simpan User' }}
            </button>
        </div>
        </form>
    </div>
    </div>

    <!-- Edit User Modal -->
    <div
    v-if="showEditModal"
    class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/40 p-4 backdrop-blur-sm"
    @click.self="closeEditModal"
    >
      <div
        class="page-reveal flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
        style="--stagger-index: 0"
      >
        <!-- Header -->
        <div
        class="flex items-start justify-between border-b border-slate-200 px-6 py-5"
        >
        <div>
            <h2 class="text-lg font-semibold text-slate-800">
            Edit User
            </h2>

            <p class="mt-0.5 text-sm text-slate-500">
            Perbarui informasi akun pengguna.
            </p>
        </div>

        <button
            type="button"
            class="flex h-9 w-9 items-center justify-center rounded-lg text-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
            :disabled="saving"
            @click="closeEditModal"
        >
            ✕
        </button>
        </div>

        <!-- Error -->
        <div
        v-if="formError"
        class="mx-6 mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
        >
        {{ formError }}
        </div>

        <!-- Form -->
        <form
        class="overflow-y-auto px-6 py-6"
        @submit.prevent="updateUser"
        >
        <div class="mt-5 space-y-5">
            <!-- Informasi Akun -->
            <section>
            <div class="mb-4">
                <h3 class="text-sm font-semibold text-slate-800">
                Informasi Akun
                </h3>

                <p class="mt-1 text-xs text-slate-500">
                Perbarui data dasar akun pengguna.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <!-- Nama -->
                <div class="sm:col-span-2">
                <label
                    for="edit-user-name"
                    class="mb-1.5 block text-sm font-medium text-slate-700"
                >
                    Nama
                    <span class="text-red-500">*</span>
                </label>

                <input
                    id="edit-user-name"
                    v-model="form.name"
                    type="text"
                    placeholder="Masukkan nama lengkap"
                    required
                    class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                />
                </div>

                <!-- Email -->
                <div>
                <label
                    for="edit-user-email"
                    class="mb-1.5 block text-sm font-medium text-slate-700"
                >
                    Email
                    <span class="text-red-500">*</span>
                </label>

                <input
                    id="edit-user-email"
                    v-model="form.email"
                    type="email"
                    placeholder="nama@email.com"
                    required
                    class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                />
                </div>

                <!-- Password -->
                <div>
                <label
                    for="edit-user-password"
                    class="mb-1.5 block text-sm font-medium text-slate-700"
                >
                    Password
                </label>

                <input
                    id="edit-user-password"
                    v-model="form.password"
                    type="password"
                    placeholder="Kosongkan jika tidak diubah"
                    minlength="8"
                    class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                />

                <p class="mt-1.5 text-xs text-slate-400">
                    Isi hanya jika ingin mengganti password.
                </p>
                </div>
            </div>
            </section>

            <!-- Informasi Pengguna -->
            <section>
            <div class="mb-4">
                <h3 class="text-sm font-semibold text-slate-800">
                Informasi Pengguna
                </h3>

                <p class="mt-1 text-xs text-slate-500">
                Perbarui identitas dan kontak pengguna.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <!-- No Induk -->
                <div>
                <label
                    for="edit-user-no-induk"
                    class="mb-1.5 block text-sm font-medium text-slate-700"
                >
                    No. Induk
                    <span class="text-red-500">*</span>
                </label>

                <input
                    id="edit-user-no-induk"
                    v-model="form.no_induk"
                    type="text"
                    placeholder="Contoh: USR002"
                    required
                    class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                />
                </div>

                <!-- Telepon -->
                <div>
                <label
                    for="edit-user-telepon"
                    class="mb-1.5 block text-sm font-medium text-slate-700"
                >
                    Telepon
                </label>

                <input
                    id="edit-user-telepon"
                    v-model="form.telepon"
                    type="text"
                    placeholder="Contoh: 081234567890"
                    class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                />
                </div>

                <!-- Role -->
                <div class="sm:col-span-2">
                <label
                    for="edit-user-role"
                    class="mb-1.5 block text-sm font-medium text-slate-700"
                >
                    Role
                    <span class="text-red-500">*</span>
                </label>

                <select
                    id="edit-user-role"
                    v-model="form.role"
                    required
                    class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                >
                    <option value="peminjam">
                    Peminjam
                    </option>

                    <option value="admin">
                    Admin
                    </option>
                </select>
                </div>
            </div>
            </section>
        </div>

        <!-- Footer -->
        <div
            class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 -mx-4 -mb-5 px-4 py-4 sm:-mx-6 sm:-mb-6 sm:flex-row sm:justify-end sm:px-6"
        >
            <button
            type="button"
            class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
            :disabled="saving"
            @click="closeEditModal"
            >
            Batal
            </button>

            <button
            type="submit"
            class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
            :disabled="saving"
            >
            <span
                v-if="saving"
                class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"
            ></span>

            {{ saving ? 'Menyimpan...' : 'Simpan Perubahan' }}
            </button>
        </div>
        </form>
    </div>
    </div>

    <!-- Delete User Confirmation Modal -->
    <div
    v-if="showDeleteModal && selectedUser"
    class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/40 p-4 backdrop-blur-sm"
    @click.self="closeDeleteModal"
    >
      <div
        class="page-reveal w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl"
        style="--stagger-index: 0"
      >
        <!-- Header -->
        <div class="px-6 pt-6 mt-6">
        <div class="flex items-start gap-4">
            <div
            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600"
            >
            <span class="text-lg font-bold">!</span>
            </div>

            <div>
            <h2 class="text-lg font-semibold text-slate-800">
                Hapus User
            </h2>

            <p class="mt-1 text-sm leading-6 text-slate-500">
                Apakah Anda yakin ingin menghapus user ini?
            </p>
            </div>
        </div>
        </div>

        <!-- User Information -->
        <div class="mx-4 mt-5 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 sm:mx-6">
        <p class="text-sm font-semibold text-slate-800">
            {{ selectedUser.name }}
        </p>

        <p class="mt-1 text-xs text-slate-500">
            {{ selectedUser.email }}
        </p>

        <div class="mt-2 flex flex-wrap gap-2">
            <span
            class="rounded-full bg-white px-2.5 py-1 text-xs font-medium text-slate-600 ring-1 ring-slate-200"
            >
            {{ selectedUser.no_induk }}
            </span>

            <span
            class="rounded-full bg-white px-2.5 py-1 text-xs font-medium text-slate-600 ring-1 ring-slate-200"
            >
            {{ roleLabel(selectedUser.role) }}
            </span>
        </div>
        </div>

        <!-- Warning -->
        <div
        class="mx-4 mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 sm:mx-6"
        >
        <p class="text-xs leading-5 text-red-700">
            Data user yang dihapus tidak dapat digunakan kembali.
        </p>
        </div>

        <!-- Footer -->
        <div
        class="mt-6 flex flex-col-reverse gap-3 border-t border-slate-200 bg-slate-50 px-4 py-4 sm:flex-row sm:justify-end sm:px-6"
        >
        <button
            type="button"
            :disabled="deleting"
            class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
            @click="closeDeleteModal"
        >
            Batal
        </button>

        <button
            type="button"
            :disabled="deleting"
            class="inline-flex items-center justify-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-60"
            @click="deleteUser"
        >
            <span
            v-if="deleting"
            class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"
            ></span>

            {{ deleting ? 'Menghapus...' : 'Hapus User' }}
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