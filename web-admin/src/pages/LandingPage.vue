<script setup>
import { onMounted, onUnmounted, nextTick, ref } from 'vue'
import { RouterLink } from 'vue-router'

const isScrolled = ref(false)
const mobileMenuOpen = ref(false)
const activeSection = ref('beranda')

const features = [
  {
    number: '01',
    title: 'Manajemen Inventaris',
    description:
      'Kelola data peralatan, kategori, status, dan kondisi inventaris dalam satu tempat.',
    icon: 'inventory',
    color: 'indigo',
  },
  {
    number: '02',
    title: 'Peminjaman',
    description:
      'Atur proses pengajuan, persetujuan, serah terima, hingga pengembalian peralatan.',
    icon: 'borrowing',
    color: 'violet',
  },
  {
    number: '03',
    title: 'Monitoring',
    description:
      'Pantau aktivitas peminjaman dan informasi kondisi peralatan dengan lebih mudah.',
    icon: 'monitoring',
    color: 'blue',
  },
  {
    number: '04',
    title: 'Manajemen Pengguna',
    description:
      'Lihat informasi pengguna dan kelola akses sesuai peran serta hak akses sistem.',
    icon: 'users',
    color: 'purple',
  },
]

const navigationItems = [
  { label: 'Beranda', href: '#beranda' },
  { label: 'Fitur', href: '#fitur' },
  { label: 'Aplikasi', href: '#aplikasi' },
  { label: 'Tentang', href: '#tentang' },
]

const featureCards = ref([])
let revealObserver = null
let scrollRevealObserver = null

const handleScroll = () => {
  const scrollPosition = window.scrollY + 160

  // Efek navbar ketika halaman digulir
  isScrolled.value = window.scrollY > 20

  // Tentukan section aktif berdasarkan posisi section
  let currentSection = 'beranda'

  navigationItems.forEach((item) => {
    const sectionId = item.href.slice(1)
    const section = document.getElementById(sectionId)

    if (!section) return

    const sectionTop =
      section.getBoundingClientRect().top + window.scrollY

    if (sectionTop <= scrollPosition) {
      currentSection = sectionId
    }
  })

  activeSection.value = currentSection
}

const setActiveSection = (section) => {
  activeSection.value = section
}

const closeMobileMenu = () => {
  mobileMenuOpen.value = false
}

onMounted(async () => {
  window.addEventListener('scroll', handleScroll, { passive: true })
  handleScroll()

  await nextTick()

  // Feature cards scroll reveal
  revealObserver = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible')
          revealObserver.unobserve(entry.target)
        }
      })
    },
    {
      threshold: 0.15,
    },
  )

  featureCards.value.forEach((card) => {
    if (card) revealObserver.observe(card)
  })

  scrollRevealObserver = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible')
          scrollRevealObserver.unobserve(entry.target)
        }
      })
    },
    {
      threshold: 0.12,
      rootMargin: '0px 0px -40px 0px',
    },
  )

  document.querySelectorAll('[data-scroll-reveal]').forEach((element) => {
    scrollRevealObserver.observe(element)
  })
})

onUnmounted(() => {
  window.removeEventListener('scroll', handleScroll)

  revealObserver?.disconnect()
  scrollRevealObserver?.disconnect()
})
</script>

<template>
  <div class="landing-page min-h-screen overflow-hidden bg-slate-50 text-slate-800">

    <!-- NAVBAR -->
    <header
      class="fixed inset-x-0 top-0 z-50 transition-all duration-300"
      :class="
        isScrolled
          ? 'border-b border-white/20 bg-white/90 shadow-lg shadow-indigo-950/5 backdrop-blur-xl'
          : 'bg-transparent'
      "
    >
      <nav
        class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 sm:px-8 lg:px-10"
      >
        <!-- Logo -->
        <a
          href="#beranda"
          class="group flex items-center gap-3"
          @click="closeMobileMenu"
        >
          <div
            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-white/20 bg-white/10 p-0.5 shadow-sm transition-all duration-300 group-hover:scale-105"
          >
            <img
              src="/gudang-moe-logo.png"
              alt="GUDANG-MOE Logo"
              class="h-full w-full rounded-lg object-cover"
            />
          </div>

          <div>
            <h1
              class="text-lg font-extrabold tracking-wide transition-colors"
              :class="isScrolled ? 'text-indigo-950' : 'text-white'"
            >
              GUDANG-MOE
            </h1>

            <p
              class="text-[9px] font-semibold tracking-[0.2em]"
              :class="isScrolled ? 'text-slate-500' : 'text-indigo-100'"
            >
              EQUIPMENT MANAGEMENT
            </p>
          </div>
        </a>

        <!-- Desktop Navigation -->
        <div class="hidden items-center gap-3 md:flex">
          <div
            class="flex items-center gap-1 rounded-full border p-1.5 backdrop-blur-xl transition-all duration-300"
            :class="
              isScrolled
                ? 'border-slate-200/80 bg-white/80 shadow-sm'
                : 'border-white/20 bg-white/10'
            "
          >
            <a
              v-for="item in navigationItems"
              :key="item.label"
              :href="item.href"
              @click="setActiveSection(item.href.slice(1))"
              class="relative rounded-full px-4 py-2 text-sm font-semibold transition-all duration-300"
              :class="
                activeSection === item.href.slice(1)
                  ? isScrolled
                    ? 'bg-indigo-950 text-white shadow-md shadow-indigo-950/15'
                    : 'bg-white/20 text-white shadow-inner shadow-white/10'
                  : isScrolled
                    ? 'text-slate-600 hover:bg-violet-50 hover:text-violet-700'
                    : 'text-indigo-100 hover:bg-white/10 hover:text-white'
              "
            >
              {{ item.label }}
            </a>
          </div>

          <RouterLink
            to="/login"
            target="_blank"
            rel="noopener noreferrer"
            class="group inline-flex items-center gap-2 rounded-full bg-gradient-to-r from-violet-600 to-indigo-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-indigo-950/20 transition-all duration-300 hover:-translate-y-0.5 hover:from-violet-500 hover:to-indigo-500 hover:shadow-xl"
          >
            Masuk Web Admin
            <span
              class="transition-transform duration-300 group-hover:translate-x-1"
            >
              →
            </span>
          </RouterLink>
        </div>

        <!-- Mobile Menu Button -->
        <button
          class="flex h-10 w-10 items-center justify-center rounded-xl transition md:hidden"
          :class="
            isScrolled
              ? 'bg-indigo-50 text-indigo-950'
              : 'bg-white/15 text-white'
          "
          aria-label="Buka menu navigasi"
          :aria-expanded="mobileMenuOpen"
          @click="mobileMenuOpen = !mobileMenuOpen"
        >
          <svg
            v-if="!mobileMenuOpen"
            xmlns="http://www.w3.org/2000/svg"
            class="h-6 w-6"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="2"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              d="M4 6h16M4 12h16M4 18h16"
            />
          </svg>

          <svg
            v-else
            xmlns="http://www.w3.org/2000/svg"
            class="h-6 w-6"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="2"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              d="M6 18L18 6M6 6l12 12"
            />
          </svg>
        </button>
      </nav>

      <!-- Mobile Navigation -->
      <div
        v-if="mobileMenuOpen"
        class="border-t border-slate-100/80 bg-white/95 px-5 py-5 shadow-xl backdrop-blur-xl md:hidden"
      >
        <div class="flex flex-col gap-2">
          <a
            v-for="item in navigationItems"
            :key="item.label"
            :href="item.href"
            @click="
              setActiveSection(item.href.slice(1));
              closeMobileMenu();
            "
            class="flex items-center justify-between rounded-xl px-4 py-3 text-sm font-semibold transition-all duration-200"
            :class="
              activeSection === item.href.slice(1)
                ? 'bg-violet-50 text-violet-700'
                : 'text-slate-600 hover:bg-violet-50 hover:text-violet-700'
            "
          >
            {{ item.label }}

            <span
              v-if="activeSection === item.href.slice(1)"
              class="h-2 w-2 rounded-full bg-violet-600"
            ></span>
          </a>

          <RouterLink
            to="/login"
            target="_blank"
            rel="noopener noreferrer"
            class="mt-2 flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-violet-600 to-indigo-600 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-indigo-950/15 transition-all duration-300 hover:from-violet-500 hover:to-indigo-500"
            @click="closeMobileMenu"
          >
            Masuk Web Admin
            <span>→</span>
          </RouterLink>
        </div>
      </div>
    </header>

    <!-- HERO SECTION -->
    <section
      id="beranda"
      class="hero-section relative flex min-h-[720px] items-center overflow-hidden bg-gradient-to-br from-indigo-950 via-violet-950 to-blue-900 pt-28 sm:min-h-[760px]"
    >
      <!-- Background Decorations -->
      <div class="pointer-events-none absolute inset-0 overflow-hidden">
        <div class="hero-orb hero-orb-one"></div>
        <div class="hero-orb hero-orb-two"></div>
        <div class="hero-grid"></div>

        <div
          class="absolute -right-40 -top-40 h-[500px] w-[500px] rounded-full border border-white/10"
        ></div>

        <div
          class="absolute -right-20 -top-20 h-[350px] w-[350px] rounded-full border border-white/10"
        ></div>
      </div>

      <div
        class="relative z-10 mx-auto grid w-full max-w-7xl items-center gap-16 px-5 py-20 sm:px-8 lg:grid-cols-2 lg:px-10 lg:py-24"
      >
        <!-- Hero Content -->
        <div class="hero-content max-w-2xl">
          <div
            class="hero-item mb-7 inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-2 backdrop-blur-md"
          >
            <span class="h-2 w-2 animate-pulse rounded-full bg-emerald-400"></span>

            <span
              class="text-xs font-semibold tracking-wide text-indigo-100 sm:text-sm"
            >
              Integrated Equipment Management System
            </span>
          </div>

          <h2
            class="hero-item text-4xl font-extrabold leading-[1.15] tracking-tight text-white sm:text-5xl lg:text-6xl"
          >
            Kelola Peralatan
            <span class="hero-gradient-text block">Lebih Mudah</span>
            dan Terorganisir.
          </h2>

          <p
            class="hero-item mt-7 max-w-xl text-base leading-8 text-indigo-100/85 sm:text-lg"
          >
            GUDANG-MOE membantu mengelola inventaris, memantau kondisi peralatan,
            dan mengatur proses peminjaman dalam satu sistem yang terintegrasi.
          </p>

          <div class="hero-item mt-10 flex flex-col gap-4 sm:flex-row">
            <RouterLink
              to="/login"
              target="_blank"
              rel="noopener noreferrer"
              class="group inline-flex items-center justify-center gap-3 rounded-xl bg-white px-7 py-4 text-sm font-bold text-indigo-950 shadow-xl shadow-black/10 transition duration-300 hover:-translate-y-1 hover:bg-indigo-50 hover:shadow-2xl"
            >
              Masuk Web Admin

              <span
                class="transition-transform duration-300 group-hover:translate-x-1"
              >
                →
              </span>
            </RouterLink>

            <a
              href="#download"
              class="group inline-flex items-center justify-center gap-3 rounded-xl border border-white/30 bg-white/10 px-7 py-4 text-sm font-bold text-white backdrop-blur-md transition duration-300 hover:-translate-y-1 hover:bg-white/20"
            >
              <svg
                xmlns="http://www.w3.org/2000/svg"
                class="h-5 w-5 transition-transform duration-300 ease-out group-hover:translate-y-0.5 group-hover:scale-110"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="2"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3"
                />
              </svg>

              Unduh Aplikasi
            </a>
          </div>

          <div
            class="hero-item mt-12 flex flex-wrap items-center gap-x-8 gap-y-4 border-t border-white/15 pt-7"
          >
            <div>
              <p class="text-sm font-bold text-white">Inventaris</p>
              <p class="mt-1 text-xs text-indigo-200">
                Pengelolaan terpusat
              </p>
            </div>

            <div class="h-9 w-px bg-white/20"></div>

            <div>
              <p class="text-sm font-bold text-white">Peminjaman</p>
              <p class="mt-1 text-xs text-indigo-200">
                Alur lebih teratur
              </p>
            </div>

            <div class="h-9 w-px bg-white/20"></div>

            <div>
              <p class="text-sm font-bold text-white">Monitoring</p>
              <p class="mt-1 text-xs text-indigo-200">
                Informasi lebih mudah
              </p>
            </div>
          </div>
        </div>

        <!-- Hero Illustration -->
        <div class="hero-visual relative mx-auto w-full max-w-xl lg:ml-auto">
          <div
            class="visual-glow absolute inset-10 rounded-full bg-violet-500/30 blur-[90px]"
          ></div>

          <div class="floating-visual relative">
            <!-- Main Dashboard Preview -->
            <div
              class="rounded-3xl border border-white/20 bg-white/10 p-3 shadow-2xl shadow-black/30 backdrop-blur-xl sm:p-5"
            >
              <div class="overflow-hidden rounded-2xl bg-slate-50 shadow-inner">
                <!-- Preview Header -->
                <div
                  class="flex items-center justify-between border-b border-slate-200 bg-white px-5 py-4"
                >
                  <div class="flex items-center gap-3">
                    <img
                      src="/gudang-moe-logo.png"
                      alt=""
                      class="h-9 w-9 rounded-lg"
                    />

                    <div>
                      <p
                        class="text-xs font-extrabold tracking-wide text-indigo-950"
                      >
                        GUDANG-MOE
                      </p>
                      <p class="text-[9px] text-slate-400">
                        Equipment Management
                      </p>
                    </div>
                  </div>

                  <div class="flex gap-1.5">
                    <span class="h-2 w-2 rounded-full bg-red-400"></span>
                    <span class="h-2 w-2 rounded-full bg-amber-400"></span>
                    <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                  </div>
                </div>

                <!-- Preview Body -->
                <div class="p-5 sm:p-6">
                  <div class="mb-5 flex items-center justify-between">
                    <div>
                      <p class="text-[10px] font-medium text-slate-400">
                        OVERVIEW
                      </p>
                      <h3 class="mt-1 text-lg font-extrabold text-slate-800">
                        Dashboard
                      </h3>
                    </div>

                    <div
                      class="rounded-lg bg-violet-50 px-3 py-2 text-[10px] font-bold text-violet-700"
                    >
                      Admin Panel
                    </div>
                  </div>

                  <!-- Illustrative Cards -->
                  <div class="grid grid-cols-2 gap-3">
                    <div
                      class="rounded-xl border border-slate-100 bg-white p-4 shadow-sm"
                    >
                      <div
                        class="mb-3 flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-50 text-indigo-700"
                      >
                        <svg
                          xmlns="http://www.w3.org/2000/svg"
                          class="h-5 w-5"
                          fill="none"
                          viewBox="0 0 24 24"
                          stroke="currentColor"
                          stroke-width="1.8"
                        >
                          <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M3 7l9-4 9 4-9 4-9-4zm0 0v10l9 4 9-4V7M12 11v10"
                          />
                        </svg>
                      </div>

                      <p class="text-[10px] text-slate-400">Inventaris</p>
                      <p class="mt-1 text-sm font-extrabold text-slate-800">
                        Data Peralatan
                      </p>

                      <div
                        class="mt-3 h-1.5 overflow-hidden rounded-full bg-indigo-50"
                      >
                        <div
                          class="h-full w-3/4 rounded-full bg-indigo-500"
                        ></div>
                      </div>
                    </div>

                    <div
                      class="rounded-xl border border-slate-100 bg-white p-4 shadow-sm"
                    >
                      <div
                        class="mb-3 flex h-9 w-9 items-center justify-center rounded-lg bg-violet-50 text-violet-700"
                      >
                        <svg
                          xmlns="http://www.w3.org/2000/svg"
                          class="h-5 w-5"
                          fill="none"
                          viewBox="0 0 24 24"
                          stroke="currentColor"
                          stroke-width="1.8"
                        >
                          <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v13H4V6a1 1 0 011-1z"
                          />
                        </svg>
                      </div>

                      <p class="text-[10px] text-slate-400">Peminjaman</p>
                      <p class="mt-1 text-sm font-extrabold text-slate-800">
                        Kelola Transaksi
                      </p>

                      <div
                        class="mt-3 h-1.5 overflow-hidden rounded-full bg-violet-50"
                      >
                        <div
                          class="h-full w-2/3 rounded-full bg-violet-500"
                        ></div>
                      </div>
                    </div>
                  </div>

                  <!-- Preview Activity -->
                  <div
                    class="mt-4 rounded-xl border border-slate-100 bg-white p-4 shadow-sm"
                  >
                    <div class="mb-4 flex items-center justify-between">
                      <p class="text-xs font-bold text-slate-700">
                        Ringkasan Sistem
                      </p>

                      <span class="text-[9px] font-semibold text-violet-600">
                        Preview
                      </span>
                    </div>

                    <div class="space-y-3">
                      <div
                        v-for="(item, index) in [
                          {
                            label: 'Manajemen Inventaris',
                            width: 'w-full',
                            color: 'bg-indigo-500',
                          },
                          {
                            label: 'Proses Peminjaman',
                            width: 'w-4/5',
                            color: 'bg-violet-500',
                          },
                          {
                            label: 'Monitoring Peralatan',
                            width: 'w-3/5',
                            color: 'bg-blue-500',
                          },
                        ]"
                        :key="item.label"
                      >
                        <div class="mb-1.5 flex items-center justify-between">
                          <span class="text-[10px] font-medium text-slate-500">
                            {{ item.label }}
                          </span>

                          <span class="text-[9px] text-slate-400">
                            0{{ index + 1 }}
                          </span>
                        </div>

                        <div
                          class="h-1.5 overflow-hidden rounded-full bg-slate-100"
                        >
                          <div
                            class="preview-bar h-full rounded-full"
                            :class="[item.width, item.color]"
                            :style="{
                              animationDelay: `${index * 0.25}s`,
                            }"
                          ></div>
                        </div>
                      </div>
                    </div>
                  </div>

                  <div
                    class="mt-4 flex items-center justify-between rounded-xl bg-indigo-950 px-4 py-3"
                  >
                    <div>
                      <p class="text-[10px] font-bold text-white">
                        GUDANG-MOE
                      </p>
                      <p class="mt-0.5 text-[9px] text-indigo-200">
                        Manage Your Equipment With Confidence.
                      </p>
                    </div>

                    <div
                      class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/15 text-white"
                    >
                      <svg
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
                          d="M5 12h14m-6-6l6 6-6 6"
                        />
                      </svg>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Floating Badge -->
            <div
              class="floating-badge absolute -left-5 top-1/4 hidden items-center gap-3 rounded-2xl border border-white/30 bg-white/95 p-3 shadow-xl sm:flex"
            >
              <div
                class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"
              >
                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  class="h-5 w-5"
                  fill="none"
                  viewBox="0 0 24 24"
                  stroke="currentColor"
                  stroke-width="2"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M5 13l4 4L19 7"
                  />
                </svg>
              </div>

              <div>
                <p class="text-[10px] font-bold text-slate-800">
                  Terintegrasi
                </p>
                <p class="text-[9px] text-slate-500">
                  Satu sistem pengelolaan
                </p>
              </div>
            </div>

            <!-- Floating Icon -->
            <div
              class="floating-icon absolute -right-4 bottom-1/4 hidden h-14 w-14 items-center justify-center rounded-2xl border border-white/30 bg-white/95 text-violet-700 shadow-xl sm:flex"
            >
              <svg
                xmlns="http://www.w3.org/2000/svg"
                class="h-7 w-7"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="1.8"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M4 19V5m0 14h16M8 15l3-4 3 2 5-7"
                />
              </svg>
            </div>
          </div>
        </div>
      </div>

      <!-- Bottom Wave -->
      <div
        class="absolute bottom-0 left-0 h-16 w-full bg-slate-50"
        style="clip-path: ellipse(65% 45% at 50% 100%)"
      ></div>
    </section>

    <!-- FEATURES SECTION -->
    <section
      id="fitur"
      class="relative overflow-hidden bg-slate-50 px-5 py-24 sm:px-8 lg:px-10 lg:py-32"
    >
      <!-- Background Decoration -->
      <div
        class="pointer-events-none absolute -left-40 top-20 h-80 w-80 rounded-full bg-indigo-200/30 blur-3xl"
      ></div>

      <div
        class="pointer-events-none absolute -right-40 bottom-10 h-80 w-80 rounded-full bg-violet-200/30 blur-3xl"
      ></div>

      <div class="relative mx-auto max-w-7xl">
        <!-- Section Heading -->
        <div
          class="scroll-reveal mx-auto mb-16 max-w-2xl text-center"
          data-scroll-reveal
        >
          <div
            class="mb-5 inline-flex items-center gap-2 rounded-full border border-violet-100 bg-violet-50 px-4 py-2"
          >
            <span class="h-2 w-2 rounded-full bg-violet-600"></span>

            <span
              class="text-xs font-bold uppercase tracking-widest text-violet-700"
            >
              Fitur Utama
            </span>
          </div>

          <h2
            class="text-3xl font-extrabold leading-tight tracking-tight text-indigo-950 sm:text-4xl lg:text-5xl"
          >
            Semua Kebutuhan dalam

            <span
              class="block bg-gradient-to-r from-violet-600 to-blue-600 bg-clip-text text-transparent"
            >
              Satu Sistem
            </span>
          </h2>

          <p class="mt-6 text-sm leading-7 text-slate-500 sm:text-base">
            GUDANG-MOE menyediakan berbagai fitur untuk membantu pengelolaan
            inventaris dan proses peminjaman peralatan menjadi lebih terstruktur.
          </p>
        </div>

        <!-- Feature Cards -->
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
          <article
            v-for="(feature, index) in features"
            :key="feature.number"
            :ref="
              (el) => {
                if (el) featureCards[index] = el
              }
            "
            class="feature-card group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-7 shadow-sm transition-all duration-300 hover:-translate-y-2 hover:border-violet-200 hover:shadow-xl hover:shadow-indigo-950/5"
            :style="{ transitionDelay: `${index * 100}ms` }"
          >
            <!-- Decorative Number -->
            <span
              class="absolute right-6 top-5 text-5xl font-black tracking-tighter text-slate-100 transition-colors duration-300 group-hover:text-violet-100"
            >
              {{ feature.number }}
            </span>

            <!-- Icon -->
            <div
              class="relative mb-7 flex h-14 w-14 items-center justify-center rounded-2xl transition-all duration-300 group-hover:scale-110 group-hover:rotate-3"
              :class="{
                'bg-indigo-50 text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white':
                  feature.color === 'indigo',
                'bg-violet-50 text-violet-600 group-hover:bg-violet-600 group-hover:text-white':
                  feature.color === 'violet',
                'bg-blue-50 text-blue-600 group-hover:bg-blue-600 group-hover:text-white':
                  feature.color === 'blue',
                'bg-purple-50 text-purple-600 group-hover:bg-purple-600 group-hover:text-white':
                  feature.color === 'purple',
              }"
            >
              <!-- Inventory -->
              <svg
                v-if="feature.icon === 'inventory'"
                xmlns="http://www.w3.org/2000/svg"
                class="h-7 w-7"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="1.8"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M3 7l9-4 9 4-9 4-9-4zm0 0v10l9 4 9-4V7M12 11v10"
                />
              </svg>

              <!-- Borrowing -->
              <svg
                v-else-if="feature.icon === 'borrowing'"
                xmlns="http://www.w3.org/2000/svg"
                class="h-7 w-7"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="1.8"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v13H4V6a1 1 0 011-1z"
                />
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M8 15l2 2 5-5"
                />
              </svg>

              <!-- Monitoring -->
              <svg
                v-else-if="feature.icon === 'monitoring'"
                xmlns="http://www.w3.org/2000/svg"
                class="h-7 w-7"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="1.8"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M3 3v18h18M7 14l4-4 4 3 6-8"
                />
              </svg>

              <!-- Users -->
              <svg
                v-else
                xmlns="http://www.w3.org/2000/svg"
                class="h-7 w-7"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="1.8"
              >
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  d="M16 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2m16 0v-2a4 4 0 00-3-3.87M14 3.13a4 4 0 010 7.75M14 7a4 4 0 11-8 0 4 4 0 018 0z"
                />
              </svg>
            </div>

            <!-- Card Content -->
            <h3
              class="mb-3 text-lg font-extrabold text-indigo-950 transition-colors duration-300 group-hover:text-violet-700"
            >
              {{ feature.title }}
            </h3>

            <p class="text-sm leading-7 text-slate-500">
              {{ feature.description }}
            </p>

            <!-- Bottom Accent -->
            <div
              class="mt-7 h-1 w-10 rounded-full bg-gradient-to-r from-indigo-500 to-violet-500 transition-all duration-300 group-hover:w-full"
            ></div>
          </article>
        </div>

        <!-- Bottom Message -->
        <div
          class="scroll-reveal mt-14 flex flex-col items-center justify-center gap-3 text-center sm:flex-row"
          data-scroll-reveal
        >
          <div class="flex -space-x-2">
            <span
              class="flex h-9 w-9 items-center justify-center rounded-full border-2 border-slate-50 bg-indigo-100 text-indigo-700"
            >
              <svg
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
                  d="M5 13l4 4L19 7"
                />
              </svg>
            </span>

            <span
              class="flex h-9 w-9 items-center justify-center rounded-full border-2 border-slate-50 bg-violet-100 text-violet-700"
            >
              <svg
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
                  d="M12 3v18m9-9H3"
                />
              </svg>
            </span>
          </div>

          <p class="text-sm text-slate-500">
            Dirancang untuk membantu pengelolaan peralatan menjadi lebih efisien.
          </p>
        </div>
      </div>
    </section>

    <!-- APPLICATION SECTION -->
    <section
      id="aplikasi"
      class="relative overflow-hidden bg-white px-5 py-24 sm:px-8 lg:px-10 lg:py-32"
    >
      <!-- Background Decoration -->
      <div
        class="pointer-events-none absolute -left-40 top-20 h-80 w-80 rounded-full bg-indigo-200/30 blur-3xl"
      ></div>

      <div
        class="pointer-events-none absolute -right-40 bottom-10 h-80 w-80 rounded-full bg-violet-200/30 blur-3xl"
      ></div>

      <div class="relative mx-auto max-w-7xl">
        <!-- Section Heading -->
        <div class="scroll-reveal mx-auto mb-16 max-w-3xl text-center" data-scroll-reveal>
          <div
            class="mb-5 inline-flex items-center gap-2 rounded-full border border-violet-100 bg-violet-50 px-4 py-2"
          >
            <span class="h-2 w-2 rounded-full bg-violet-600"></span>
            <span
              class="text-xs font-bold uppercase tracking-widest text-violet-700"
            >
              Application Showcase
            </span>
          </div>

          <h2
            class="text-3xl font-extrabold leading-tight tracking-tight text-indigo-950 sm:text-4xl lg:text-5xl"
          >
            Kenali Aplikasi
            <span
              class="block bg-gradient-to-r from-violet-600 to-blue-600 bg-clip-text text-transparent"
            >
              GUDANG-MOE
            </span>
          </h2>

          <p class="mt-6 text-sm leading-8 text-slate-500 sm:text-base">
            Satu sistem terintegrasi untuk membantu pengelolaan inventaris
            dan peminjaman peralatan melalui Web Admin dan aplikasi mobile.
          </p>
        </div>

        <!-- WEB ADMIN -->
        <div class="scroll-reveal mb-24" data-scroll-reveal>
          <div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
              <div class="mb-3 flex items-center gap-2 text-violet-700">
                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  class="h-5 w-5"
                  fill="none"
                  viewBox="0 0 24 24"
                  stroke="currentColor"
                  stroke-width="1.8"
                >
                  <rect x="3" y="4" width="18" height="14" rx="2" />
                  <path d="M8 21h8m-4-3v3" />
                </svg>
                <span class="text-xs font-bold uppercase tracking-widest">
                  Web Platform
                </span>
              </div>

              <h3 class="text-2xl font-extrabold text-indigo-950 sm:text-3xl">
                Web Admin
              </h3>
              <p class="mt-2 text-sm text-slate-500">
                Pengelolaan inventaris dan aktivitas peminjaman secara terpusat.
              </p>
            </div>

            <span
              class="w-fit rounded-full border border-indigo-100 bg-indigo-50 px-4 py-2 text-xs font-semibold text-indigo-700"
            >
              Desktop Interface
            </span>
          </div>

          <!-- Main Dashboard -->
          <div
            class="group overflow-hidden rounded-2xl border border-slate-200 bg-white p-2 shadow-lg shadow-indigo-950/5 transition duration-300 hover:-translate-y-1 hover:shadow-xl sm:p-3"
          >
            <div
              class="mb-2 flex items-center justify-between px-2 py-2"
            >
              <div class="flex items-center gap-2">
                <span class="h-2.5 w-2.5 rounded-full bg-red-400"></span>
                <span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span>
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
              </div>
              <span class="text-[10px] font-medium text-slate-400">
                GUDANG-MOE / Dashboard
              </span>
            </div>

            <img
              src="/images/aplikasi/web-dashboard.png"
              alt="Dashboard Web Admin GUDANG-MOE"
              class="h-auto w-full rounded-lg border border-slate-100 object-contain"
              loading="lazy"
            />

            <div class="px-3 py-4">
              <h4 class="font-bold text-indigo-950">
                Dashboard Web Admin
              </h4>
              <p class="mt-1 text-xs leading-6 text-slate-500">
                Ringkasan aktivitas peminjaman dan informasi inventaris.
              </p>
            </div>
          </div>

          <!-- Supporting Screenshots -->
          <div class="mt-5 grid gap-5 md:grid-cols-2">
            <article
              class="group overflow-hidden rounded-2xl border border-slate-200 bg-white p-2 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg sm:p-3"
            >
              <img
                src="/images/aplikasi/web-alat.png"
                alt="Halaman Manajemen Alat Web Admin"
                class="h-auto w-full rounded-lg border border-slate-100 object-contain"
                loading="lazy"
              />

              <div class="px-3 py-4">
                <h4 class="font-bold text-indigo-950">
                  Manajemen Inventaris
                </h4>
                <p class="mt-1 text-xs leading-6 text-slate-500">
                  Pengelolaan data alat, kategori, status, dan kondisi peralatan.
                </p>
              </div>
            </article>

            <article
              class="group overflow-hidden rounded-2xl border border-slate-200 bg-white p-2 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg sm:p-3"
            >
              <img
                src="/images/aplikasi/web-peminjaman.png"
                alt="Halaman Peminjaman Web Admin"
                class="h-auto w-full rounded-lg border border-slate-100 object-contain"
                loading="lazy"
              />

              <div class="px-3 py-4">
                <h4 class="font-bold text-indigo-950">
                  Manajemen Peminjaman
                </h4>
                <p class="mt-1 text-xs leading-6 text-slate-500">
                  Pemantauan dan pengelolaan proses transaksi peminjaman.
                </p>
              </div>
            </article>
          </div>
        </div>

        <!-- MOBILE APP -->
        <div class="scroll-reveal" data-scroll-reveal>
          <div class="mb-10 text-center">
            <div class="mb-3 flex items-center justify-center gap-2 text-violet-700">
              <svg
                xmlns="http://www.w3.org/2000/svg"
                class="h-5 w-5"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="1.8"
              >
                <rect x="6" y="2" width="12" height="20" rx="2" />
                <path d="M11 18h2" />
              </svg>
              <span class="text-xs font-bold uppercase tracking-widest">
                Mobile Platform
              </span>
            </div>

            <h3 class="text-2xl font-extrabold text-indigo-950 sm:text-3xl">
              Mobile App
            </h3>
            <p class="mx-auto mt-2 max-w-xl text-sm leading-7 text-slate-500">
              Akses informasi inventaris dan peminjaman dengan lebih praktis
              melalui perangkat Android.
            </p>
          </div>

          <!-- Mobile Screenshots -->
          <div class="mx-auto grid max-w-5xl grid-cols-1 gap-10 sm:grid-cols-3 sm:gap-6">
            <!-- Dashboard -->
            <article class="flex flex-col items-center">
              <div
                class="w-full max-w-[230px] rounded-[2rem] border border-slate-200 bg-slate-100 p-2 shadow-xl shadow-indigo-950/10 transition duration-300 hover:-translate-y-2 hover:shadow-2xl"
              >
                <div class="overflow-hidden rounded-[1.55rem] bg-white">
                  <img
                    src="/images/aplikasi/mobile-dashboard.jpeg"
                    alt="Dashboard Mobile GUDANG-MOE"
                    class="h-auto w-full object-contain"
                    loading="lazy"
                  />
                </div>
              </div>

              <h4 class="mt-5 font-bold text-indigo-950">
                Dashboard
              </h4>
              <p class="mt-1 text-center text-xs text-slate-500">
                Ringkasan aktivitas pengguna.
              </p>
            </article>

            <!-- Inventaris -->
            <article class="flex flex-col items-center">
              <div
                class="w-full max-w-[230px] rounded-[2rem] border border-slate-200 bg-slate-100 p-2 shadow-xl shadow-indigo-950/10 transition duration-300 hover:-translate-y-2 hover:shadow-2xl"
              >
                <div class="overflow-hidden rounded-[1.55rem] bg-white">
                  <img
                    src="/images/aplikasi/mobile-inventaris.jpeg"
                    alt="Inventaris Mobile GUDANG-MOE"
                    class="h-auto w-full object-contain"
                    loading="lazy"
                  />
                </div>
              </div>

              <h4 class="mt-5 font-bold text-indigo-950">
                Inventaris
              </h4>
              <p class="mt-1 text-center text-xs text-slate-500">
                Informasi dan pencarian peralatan.
              </p>
            </article>

            <!-- Peminjaman -->
            <article class="flex flex-col items-center">
              <div
                class="w-full max-w-[230px] rounded-[2rem] border border-slate-200 bg-slate-100 p-2 shadow-xl shadow-indigo-950/10 transition duration-300 hover:-translate-y-2 hover:shadow-2xl"
              >
                <div class="overflow-hidden rounded-[1.55rem] bg-white">
                  <img
                    src="/images/aplikasi/mobile-peminjaman.jpeg"
                    alt="Peminjaman Mobile GUDANG-MOE"
                    class="h-auto w-full object-contain"
                    loading="lazy"
                  />
                </div>
              </div>

              <h4 class="mt-5 font-bold text-indigo-950">
                Peminjaman
              </h4>
              <p class="mt-1 text-center text-xs text-slate-500">
                Pengajuan dan pemantauan peminjaman.
              </p>
            </article>
          </div>
        </div>
      </div>
    </section>

    <!-- ABOUT SECTION -->
    <section
    id="tentang"
    class="relative overflow-hidden bg-slate-50 px-5 py-24 sm:px-8 lg:px-10 lg:py-32"
    >
      <!-- Background Decoration -->
      <div
          class="pointer-events-none absolute -left-40 top-10 h-96 w-96 rounded-full bg-indigo-200/30 blur-3xl"
      ></div>

      <div
          class="pointer-events-none absolute -right-40 bottom-0 h-96 w-96 rounded-full bg-violet-200/30 blur-3xl"
      ></div>

      <div class="relative mx-auto max-w-7xl">
        <!-- Heading -->
        <div class="scroll-reveal mx-auto mb-16 max-w-3xl text-center" data-scroll-reveal>
          <div
              class="mb-5 inline-flex items-center gap-2 rounded-full border border-violet-100 bg-violet-50 px-4 py-2"
          >
              <span class="h-2 w-2 rounded-full bg-violet-600"></span>

              <span
              class="text-xs font-bold uppercase tracking-widest text-violet-700"
              >
              Tentang Kami
              </span>
          </div>

          <h2
              class="text-3xl font-extrabold leading-tight tracking-tight text-indigo-950 sm:text-4xl lg:text-5xl"
          >
              Mengenal
              <span
              class="bg-gradient-to-r from-violet-600 to-blue-600 bg-clip-text text-transparent"
              >
              GUDANG-MOE
              </span>
          </h2>

          <p class="mt-6 text-sm leading-8 text-slate-500 sm:text-base">
              Sistem informasi manajemen peralatan yang dirancang untuk membantu
              proses pengelolaan inventaris dan peminjaman menjadi lebih terstruktur,
              transparan, dan terintegrasi.
          </p>
        </div>

          <!-- About Content -->
          <div class="grid items-center gap-12 lg:grid-cols-2 lg:gap-20">
            <!-- Visual -->
            <div class="scroll-reveal relative mx-auto w-full max-w-lg" data-scroll-reveal>
              <div class="absolute inset-8 rounded-full bg-gradient-to-br from-indigo-200/70 to-violet-200/70 blur-3xl"></div>

              <div
                class="relative overflow-hidden rounded-3xl border border-white bg-gradient-to-br from-indigo-950 via-violet-950 to-blue-900 p-8 shadow-2xl shadow-indigo-950/15 sm:p-12"
              >
                <div class="absolute -right-16 -top-16 h-56 w-56 rounded-full border border-white/10"></div>
                <div class="absolute -right-8 -top-8 h-40 w-40 rounded-full border border-white/10"></div>

                <div class="relative">
                  <div
                  class="mx-auto flex h-24 w-24 items-center justify-center rounded-3xl border border-white/20 bg-white/10 p-2 shadow-xl backdrop-blur-md sm:h-28 sm:w-28"
                  >
                    <img
                      src="/gudang-moe-logo.png"
                      alt="Logo GUDANG-MOE"
                      class="h-full w-full rounded-2xl object-cover"
                    />
                  </div>

                  <div class="mt-8 text-center">
                    <h3 class="text-2xl font-extrabold tracking-wide text-white sm:text-3xl">
                        GUDANG-MOE
                    </h3>

                    <p class="mt-3 text-xs font-medium leading-6 text-indigo-200 sm:text-sm">
                        Manage Your Equipment With Confidence.
                    </p>
                  </div>

                  <div class="mt-10 grid grid-cols-3 gap-3">
                    <div class="rounded-xl border border-white/10 bg-white/10 p-3 text-center backdrop-blur-sm">
                      <p class="text-xs font-bold text-white sm:text-sm">
                      Inventaris
                      </p>
                      <p class="mt-1 text-[9px] text-indigo-200">
                      Terorganisir
                      </p>
                    </div>

                    <div class="rounded-xl border border-white/10 bg-white/10 p-3 text-center backdrop-blur-sm">
                      <p class="text-xs font-bold text-white sm:text-sm">
                      Peminjaman
                      </p>
                      <p class="mt-1 text-[9px] text-indigo-200">
                      Terstruktur
                      </p>
                    </div>

                    <div class="rounded-xl border border-white/10 bg-white/10 p-3 text-center backdrop-blur-sm">
                      <p class="text-xs font-bold text-white sm:text-sm">
                      Monitoring
                      </p>
                      <p class="mt-1 text-[9px] text-indigo-200">
                      Terpantau
                      </p>
                    </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Description -->
          <div class="scroll-reveal max-w-xl" data-scroll-reveal>
            <span class="text-xs font-bold uppercase tracking-[0.2em] text-violet-600">
            Mengenai Sistem
            </span>

            <h3 class="mt-4 text-2xl font-extrabold leading-snug text-indigo-950 sm:text-3xl">
            Satu Platform untuk Pengelolaan Peralatan yang Lebih Baik
            </h3>

            <p class="mt-6 text-sm leading-8 text-slate-500 sm:text-base">
            GUDANG-MOE merupakan sistem informasi yang dikembangkan untuk
            mempermudah pengelolaan data peralatan, pencatatan peminjaman,
            serta pemantauan aktivitas inventaris dalam satu platform.
            </p>

            <p class="mt-4 text-sm leading-8 text-slate-500 sm:text-base">
            Dengan mengintegrasikan Web Admin dan aplikasi mobile Android,
            GUDANG-MOE menyediakan akses informasi yang lebih praktis bagi
            administrator maupun pengguna.
            </p>

            <!-- Core Values -->
            <div class="scroll-reveal mt-9 space-y-5" data-scroll-reveal>
              <div class="flex items-start gap-4">
                  <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                    <span class="text-sm font-extrabold">01</span>
                  </div>

                  <div>
                    <h4 class="font-bold text-indigo-950">
                        Pengelolaan Terpusat
                    </h4>
                    <p class="mt-1 text-sm leading-6 text-slate-500">
                        Informasi inventaris tersimpan dan dikelola dalam satu sistem.
                    </p>
                  </div>
              </div>

              <div class="flex items-start gap-4">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-violet-700">
                  <span class="text-sm font-extrabold">02</span>
                </div>

                <div>
                  <h4 class="font-bold text-indigo-950">
                      Proses Lebih Terstruktur
                  </h4>
                  <p class="mt-1 text-sm leading-6 text-slate-500">
                      Alur peminjaman dan pengembalian memiliki tahapan yang jelas.
                  </p>
                </div>
              </div>

              <div class="flex items-start gap-4">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                <span class="text-sm font-extrabold">03</span>
                </div>

                <div>
                <h4 class="font-bold text-indigo-950">
                    Informasi Terintegrasi
                </h4>
                <p class="mt-1 text-sm leading-6 text-slate-500">
                    Web Admin dan aplikasi mobile terhubung melalui satu sistem.
                </p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- FOOTER SECTION -->
    <footer class="relative overflow-hidden bg-[#17134B] px-5 pb-8 pt-16 text-white sm:px-8 lg:px-10">
    <!-- Background Decoration -->
    <div class="pointer-events-none absolute -right-32 -top-32 h-80 w-80 rounded-full bg-violet-600/20 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-40 -left-32 h-80 w-80 rounded-full bg-blue-500/15 blur-3xl"></div>

    <div class="relative mx-auto max-w-7xl">
        <div
          class="scroll-reveal grid grid-cols-1 gap-12 border-b border-white/10 pb-12 md:grid-cols-3 lg:grid-cols-[1.5fr_1fr_1.5fr]"
          data-scroll-reveal
        >

          <!-- Brand -->
          <div class="max-w-sm">
            <div class="mb-5 flex items-center gap-3">
            <div class="flex h-12 w-12 items-center justify-center rounded-xl border border-white/20 bg-white/10 p-0.5">
                <img
                src="/gudang-moe-logo.png"
                alt="GUDANG-MOE Logo"
                class="h-full w-full rounded-lg object-cover"
                />
            </div>

            <div>
                <h3 class="text-lg font-bold tracking-wide">GUDANG-MOE</h3>
                <p class="text-xs text-indigo-200">Equipment Management System</p>
            </div>
            </div>

            <p class="text-sm leading-7 text-indigo-100/70">
            Sistem manajemen inventaris dan peminjaman peralatan
            yang membantu pengelolaan menjadi lebih terstruktur,
            efisien, dan terintegrasi.
            </p>
        </div>

        <!-- Navigation -->
        <div class="md:justify-self-center">
        <h3 class="mb-5 text-sm font-semibold uppercase tracking-wider text-white">
            Navigasi
        </h3>

        <ul class="space-y-3">
            <li v-for="item in navigationItems" :key="item.href">
            <a
                :href="item.href"
                @click="setActiveSection(item.href.slice(1))"
                class="inline-flex text-sm text-indigo-100/70 transition-colors duration-200 hover:text-white"
            >
                {{ item.label }}
            </a>
            </li>
        </ul>
        </div>

        <!-- Information -->
        <div>
            <h3 class="mb-5 text-sm font-semibold uppercase tracking-wider text-white">
            Tentang Sistem
            </h3>

            <p class="text-sm leading-7 text-indigo-100/70">
            GUDANG-MOE dirancang untuk mendukung pengelolaan
            inventaris, peminjaman, pemantauan, dan informasi
            pengguna dalam satu sistem.
            </p>

            <p class="mt-5 text-sm font-medium text-violet-300">
            Manage Your Equipment With Confidence.
            </p>
        </div>
        </div>

        <!-- Copyright -->
        <div class="flex flex-col items-center justify-between gap-3 pt-7 text-center sm:flex-row sm:text-left">
        <p class="text-xs text-indigo-200/60">
            © {{ new Date().getFullYear() }} GUDANG-MOE. All rights reserved.
        </p>

        <p class="text-xs text-indigo-200/60">
            Equipment Management System
        </p>
        </div>
    </div>
    </footer>
  </div>
</template>

<style scoped>
.landing-page {
  font-family: inherit;
  scroll-behavior: smooth;
}

.hero-grid {
  position: absolute;
  inset: 0;
  opacity: 0.13;
  background-image:
    linear-gradient(rgba(255, 255, 255, 0.12) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255, 255, 255, 0.12) 1px, transparent 1px);
  background-size: 55px 55px;
  mask-image: linear-gradient(to bottom, black, transparent 90%);
}

.hero-orb {
  position: absolute;
  border-radius: 9999px;
  filter: blur(2px);
  pointer-events: none;
}

.hero-orb-one {
  width: 350px;
  height: 350px;
  top: 10%;
  left: -180px;
  background: rgba(99, 102, 241, 0.18);
  animation: orbFloat 12s ease-in-out infinite alternate;
}

.hero-orb-two {
  width: 300px;
  height: 300px;
  right: -100px;
  bottom: 0;
  background: rgba(139, 92, 246, 0.2);
  animation: orbFloat 15s ease-in-out infinite alternate-reverse;
}

.hero-item {
  opacity: 0;
  animation: fadeUp 0.8s ease forwards;
}

.hero-item:nth-child(1) {
  animation-delay: 0.1s;
}

.hero-item:nth-child(2) {
  animation-delay: 0.25s;
}

.hero-item:nth-child(3) {
  animation-delay: 0.4s;
}

.hero-item:nth-child(4) {
  animation-delay: 0.55s;
}

.hero-item:nth-child(5) {
  animation-delay: 0.7s;
}

.hero-gradient-text {
  background: linear-gradient(90deg, #c4b5fd, #93c5fd, #e0e7ff);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}

.hero-visual {
  opacity: 0;
  animation: fadeScale 0.9s 0.35s ease forwards;
}

.floating-visual {
  animation: floating 6s ease-in-out infinite;
}

.floating-badge {
  animation: floating 5s ease-in-out infinite;
  animation-delay: 0.5s;
}

.floating-icon {
  animation: floating 5.5s ease-in-out infinite reverse;
}

.preview-bar {
  transform-origin: left;
  animation: barReveal 1.2s ease both;
}

@keyframes fadeUp {
  from {
    opacity: 0;
    transform: translateY(25px);
  }

  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes fadeScale {
  from {
    opacity: 0;
    transform: translateY(25px) scale(0.96);
  }

  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

@keyframes floating {
  0%,
  100% {
    transform: translateY(0);
  }

  50% {
    transform: translateY(-12px);
  }
}

@keyframes orbFloat {
  from {
    transform: translate(0, 0) scale(1);
  }

  to {
    transform: translate(35px, -25px) scale(1.12);
  }
}

@keyframes barReveal {
  from {
    transform: scaleX(0);
  }

  to {
    transform: scaleX(1);
  }
}

/* Feature Scroll Reveal */
.feature-card {
  opacity: 0;
  transform: translateY(35px);
  transition:
    opacity 0.7s ease,
    transform 0.7s ease,
    box-shadow 0.3s ease,
    border-color 0.3s ease;
}

.feature-card.is-visible {
  opacity: 1;
  transform: translateY(0);
}

.feature-card.is-visible:hover {
  transform: translateY(-8px);
}

/* General Scroll Reveal */
.scroll-reveal {
  opacity: 0;
  transform: translateY(28px);
  transition:
    opacity 0.75s ease,
    transform 0.75s cubic-bezier(0.22, 1, 0.36, 1);
}

.scroll-reveal.is-visible {
  opacity: 1;
  transform: translateY(0);
}

/* Reduced Motion */
@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    scroll-behavior: auto !important;
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.01ms !important;
  }

  .feature-card {
    opacity: 1;
    transform: none;
    transition: none;
  }

  .scroll-reveal {
    opacity: 1;
    transform: none;
    transition: none;
  }
}
</style>
