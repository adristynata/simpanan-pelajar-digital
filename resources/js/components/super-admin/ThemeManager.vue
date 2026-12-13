<template>
  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white dark:bg-gray-800 p-5 rounded-xl shadow-sm border border-slate-200 dark:border-gray-700">
      <div class="flex-1">
        <input
          type="text"
          v-model="search"
          placeholder="Cari nama tema..."
          class="rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 text-sm focus:border-emerald-500 focus:ring-emerald-500 w-full sm:w-64"
        />
      </div>
      <button
        type="button"
        @click="openCreate"
        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition shadow-sm"
      >
        <PhPlus :size="16" weight="bold" />
        Tambah Tema
      </button>
    </div>

    <div v-if="errorMessage" class="px-4 py-3 rounded-lg bg-rose-50 dark:bg-rose-900/40 border border-rose-200 dark:border-rose-800 text-sm text-rose-700 dark:text-rose-300">
      {{ errorMessage }}
      <button @click="errorMessage = ''" class="ml-2 font-bold">&times;</button>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-slate-200 dark:border-gray-700 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-700 text-sm">
          <thead class="bg-slate-50 dark:bg-gray-900 text-slate-600 dark:text-gray-400 uppercase text-xs font-semibold">
            <tr>
              <th class="px-5 py-3 text-left">Tema</th>
              <th class="px-5 py-3 text-left">Slug</th>
              <th class="px-5 py-3 text-left">Deskripsi</th>
              <th class="px-5 py-3 text-center">Default</th>
              <th class="px-5 py-3 text-center">Status</th>
              <th class="px-5 py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-gray-700">
            <tr v-if="filteredThemes.length === 0">
              <td colspan="6" class="px-5 py-8 text-center text-slate-500 dark:text-gray-400">
                Belum ada tema.
              </td>
            </tr>
            <tr v-for="theme in filteredThemes" :key="theme.id" class="hover:bg-slate-50/70 dark:hover:bg-gray-700/40">
              <td class="px-5 py-3.5">
                <div class="flex items-center gap-3">
                  <img
                    v-if="theme.image_url"
                    :src="theme.image_url"
                    :alt="theme.name"
                    class="h-10 w-10 rounded-lg object-cover border border-slate-200 dark:border-gray-600"
                  />
                  <div v-else class="h-10 w-10 rounded-lg bg-gradient-to-br from-emerald-400 to-teal-600 flex items-center justify-center text-white text-xs font-bold">
                    {{ theme.name.charAt(0).toUpperCase() }}
                  </div>
                  <div class="font-semibold text-slate-900 dark:text-gray-100">{{ theme.name }}</div>
                </div>
              </td>
              <td class="px-5 py-3.5">
                <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-gray-700 text-slate-800 dark:text-gray-200 font-mono text-xs">{{ theme.slug }}</span>
              </td>
              <td class="px-5 py-3.5 text-xs text-slate-500 dark:text-gray-400 truncate max-w-xs">{{ theme.description || '-' }}</td>
              <td class="px-5 py-3.5 text-center">
                <span v-if="theme.is_default" class="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300">
                  Default
                </span>
                <span v-else class="text-slate-400 dark:text-gray-500">-</span>
              </td>
              <td class="px-5 py-3.5 text-center">
                <button
                  type="button"
                  role="switch"
                  :aria-checked="theme.is_active ? 'true' : 'false'"
                  :aria-label="theme.is_active ? 'Nonaktifkan ' + theme.name : 'Aktifkan ' + theme.name"
                  @click="toggleStatus(theme)"
                  :disabled="togglingId === theme.id"
                  :class="[
                    theme.is_active ? 'bg-emerald-600' : 'bg-slate-300 dark:bg-gray-600',
                    togglingId === theme.id ? 'opacity-50 cursor-wait' : ''
                  ]"
                  class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 disabled:cursor-wait"
                >
                  <span
                    :class="theme.is_active ? 'translate-x-6' : 'translate-x-1'"
                    class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform duration-200"
                  ></span>
                </button>
              </td>
              <td class="px-5 py-3.5 text-right space-x-3 whitespace-nowrap">
                <button
                  v-if="!theme.is_default"
                  type="button"
                  @click="setDefault(theme)"
                  class="inline-flex items-center gap-1 text-amber-600 hover:text-amber-700 dark:text-amber-400 dark:hover:text-amber-300 font-medium text-xs"
                >
                  <PhStar :size="14" weight="fill" />
                  Jadikan Default
                </button>
                <button
                  type="button"
                  @click="openEdit(theme)"
                  class="inline-flex items-center gap-1 text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 dark:hover:text-indigo-300 font-medium text-xs"
                >
                  <PhPencilSimple :size="14" />
                  Edit
                </button>
                <button
                  type="button"
                  @click="destroy(theme)"
                  class="inline-flex items-center gap-1 text-rose-600 hover:text-rose-800 dark:text-rose-400 dark:hover:text-rose-300 font-medium text-xs"
                >
                  <PhTrash :size="14" />
                  Hapus
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal Form -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
      <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl max-w-lg w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-gray-700 pb-3">
          <h3 class="text-lg font-bold text-slate-900 dark:text-gray-100">
            {{ editingTheme ? 'Edit Tema' : 'Tambah Tema' }}
          </h3>
          <button type="button" @click="showModal = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-gray-300">&times;</button>
        </div>

        <form @submit.prevent="submit" class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-slate-700 dark:text-gray-300 mb-1">Nama Tema</label>
            <input v-model="form.name" type="text" required class="w-full rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm" placeholder="Contoh: Natal" />
            <p v-if="errors.name" class="mt-1 text-xs text-rose-600">{{ errors.name[0] }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 dark:text-gray-300 mb-1">Slug (Unik)</label>
            <input v-model="form.slug" type="text" required class="w-full rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm font-mono" placeholder="contoh: natal" />
            <p v-if="errors.slug" class="mt-1 text-xs text-rose-600">{{ errors.slug[0] }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 dark:text-gray-300 mb-1">Deskripsi (Opsional)</label>
            <textarea v-model="form.description" rows="2" class="w-full rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-sm" placeholder="Nuansa pohon natal dan salju..."></textarea>
            <p v-if="errors.description" class="mt-1 text-xs text-rose-600">{{ errors.description[0] }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 dark:text-gray-300 mb-1">Gambar / Asset (Opsional)</label>
            <input type="file" accept="image/jpeg,image/png,image/webp" @change="onFileChange" class="block w-full text-sm text-slate-500 dark:text-gray-400 file:me-3 file:rounded-lg file:border-0 file:bg-emerald-50 dark:file:bg-emerald-900/40 file:px-3 file:py-2 file:text-emerald-700 dark:file:text-emerald-300 hover:file:bg-emerald-100 dark:hover:file:bg-emerald-900/60" />
            <div v-if="editingTheme && editingTheme.image_url && !form.image" class="mt-2 flex items-center gap-2">
              <img :src="editingTheme.image_url" class="h-8 w-8 rounded object-cover" alt="Gambar tema saat ini" />
              <span class="text-xs text-slate-500 dark:text-gray-400">Gambar saat ini (pilih file untuk mengganti)</span>
            </div>
            <p v-if="errors.image" class="mt-1 text-xs text-rose-600">{{ errors.image[0] }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 dark:text-gray-300 mb-1">Konfigurasi JSON (Opsional)</label>
            <textarea v-model="form.config" rows="3" class="w-full rounded-lg border-slate-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 text-xs font-mono" placeholder='{"primary": "#FF6B6B"}'></textarea>
            <p v-if="errors.config" class="mt-1 text-xs text-rose-600">{{ errors.config[0] }}</p>
          </div>

          <div class="space-y-2">
            <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-gray-300">
              <input v-model="form.is_active" type="checkbox" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
              Aktif (bisa dipilih admin bank)
            </label>
            <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-gray-300">
              <input v-model="form.is_default" type="checkbox" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
              Jadikan ini tema default
            </label>
          </div>

          <p v-if="errorMessage" class="text-sm text-rose-600 bg-rose-50 dark:bg-rose-900/30 px-3 py-2 rounded-lg">{{ errorMessage }}</p>

          <div class="flex justify-end gap-2 pt-2 border-t border-slate-100 dark:border-gray-700">
            <button type="button" @click="showModal = false" class="px-4 py-2 rounded-lg border border-slate-300 dark:border-gray-600 text-sm text-slate-700 dark:text-gray-300 hover:bg-slate-50 dark:hover:bg-gray-700">Batal</button>
            <button type="submit" :disabled="submitting" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 disabled:opacity-60">
              {{ submitting ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { PhPencilSimple, PhPlus, PhStar, PhTrash } from '@phosphor-icons/vue';

const props = defineProps({
  themes: { type: Array, required: true },
  routes: { type: Object, required: true },
});

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
const search = ref('');
const showModal = ref(false);
const editingTheme = ref(null);
const submitting = ref(false);
const errors = ref({});
const errorMessage = ref('');
const togglingId = ref(null);
const themes = ref(props.themes.map((t) => ({ ...t })));

const form = reactive({
  name: '',
  slug: '',
  description: '',
  config: '',
  image: null,
  is_active: true,
  is_default: false,
});

const filteredThemes = computed(() => {
  const q = search.value.trim().toLowerCase();
  if (!q) return themes.value;
  return themes.value.filter((t) => t.name.toLowerCase().includes(q) || t.slug.toLowerCase().includes(q));
});

const storeUrl = computed(() => props.routes.store);
const updateUrl = (id) => props.routes.updateBase.replace('__ID__', id);
const destroyUrl = (id) => props.routes.destroyBase.replace('__ID__', id);
const setDefaultUrl = (id) => props.routes.setDefaultBase.replace('__ID__', id);

function onFileChange(event) {
  form.image = event.target.files[0] ?? null;
}

async function submit() {
  submitting.value = true;
  errors.value = {};
  errorMessage.value = '';

  const data = new FormData();
  data.append('name', form.name);
  data.append('slug', form.slug);
  data.append('description', form.description ?? '');
  data.append('config', form.config ?? '');
  data.append('is_active', form.is_active ? '1' : '0');
  data.append('is_default', form.is_default ? '1' : '0');
  if (form.image) data.append('image', form.image);
  if (editingTheme.value) data.append('_method', 'PUT');

  try {
    const response = await fetch(editingTheme.value ? updateUrl(editingTheme.value.id) : storeUrl, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': csrfToken,
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: data,
    });

    if (response.ok) {
      window.location.reload();
      return;
    }

    const payload = await response.json().catch(() => ({}));
    if (payload.errors) {
      errors.value = payload.errors;
    } else {
      errorMessage.value = payload.message ?? 'Gagal menyimpan tema.';
    }
  } catch {
    errorMessage.value = 'Terjadi kesalahan jaringan. Silakan coba lagi.';
  } finally {
    submitting.value = false;
  }
}

async function toggleStatus(theme) {
  if (togglingId.value) return; // Prevent double-clicks

  console.log('Toggle clicked for theme:', theme.name, 'current is_active:', theme.is_active);
  togglingId.value = theme.id;
  errorMessage.value = '';

  const data = new FormData();
  data.append('_method', 'PUT');
  data.append('name', theme.name);
  data.append('slug', theme.slug);
  data.append('description', theme.description ?? '');
  data.append('config', theme.config ? JSON.stringify(theme.config) : '');
  data.append('is_active', !theme.is_active ? '1' : '0');
  data.append('is_default', theme.is_default ? '1' : '0');

  console.log('Sending toggle request with is_active:', !theme.is_active ? '1' : '0');

  try {
    const response = await fetch(updateUrl(theme.id), {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': csrfToken,
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: data,
    });

    console.log('Toggle response status:', response.status, 'ok:', response.ok);

    if (!response.ok) {
      const payload = await response.json().catch(() => ({}));
      console.error('Toggle failed:', payload);
      throw new Error(payload.message ?? 'Toggle failed');
    }

    // Only update UI after successful API call
    theme.is_active = !theme.is_active;
    console.log('Toggle successful, new is_active:', theme.is_active);
  } catch (error) {
    console.error('Toggle error:', error);
    errorMessage.value = error.message || 'Gagal mengubah status. Silakan coba lagi.';
  } finally {
    togglingId.value = null;
  }
}

async function setDefault(theme) {
  try {
    const response = await fetch(setDefaultUrl(theme.id), {
      method: 'PATCH',
      headers: {
        'X-CSRF-TOKEN': csrfToken,
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    });

    if (!response.ok) throw new Error('Set default failed');

    themes.value.forEach((t) => (t.is_default = t.id === theme.id));
    theme.is_active = true;
  } catch {
    alert('Gagal menjadikan tema default. Silakan coba lagi.');
  }
}

async function destroy(theme) {
  if (!confirm(`Hapus tema "${theme.name}"?`)) return;

  try {
    const response = await fetch(destroyUrl(theme.id), {
      method: 'DELETE',
      headers: {
        'X-CSRF-TOKEN': csrfToken,
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    });

    if (!response.ok) {
      const payload = await response.json().catch(() => ({}));
      alert(payload.message ?? 'Gagal menghapus tema.');
      return;
    }

    window.location.reload();
  } catch {
    alert('Gagal menghapus tema. Silakan coba lagi.');
  }
}

function openCreate() {
  editingTheme.value = null;
  form.name = '';
  form.slug = '';
  form.description = '';
  form.config = '';
  form.image = null;
  form.is_active = true;
  form.is_default = false;
  errors.value = {};
  errorMessage.value = '';
  showModal.value = true;
}

function openEdit(theme) {
  editingTheme.value = theme;
  form.name = theme.name;
  form.slug = theme.slug;
  form.description = theme.description ?? '';
  form.config = theme.config ? JSON.stringify(theme.config, null, 2) : '';
  form.image = null;
  form.is_active = theme.is_active;
  form.is_default = theme.is_default;
  errors.value = {};
  errorMessage.value = '';
  showModal.value = true;
}
</script>