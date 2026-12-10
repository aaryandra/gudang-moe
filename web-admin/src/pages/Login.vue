
<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '../services/api'
import auth from '../services/auth'

const email = ref('')
const password = ref('')
const errorMessage = ref('')
const loading = ref(false)
const showPassword = ref(false)

const router = useRouter()

const resetLogin = () => {
  email.value = ''
  password.value = ''
  errorMessage.value = ''
}

const fillAdmin = () => {
  email.value = 'admin@example.com'
  password.value = 'password'
  errorMessage.value = ''
}

const fillPeminjam = () => {
  email.value = 'airin@test.id'
  password.value = 'password'
  errorMessage.value = ''
}

const login = async () => {
  errorMessage.value = ''
  loading.value = true

  try {
    const response = await api.post('/login', {
      email: email.value,
      password: password.value,
      platform: 'web-admin',
    })

    const token = response.data.data.token

    localStorage.setItem('token', token)

    const me = await auth.getMe()

    auth.setUser(me)

    console.log('Login berhasil:', response.data)
    console.log('User aktif:', me)

    router.push({ name: 'dashboard' })
  } catch (error) {
    console.error('Login gagal:', error)

    errorMessage.value =
      error.response?.data?.message || 'Login gagal. Periksa email dan password Anda.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <main class="login-page relative min-h-screen overflow-hidden bg-slate-50">

    <!-- Background decoration -->
    <div class="pointer-events-none absolute inset-0 overflow-hidden">
      <div class="absolute -left-40 -top-40 h-96 w-96 rounded-full bg-violet-300/30 blur-3xl"></div>
      <div class="absolute -bottom-40 right-0 h-96 w-96 rounded-full bg-cyan-300/30 blur-3xl"></div>
    </div>

    <div class="relative mx-auto flex min-h-screen max-w-[1600px] items-center p-4 sm:p-6 lg:p-10">

      <div class="grid w-full overflow-hidden rounded-[30px] bg-white shadow-2xl shadow-indigo-950/10 lg:min-h-0 lg:grid-cols-[1.12fr_0.88fr]">

        <!-- LEFT: BRANDING & ILLUSTRATION -->
        <section class="relative hidden overflow-hidden bg-gradient-to-br from-indigo-950 via-violet-900 to-blue-800 p-8 text-white lg:flex lg:flex-col lg:justify-between xl:p-10">

          <!-- Abstract waves -->
          <div class="absolute -right-32 -top-32 h-[500px] w-[500px] rounded-full border-[70px] border-white/[0.04]"></div>
          <div class="absolute -bottom-48 -left-32 h-[600px] w-[600px] rounded-full border-[90px] border-cyan-300/[0.08]"></div>
          <div class="absolute right-0 top-0 h-full w-full bg-gradient-to-tr from-transparent via-violet-500/10 to-cyan-400/20"></div>

          <!-- Branding & Status -->
          <div class="relative z-10 flex items-center justify-between gap-4">
            <!-- Branding -->
            <div class="flex items-center gap-3">
              <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-xl border border-white/20 bg-white/10 p-0.5 shadow-sm transition-all duration-300 group-hover:scale-105">
                <img
                  src="/gudang-moe-logo.png"
                  alt="GUDANG-MOE"
                  class="h-full w-full object-contain"
                />
              </div>

              <div>
                <p class="text-lg font-bold tracking-wide">GUDANG-MOE</p>
                <p class="text-[10px] font-medium tracking-[0.3em] text-cyan-200">MANAGEMENT SYSTEM</p>
              </div>
            </div>

            <!-- Smart Equipment Management -->
            <div class="inline-flex shrink-0 items-center gap-2 rounded-full border border-cyan-200/20 bg-cyan-200/10 px-4 py-2 text-xs font-semibold tracking-wide text-cyan-100">
              <span class="h-2 w-2 animate-pulse rounded-full bg-cyan-300"></span>
              SMART EQUIPMENT MANAGEMENT
            </div>
          </div>

          <!-- Main content -->
          <div class="relative z-10 my-10">

            <!-- <h1 class="max-w-xl text-4xl font-extrabold leading-tight tracking-tight xl:text-5xl">
              Manage Your
              <span class="bg-gradient-to-r from-cyan-300 via-sky-300 to-violet-300 bg-clip-text text-transparent">
                Equipment
              </span>
              <br />
              With Confidence.
            </h1> -->

            <h1 class="whitespace-nowrap text-3xl font-extrabold leading-tight tracking-tight xl:text-4xl">
              Manage Your
              <span class="bg-gradient-to-r from-cyan-300 via-sky-300 to-violet-300 bg-clip-text text-transparent">
                Equipment
              </span>
              With Confidence.
            </h1>

            <!-- <p class="mt-6 max-w-lg text-sm leading-7 text-indigo-100/80 xl:text-base">
              Kelola inventaris, pantau kondisi alat, dan atur proses peminjaman dalam satu sistem yang terintegrasi.
            </p> -->

            <!-- Dashboard illustration -->
            <div class="relative mx-auto mt-12 max-w-[520px]">

              <!-- Glow -->
              <div class="absolute inset-10 rounded-full bg-cyan-400/20 blur-3xl"></div>

              <!-- Main dashboard card -->
              <div class="relative rounded-2xl border border-white/20 bg-white/10 p-4 shadow-2xl shadow-indigo-950/40 backdrop-blur-xl">

                <div class="mb-5 flex items-center justify-between">
                  <div>
                    <p class="text-xs text-indigo-200">Overview</p>
                    <p class="mt-1 text-sm font-bold">Equipment Dashboard</p>
                  </div>
                  <div class="flex gap-1.5">
                    <span class="h-2 w-2 rounded-full bg-rose-300"></span>
                    <span class="h-2 w-2 rounded-full bg-amber-300"></span>
                    <span class="h-2 w-2 rounded-full bg-emerald-300"></span>
                  </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                  <div class="rounded-xl border border-white/10 bg-white/10 p-3">
                    <div class="mb-3 flex h-8 w-8 items-center justify-center rounded-lg bg-cyan-400/20 text-cyan-200">
                      <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 7.5 12 3l9 4.5-9 4.5-9-4.5Z"/>
                        <path d="M3 12l9 4.5 9-4.5"/>
                      </svg>
                    </div>
                    <p class="text-[10px] text-indigo-200">Total Alat</p>
                    <p class="mt-1 text-xl font-bold">128</p>
                  </div>

                  <div class="rounded-xl border border-white/10 bg-white/10 p-3">
                    <div class="mb-3 flex h-8 w-8 items-center justify-center rounded-lg bg-violet-400/20 text-violet-200">
                      <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 11 12 14 22 4"/>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                      </svg>
                    </div>
                    <p class="text-[10px] text-indigo-200">Dipinjam</p>
                    <p class="mt-1 text-xl font-bold">24</p>
                  </div>

                  <div class="rounded-xl border border-white/10 bg-white/10 p-3">
                    <div class="mb-3 flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-400/20 text-emerald-200">
                      <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 6 9 17l-5-5"/>
                      </svg>
                    </div>
                    <p class="text-[10px] text-indigo-200">Tersedia</p>
                    <p class="mt-1 text-xl font-bold">104</p>
                  </div>
                </div>

                <!-- Illustration chart -->
                <div class="mt-4 rounded-xl border border-white/10 bg-indigo-950/30 p-4">
                  <div class="mb-4 flex items-center justify-between">
                    <p class="text-xs font-semibold">Equipment Activity</p>
                    <span class="rounded-md bg-cyan-300/10 px-2 py-1 text-[9px] text-cyan-200">Weekly</span>
                  </div>

                  <div class="flex h-28 items-end justify-around gap-3">
                    <div class="h-[35%] w-full rounded-t-md bg-gradient-to-t from-violet-500 to-violet-300"></div>
                    <div class="h-[60%] w-full rounded-t-md bg-gradient-to-t from-blue-500 to-blue-300"></div>
                    <div class="h-[45%] w-full rounded-t-md bg-gradient-to-t from-cyan-500 to-cyan-300"></div>
                    <div class="h-[85%] w-full rounded-t-md bg-gradient-to-t from-violet-500 to-violet-300"></div>
                    <div class="h-[65%] w-full rounded-t-md bg-gradient-to-t from-blue-500 to-blue-300"></div>
                    <div class="h-[95%] w-full rounded-t-md bg-gradient-to-t from-cyan-500 to-cyan-300"></div>
                    <div class="h-[55%] w-full rounded-t-md bg-gradient-to-t from-violet-500 to-violet-300"></div>
                  </div>

                  <div class="mt-3 flex justify-between text-[9px] text-indigo-300">
                    <span>Mon</span>
                    <span>Tue</span>
                    <span>Wed</span>
                    <span>Thu</span>
                    <span>Fri</span>
                    <span>Sat</span>
                    <span>Sun</span>
                  </div>
                </div>
              </div>

              <!-- Floating status card -->
              <div class="absolute -right-5 top-1/3 hidden rounded-xl border border-white/20 bg-white/15 p-3 shadow-xl backdrop-blur-xl sm:block">
                <div class="flex items-center gap-2">
                  <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-400/20 text-emerald-200">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="m5 12 4 4L19 6"/>
                    </svg>
                  </div>
                  <div>
                    <p class="text-[10px] text-indigo-200">System Status</p>
                    <p class="text-xs font-bold text-white">All Systems Active</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Footer -->
          <!-- <div class="relative z-10 flex items-center justify-between border-t border-white/15 pt-5 text-[11px] text-indigo-200/70">
            <span>Equipment Management System</span>
            <span>Secure Admin Access</span>
          </div> -->
        </section>

        <!-- RIGHT: LOGIN FORM -->
        <section class="relative flex flex-col justify-center overflow-hidden px-6 py-12 sm:px-12 lg:px-12 xl:px-16">

          <!-- Decorative background -->
          <div class="pointer-events-none absolute -right-24 -top-24 h-64 w-64 rounded-full bg-violet-100/70 blur-3xl"></div>
          <div class="pointer-events-none absolute -bottom-24 -left-24 h-64 w-64 rounded-full bg-cyan-100/70 blur-3xl"></div>

          <div class="relative z-10 mx-auto w-full max-w-md">

            <!-- Mobile branding -->
            <div class="mb-12 flex items-center gap-3 lg:hidden">
              <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-violet-600 to-blue-600 text-white shadow-lg shadow-violet-300/50">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <path d="M3 7.5 12 3l9 4.5-9 4.5-9-4.5Z"/>
                  <path d="M3 12l9 4.5 9-4.5"/>
                </svg>
              </div>
              <div>
                <p class="font-extrabold tracking-wide text-slate-800">EQUIPMENT</p>
                <p class="text-[9px] font-semibold tracking-[0.25em] text-violet-600">MANAGEMENT SYSTEM</p>
              </div>
            </div>

            <div class="mb-9">
              <div class="mb-5 inline-flex items-center gap-2 rounded-full bg-violet-50 px-3 py-1.5 text-xs font-semibold text-violet-700">
                <span class="h-2 w-2 rounded-full bg-violet-500"></span>
                ADMINISTRATOR PORTAL
              </div>

              <h2 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                Sign
                <span class="bg-gradient-to-r from-violet-600 to-blue-600 bg-clip-text text-transparent">In</span>
              </h2>

              <p class="mt-3 text-sm leading-6 text-slate-500">
                Masuk untuk mengakses dan mengelola sistem monitoring peralatan.
              </p>
            </div>

            <form class="space-y-5" @submit.prevent="login">

              <!-- Email -->
              <div>
                <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">
                  Email Address
                </label>

                <div class="group relative">
                  <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400 transition group-focus-within:text-violet-600">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                      <rect x="3" y="5" width="18" height="14" rx="2"/>
                      <path d="m3 7 9 6 9-6"/>
                    </svg>
                  </div>

                  <input
                    id="email"
                    v-model="email"
                    type="email"
                    autocomplete="username"
                    required
                    placeholder="admin@example.com"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-3.5 pl-12 pr-4 text-sm text-slate-800 outline-none transition duration-200 placeholder:text-slate-400 hover:border-violet-200 focus:border-violet-500 focus:bg-white focus:ring-4 focus:ring-violet-100"
                  />
                </div>
              </div>

              <!-- Password -->
              <div>
                <div class="mb-2 flex items-center justify-between">
                  <label for="password" class="block text-sm font-semibold text-slate-700">
                    Password
                  </label>
                </div>

                <div class="group relative">
                  <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400 transition group-focus-within:text-violet-600">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                      <rect x="4" y="10" width="16" height="11" rx="2"/>
                      <path d="M8 10V7a4 4 0 1 1 8 0v3"/>
                    </svg>
                  </div>

                  <input
                    id="password"
                    v-model="password"
                    :type="showPassword ? 'text' : 'password'"
                    autocomplete="current-password"
                    required
                    placeholder="Masukkan password"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-3.5 pl-12 pr-12 text-sm text-slate-800 outline-none transition duration-200 placeholder:text-slate-400 hover:border-violet-200 focus:border-violet-500 focus:bg-white focus:ring-4 focus:ring-violet-100"
                  />

                  <button
                    type="button"
                    @click="showPassword = !showPassword"
                    class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 transition hover:text-violet-600"
                    :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                  >
                    <svg v-if="!showPassword" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                      <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                      <circle cx="12" cy="12" r="3"/>
                    </svg>
                    <svg v-else class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                      <path d="m3 3 18 18"/>
                      <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                      <path d="M9.9 5.2A11 11 0 0 1 12 5c6.5 0 10 7 10 7a15 15 0 0 1-3 3.8M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7c1.2 0 2.3-.3 3.3-.7"/>
                    </svg>
                  </button>
                </div>
              </div>

              <!-- Error -->
              <div
                v-if="errorMessage"
                class="flex items-start gap-3 rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-sm text-red-600"
                role="alert"
              >
                <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="12" cy="12" r="10"/>
                  <path d="M12 8v4m0 4h.01"/>
                </svg>
                <span>{{ errorMessage }}</span>
              </div>

              <!-- Submit -->
              <button
                type="submit"
                :disabled="loading"
                class="group relative flex w-full items-center justify-center gap-3 overflow-hidden rounded-xl bg-gradient-to-r from-violet-600 via-indigo-600 to-blue-600 px-5 py-4 text-sm font-bold text-white shadow-lg shadow-indigo-300/40 transition duration-300 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-indigo-300/50 disabled:cursor-not-allowed disabled:opacity-60"
              >
                <span class="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/20 to-transparent transition duration-700 group-hover:translate-x-full"></span>

                <span class="relative">
                  {{ loading ? 'Signing In...' : 'Sign In to Dashboard' }}
                </span>

                <svg v-if="!loading" class="relative h-4 w-4 transition group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M5 12h14m-7-7 7 7-7 7"/>
                </svg>

                <svg v-else class="relative h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none">
                  <circle class="opacity-30" cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3"/>
                  <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                </svg>
              </button>
            </form>

            <!-- Development helper -->
            <div class="mt-8 rounded-xl border border-amber-200/80 bg-amber-50/70 p-4">
              <div class="flex items-start gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-600">
                  <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M12 3 2 21h20L12 3Z"/>
                    <path d="M12 9v4m0 4h.01"/>
                  </svg>
                </div>

                <div class="min-w-0 flex-1">
                  <p class="text-xs font-bold text-amber-900">Development Helper</p>
                  <p class="mt-1 text-xs leading-5 text-amber-800/80">
                    Fitur ini digunakan untuk membantu pengujian login selama proses pengembangan.
                  </p>

                  <div class="mt-3 grid grid-cols-2 gap-2">
                    <button
                      type="button"
                      @click="resetLogin"
                      class="rounded-lg border border-amber-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-amber-100"
                    >
                      Reset
                    </button>

                    <button
                      type="button"
                      @click="fillAdmin"
                      class="rounded-lg bg-violet-500 px-3 py-2 text-xs font-semibold text-white transition hover:bg-violet-600"
                    >
                      Fill Admin
                    </button>

                    <!-- <button
                      type="button"
                      @click="fillPeminjam"
                      class="rounded-lg bg-violet-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-violet-700"
                    >
                      Fill Peminjam
                    </button> -->
                  </div>
                </div>
              </div>
            </div>

            <div class="mt-8 flex items-center justify-center gap-2 text-center text-xs text-slate-400">
              <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <rect x="4" y="10" width="16" height="11" rx="2"/>
                <path d="M8 10V7a4 4 0 1 1 8 0v3"/>
              </svg>
              Secure access for authorized administrators
            </div>
          </div>
        </section>
      </div>
    </div>
  </main>
</template>