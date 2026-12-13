<template>
  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white dark:bg-gray-800 p-5 rounded-xl shadow-sm border border-slate-200 dark:border-gray-700">
      <form method="GET" :action="routes.index" class="flex flex-wrap items-center gap-3 flex-1">
        <select name="tenant_id" v-model="filterTenantId" class="rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm">
          <option value="">Semua Sekolah</option>
          <option v-for="t in tenants" :key="t.id" :value="t.id">{{ t.name }} ({{ t.school_code }})</option>
        </select>
        <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 dark:bg-slate-700 text-white text-sm font-medium hover:bg-slate-700 dark:hover:bg-slate-600 transition">Filter</button>
      </form>

      <button
        type="button"
        @click="openCreate"
        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 shadow-sm"
      >
        <PhPlus :size="16" weight="bold" />
        Tambah Admin Sekolah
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
              <th class="px-5 py-3 text-left">Nama Admin</th>
              <th class="px-5 py-3 text-left">Email</th>
              <th class="px-5 py-3 text-left">Sekolah Tenant</th>
              <th class="px-5 py-3 text-center">Status</th>
              <th class="px-5 py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-gray-700">
            <tr v-if="admins.length === 0">
              <td colspan="5" class="px-5 py-8 text-center text-slate-500 dark:text-gray-400">Belum ada Admin Sekolah.</td>
            </tr>
            <tr v-for="admin in admins" :key="admin.id" class="hover:bg-slate-50/70 dark:hover:bg-gray-700/40">
              <td class="px-5 py-3.5 font-semibold text-slate-900 dark:text-gray-100">{{ admin.name }}</td>
              <td class="px-5 py-3.5 text-slate-600 dark:text-gray-300">{{ admin.email }}</td>
              <td class="px-5 py-3.5">
                <div v-if="admin.tenant" class="text-slate-900 dark:text-gray-100 font-medium">{{ admin.tenant.name }}</div>
                <div v-if="admin.tenant" class="text-xs text-slate-500 dark:text-gray-400">{{ admin.tenant.level }} • {{ admin.tenant.school_code }}</div>
              </td>
              <td class="px-5 py-3.5 text-center">
                <button
                  type="button"
                  role="switch"
                  :aria-checked="admin.is_active ? 'true' : 'false'"
                  :aria-label="admin.is_active ? 'Nonaktifkan ' + admin.name : 'Aktifkan ' + admin.name"
                  @click="toggleStatus(admin)"
                  :disabled="togglingId === admin.id"
                  :class="[
                    admin.is_active ? 'bg-emerald-600' : 'bg-slate-300 dark:bg-gray-600',
                    togglingId === admin.id ? 'opacity-50 cursor-wait' : ''
                  ]"
                  class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 disabled:cursor-wait"
                >
                  <span
                    :class="admin.is_active ? 'translate-x-6' : 'translate-x-1'"
                    class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform duration-200"
                  ></span>
                </button>
              </td>
              <td class="px-5 py-3.5 text-right whitespace-nowrap">
                <button
                  type="button"
                  @click="openEdit(admin)"
                  class="inline-flex items-center gap-1 text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 dark:hover:text-indigo-300 text-xs font-medium"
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

    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
      <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-gray-700 pb-3">
          <h3 class="text-lg font-bold text-slate-900 dark:text-gray-100">{{ editingAdmin ? 'Edit Admin Sekolah' : 'Buat Admin Sekolah' }}</h3>
          <button type="button" @click="showModal = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-gray-300">&times;</button>
        </div>

        <form :action="formAction" method="POST" class="space-y-4">
          <input type="hidden" name="_token" :value="csrfToken" />
          <input v-if="editingAdmin" type="hidden" name="_method" value="PUT" />
          <input type="hidden" name="tenant_id" :value="form.tenant_id" />

          <div v-if="selectedTenantName" class="text-sm text-slate-600 dark:text-gray-300">
            Sekolah: <span class="font-semibold text-slate-900 dark:text-gray-100">{{ selectedTenantName }}</span>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 dark:text-gray-300 mb-1">Nama Lengkap</label>
            <input v-model="form.name" name="name" type="text" required class="w-full rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm" />
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 dark:text-gray-300 mb-1">Email Login</label>
            <input v-model="form.email" name="email" type="email" required class="w-full rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm" />
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 dark:text-gray-300 mb-1">
              Password {{ editingAdmin ? '(Kosongkan jika tidak diubah)' : '(Min. 8 karakter, huruf besar/kecil & angka)' }}
            </label>
            <div class="relative">
              <input v-model="form.password" name="password" :type="showPassword ? 'text' : 'password'" :required="!editingAdmin" class="w-full rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm pr-10" />
              <button
                type="button"
                @click="showPassword = !showPassword"
                :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-500 dark:text-gray-400 hover:text-slate-700 dark:hover:text-gray-200"
              >
                <PhEyeSlash v-if="showPassword" :size="18" />
                <PhEye v-else :size="18" />
              </button>
            </div>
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
import { PhEye, PhEyeSlash, PhPencilSimple, PhPlus } from '@phosphor-icons/vue';

const props = defineProps({
  admins: { type: Array, required: true },
  tenants: { type: Array, required: true },
  filters: { type: Object, default: () => ({}) },
  routes: { type: Object, required: true },
});

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
const admins = ref(props.admins.map((a) => ({ ...a, is_active: Boolean(a.is_active) })));
const filterTenantId = ref(props.filters.tenant_id ?? '');
const showModal = ref(false);
const editingAdmin = ref(null);
const showPassword = ref(false);
const togglingId = ref(null);
const errorMessage = ref('');

const form = reactive({
  tenant_id: '',
  name: '',
  email: '',
  password: '',
});

const selectedTenantName = computed(() =>
  props.tenants.find((t) => String(t.id) === String(form.tenant_id))?.name ?? ''
);

const formAction = computed(() =>
  editingAdmin.value ? props.routes.updateBase.replace('__ID__', editingAdmin.value.id) : props.routes.store
);

function toggleUrl(id) {
  return props.routes.toggleBase.replace('__ID__', id);
}

function resolveTenantId() {
  const wanted = filterTenantId.value;
  if (wanted && props.tenants.some((t) => String(t.id) === String(wanted))) {
    return wanted;
  }

  return props.tenants[0]?.id ?? '';
}

async function toggleStatus(admin) {
  if (togglingId.value) return;

  togglingId.value = admin.id;
  errorMessage.value = '';

  try {
    const response = await fetch(toggleUrl(admin.id), {
      method: 'PATCH',
      headers: {
        'X-CSRF-TOKEN': csrfToken,
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    });

    if (!response.ok) {
      const payload = await response.json().catch(() => ({}));
      throw new Error(payload.message ?? 'Gagal mengubah status akun.');
    }

    const payload = await response.json().catch(() => ({}));
    admin.is_active = typeof payload.is_active === 'boolean' ? payload.is_active : !admin.is_active;
  } catch (error) {
    errorMessage.value = error.message || 'Gagal mengubah status. Silakan coba lagi.';
  } finally {
    togglingId.value = null;
  }
}

function openCreate() {
  editingAdmin.value = null;
  form.tenant_id = resolveTenantId();
  form.name = '';
  form.email = '';
  form.password = '';
  showPassword.value = false;
  showModal.value = true;
}

function openEdit(admin) {
  editingAdmin.value = admin;
  form.tenant_id = admin.tenant_id;
  form.name = admin.name;
  form.email = admin.email;
  form.password = '';
  showPassword.value = false;
  showModal.value = true;
}

// Hanya saat dibuka lewat tombol "Tambah Admin" di tabel sekolah (?create=1),
// otomatis pilih sekolah tersebut dan buka modal buat admin. Param create
// dibersihkan dari URL agar submit Filter tidak memicu modal lagi.
if (props.filters.create === '1' && props.filters.tenant_id) {
  const tenant = props.tenants.find((t) => String(t.id) === String(props.filters.tenant_id));
  if (tenant) {
    openCreate();
    history.replaceState(null, '', props.routes.index + '?tenant_id=' + tenant.id);
  }
}
</script>
