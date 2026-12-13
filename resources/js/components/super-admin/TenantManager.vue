<template>
  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white dark:bg-gray-800 p-5 rounded-xl shadow-sm border border-slate-200 dark:border-gray-700">
      <form method="GET" :action="routes.index" class="flex flex-wrap items-center gap-3 flex-1">
        <input
          type="text"
          name="search"
          v-model="filterSearch"
          placeholder="Cari nama sekolah atau kode..."
          class="rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 text-sm focus:border-emerald-500 focus:ring-emerald-500 w-full sm:w-64"
        />
        <select
          name="level"
          v-model="filterLevel"
          class="rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm focus:border-emerald-500 focus:ring-emerald-500"
        >
          <option value="">Semua Jenjang</option>
          <option v-for="lvl in levels" :key="lvl" :value="lvl">{{ lvl }}</option>
        </select>
        <button
          type="submit"
          class="px-4 py-2 rounded-lg bg-slate-800 dark:bg-slate-700 text-white text-sm font-medium hover:bg-slate-700 dark:hover:bg-slate-600 transition"
        >
          Filter
        </button>
      </form>

      <button
        type="button"
        @click="openCreate"
        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition shadow-sm"
      >
        <PhPlus :size="16" weight="bold" />
        Tambah Sekolah
      </button>
    </div>

    <div v-if="errorMessage" class="px-4 py-3 rounded-lg bg-rose-50 dark:bg-rose-900/40 border border-rose-200 dark:border-rose-800 text-sm text-rose-700 dark:text-rose-300">
      {{ errorMessage }}
      <button type="button" @click="errorMessage = ''" class="ml-2 font-bold">&times;</button>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-slate-200 dark:border-gray-700 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-700 text-sm">
          <thead class="bg-slate-50 dark:bg-gray-900 text-slate-600 dark:text-gray-400 uppercase text-xs font-semibold">
            <tr>
              <th class="px-5 py-3 text-left">Sekolah</th>
              <th class="px-5 py-3 text-left">Kode / NPSN</th>
              <th class="px-5 py-3 text-left">Jenjang</th>
              <th class="px-5 py-3 text-center">Admin</th>
              <th class="px-5 py-3 text-center">Siswa</th>
              <th class="px-5 py-3 text-center">Status</th>
              <th class="px-5 py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-gray-700">
            <tr v-if="tenants.length === 0">
              <td colspan="7" class="px-5 py-8 text-center text-slate-500 dark:text-gray-400">
                Belum ada tenant sekolah terdaftar.
              </td>
            </tr>
            <tr v-for="tenant in tenants" :key="tenant.id" class="hover:bg-slate-50/70 dark:hover:bg-gray-700/40">
              <td class="px-5 py-3.5">
                <div class="font-semibold text-slate-900 dark:text-gray-100">{{ tenant.name }}</div>
                <div class="text-xs text-slate-500 dark:text-gray-400 truncate max-w-xs">{{ tenant.address || '-' }}</div>
              </td>
              <td class="px-5 py-3.5 font-mono text-xs">
                <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-gray-700 text-slate-800 dark:text-gray-200 font-semibold">{{ tenant.school_code }}</span>
                <div class="text-slate-500 dark:text-gray-400 mt-1">NPSN: {{ tenant.npsn || '-' }}</div>
              </td>
              <td class="px-5 py-3.5">
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">
                  {{ tenant.level }}
                </span>
              </td>
              <td class="px-5 py-3.5 text-center font-medium text-slate-700 dark:text-gray-300">{{ tenant.admin_tenants_count ?? 0 }}</td>
              <td class="px-5 py-3.5 text-center font-medium text-slate-700 dark:text-gray-300">{{ studentCounts[tenant.id] ?? 0 }}</td>
              <td class="px-5 py-3.5 text-center">
                <button
                  type="button"
                  role="switch"
                  :aria-checked="tenant.is_active ? 'true' : 'false'"
                  :aria-label="tenant.is_active ? 'Nonaktifkan ' + tenant.name : 'Aktifkan ' + tenant.name"
                  @click="toggleStatus(tenant)"
                  :disabled="togglingId === tenant.id"
                  :class="[
                    tenant.is_active ? 'bg-emerald-600' : 'bg-slate-300 dark:bg-gray-600',
                    togglingId === tenant.id ? 'opacity-50 cursor-wait' : ''
                  ]"
                  class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 disabled:cursor-wait"
                >
                  <span
                    :class="tenant.is_active ? 'translate-x-6' : 'translate-x-1'"
                    class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform duration-200"
                  ></span>
                </button>
              </td>
              <td class="px-5 py-3.5 text-right space-x-3 whitespace-nowrap">
                <a
                  :href="adminTenantsUrl(tenant.id)"
                  class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-300 dark:hover:bg-emerald-500/25 transition"
                >
                  <PhUserPlus :size="14" weight="bold" />
                  Tambah Admin
                </a>
                <button
                  type="button"
                  @click="openEdit(tenant)"
                  class="inline-flex items-center gap-1 text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 dark:hover:text-indigo-300 font-medium text-xs"
                >
                  <PhPencilSimple :size="14" />
                  Edit
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal Form -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
      <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl max-w-lg w-full p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-gray-700 pb-3">
          <h3 class="text-lg font-bold text-slate-900 dark:text-gray-100">
            {{ editingTenant ? 'Edit Sekolah' : 'Tambah Sekolah' }}
          </h3>
          <button type="button" @click="showModal = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-gray-300">&times;</button>
        </div>

        <form :action="formAction" method="POST" class="space-y-4">
          <input type="hidden" name="_token" :value="csrfToken" />
          <input v-if="editingTenant" type="hidden" name="_method" value="PUT" />

          <div>
            <label class="block text-sm font-medium text-slate-700 dark:text-gray-300 mb-1">Nama Sekolah</label>
            <input v-model="form.name" name="name" type="text" required class="w-full rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm" placeholder="Contoh: SMAN 1 Nusantara" />
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-slate-700 dark:text-gray-300 mb-1">Kode Sekolah (Unik)</label>
              <input v-model="form.school_code" name="school_code" type="text" required class="w-full rounded-lg border-slate-300 text-sm uppercase font-mono" placeholder="SMAN1NUS" />
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 dark:text-gray-300 mb-1">Jenjang</label>
              <select v-model="form.level" name="level" required class="w-full rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm">
                <option v-for="lvl in levels" :key="lvl" :value="lvl">{{ lvl }}</option>
              </select>
            </div>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 dark:text-gray-300 mb-1">NPSN (Opsional)</label>
            <input v-model="form.npsn" name="npsn" type="text" class="w-full rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm" placeholder="20219234" />
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 dark:text-gray-300 mb-1">Alamat Sekolah</label>
            <textarea v-model="form.address" name="address" rows="2" class="w-full rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm"></textarea>
          </div>

          <div class="flex justify-end gap-2 pt-2 border-t border-slate-100 dark:border-gray-700">
            <button type="button" @click="showModal = false" class="px-4 py-2 rounded-lg border border-slate-300 dark:border-gray-600 text-sm text-slate-700 dark:text-gray-300 hover:bg-slate-50 dark:hover:bg-gray-700">Batal</button>
            <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { PhPencilSimple, PhPlus, PhUserPlus } from '@phosphor-icons/vue';

const props = defineProps({
  tenants: { type: Array, required: true },
  studentCounts: { type: Object, default: () => ({}) },
  levels: { type: Array, required: true },
  filters: { type: Object, default: () => ({}) },
  routes: { type: Object, required: true },
});

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
const tenants = ref(props.tenants.map((t) => ({ ...t, is_active: Boolean(t.is_active) })));
const filterSearch = ref(props.filters.search ?? '');
const filterLevel = ref(props.filters.level ?? '');
const showModal = ref(false);
const editingTenant = ref(null);
const togglingId = ref(null);
const errorMessage = ref('');

const form = reactive({
  name: '',
  school_code: '',
  npsn: '',
  level: 'SMA',
  address: '',
});

const formAction = computed(() =>
  editingTenant.value ? props.routes.updateBase.replace('__ID__', editingTenant.value.id) : props.routes.store
);

function toggleUrl(id) {
  return props.routes.toggleBase.replace('__ID__', id);
}

function adminTenantsUrl(id) {
  return props.routes.adminTenantsIndex + '?tenant_id=' + id + '&create=1';
}

async function toggleStatus(tenant) {
  if (togglingId.value) return;

  togglingId.value = tenant.id;
  errorMessage.value = '';

  try {
    const response = await fetch(toggleUrl(tenant.id), {
      method: 'PATCH',
      headers: {
        'X-CSRF-TOKEN': csrfToken,
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    });

    if (!response.ok) {
      const payload = await response.json().catch(() => ({}));
      throw new Error(payload.message ?? 'Gagal mengubah status sekolah.');
    }

    const payload = await response.json().catch(() => ({}));
    tenant.is_active = typeof payload.is_active === 'boolean' ? payload.is_active : !tenant.is_active;
  } catch (error) {
    errorMessage.value = error.message || 'Gagal mengubah status. Silakan coba lagi.';
  } finally {
    togglingId.value = null;
  }
}

function openCreate() {
  editingTenant.value = null;
  form.name = '';
  form.school_code = '';
  form.npsn = '';
  form.level = props.levels[0] ?? 'SMA';
  form.address = '';
  showModal.value = true;
}

function openEdit(tenant) {
  editingTenant.value = tenant;
  form.name = tenant.name;
  form.school_code = tenant.school_code;
  form.npsn = tenant.npsn ?? '';
  form.level = tenant.level;
  form.address = tenant.address ?? '';
  showModal.value = true;
}
</script>
