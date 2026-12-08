<template>
  <div ref="root" class="relative">
    <div v-if="selected" class="flex items-center justify-between gap-2 rounded-lg border border-slate-300 bg-emerald-50/60 px-3 py-2">
      <div class="flex flex-wrap items-center gap-x-2 gap-y-1 min-w-0">
        <span class="font-semibold text-sm text-slate-900">{{ selected.full_name }}</span>
        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-xs font-mono">NIS {{ selected.nis }}</span>
        <span class="text-xs text-slate-500">Saldo Rp {{ formatBalance(selected.balance) }}</span>
      </div>
      <button type="button" @click="clear" class="shrink-0 text-slate-400 hover:text-slate-600" aria-label="Hapus pilihan siswa">
        <PhX :size="16" weight="bold" />
      </button>
    </div>

    <div v-else class="relative">
      <PhMagnifyingGlass :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" />
      <input
        v-model="query"
        type="text"
        placeholder="Cari nama atau NIS siswa..."
        class="w-full rounded-lg border-slate-300 text-sm pl-9"
        @focus="open = true"
        @input="open = true"
        @keydown.esc="open = false"
        @keydown.enter.prevent="pickFirst"
      />
      <div v-if="open" class="absolute z-20 mt-1 w-full rounded-lg border border-slate-200 bg-white shadow-lg max-h-64 overflow-y-auto">
        <p v-if="filtered.length === 0" class="px-3 py-2.5 text-sm text-slate-500">Siswa tidak ditemukan.</p>
        <button
          v-for="s in filtered"
          :key="s.id"
          type="button"
          @click="select(s)"
          class="w-full flex items-center justify-between gap-3 px-3 py-2 text-left hover:bg-emerald-50"
        >
          <span class="flex items-center gap-2 min-w-0">
            <span class="text-sm font-medium text-slate-900 truncate">{{ s.full_name }}</span>
            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-xs font-mono">{{ s.nis }}</span>
          </span>
          <span class="text-xs text-slate-500 whitespace-nowrap">Rp {{ formatBalance(s.balance) }}</span>
        </button>
      </div>
    </div>

    <input type="hidden" :name="name" :value="selected ? selected.id : ''" />
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { PhMagnifyingGlass, PhX } from '@phosphor-icons/vue';

const props = defineProps({
  students: { type: Array, required: true },
  name: { type: String, default: 'student_id' },
  oldValue: { type: [String, Number], default: null },
});

const root = ref(null);
const query = ref('');
const open = ref(false);
const selected = ref(null);

const filtered = computed(() => {
  const q = query.value.trim().toLowerCase();
  const list = q
    ? props.students.filter(
        (s) =>
          s.full_name.toLowerCase().includes(q) ||
          String(s.nis).toLowerCase().includes(q)
      )
    : props.students;
  return list.slice(0, 8);
});

function formatBalance(value) {
  return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Number(value) || 0);
}

function select(student) {
  selected.value = student;
  query.value = '';
  open.value = false;
}

function clear() {
  selected.value = null;
  query.value = '';
}

function pickFirst() {
  if (filtered.value.length > 0) {
    select(filtered.value[0]);
  }
}

function onDocClick(event) {
  if (root.value && !root.value.contains(event.target)) {
    open.value = false;
  }
}

onMounted(() => {
  if (props.oldValue) {
    const found = props.students.find((s) => String(s.id) === String(props.oldValue));
    if (found) {
      selected.value = found;
    }
  }
  document.addEventListener('click', onDocClick);
});

onBeforeUnmount(() => document.removeEventListener('click', onDocClick));
</script>
