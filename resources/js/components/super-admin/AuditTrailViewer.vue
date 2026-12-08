<template>
  <div class="space-y-4">
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
          <thead class="bg-slate-50 text-slate-600 uppercase text-xs font-semibold">
            <tr>
              <th class="px-4 py-3 text-left">Waktu</th>
              <th class="px-4 py-3 text-left">Event</th>
              <th class="px-4 py-3 text-left">Tenant</th>
              <th class="px-4 py-3 text-left">Aktor</th>
              <th class="px-4 py-3 text-left">IP</th>
              <th class="px-4 py-3 text-right">Detail</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-if="logs.length === 0">
              <td colspan="6" class="px-4 py-8 text-center text-slate-500">Tidak ada catatan audit log.</td>
            </tr>
            <tr v-for="log in logs" :key="log.id" class="hover:bg-slate-50/70">
              <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">{{ formatDate(log.created_at) }}</td>
              <td class="px-4 py-3">
                <span :class="badgeClass(log.event)" class="px-2 py-0.5 rounded text-xs font-mono font-semibold">
                  {{ log.event }}
                </span>
              </td>
              <td class="px-4 py-3 text-xs">
                <span v-if="log.tenant" class="font-medium text-slate-800">{{ log.tenant.school_code }}</span>
                <span v-else class="text-slate-400">Global</span>
              </td>
              <td class="px-4 py-3 text-xs">
                <div class="font-medium text-slate-800">{{ log.actor?.name ?? 'System / Guest' }}</div>
                <div class="text-slate-400">{{ log.actor_role ?? '-' }}</div>
              </td>
              <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ log.ip_address ?? '-' }}</td>
              <td class="px-4 py-3 text-right">
                <button type="button" @click="selectedLog = log" class="text-indigo-600 hover:text-indigo-800 text-xs font-semibold">
                  Inspect
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div v-if="selectedLog" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
      <div class="bg-white rounded-2xl shadow-xl max-w-2xl w-full p-6 space-y-4 max-h-[85vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <div>
            <h3 class="text-lg font-bold text-slate-900 font-mono">{{ selectedLog.event }}</h3>
            <p class="text-xs text-slate-500">{{ formatDate(selectedLog.created_at) }} • IP {{ selectedLog.ip_address || '-' }}</p>
          </div>
          <button type="button" @click="selectedLog = null" class="text-slate-400 hover:text-slate-600 text-xl">&times;</button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
          <div class="bg-slate-50 p-3 rounded-lg">
            <div class="font-semibold text-slate-700 mb-1">Old Values</div>
            <pre class="whitespace-pre-wrap text-slate-600 font-mono">{{ JSON.stringify(selectedLog.old_values, null, 2) }}</pre>
          </div>
          <div class="bg-slate-50 p-3 rounded-lg">
            <div class="font-semibold text-slate-700 mb-1">New Values</div>
            <pre class="whitespace-pre-wrap text-slate-600 font-mono">{{ JSON.stringify(selectedLog.new_values, null, 2) }}</pre>
          </div>
        </div>

        <div v-if="selectedLog.metadata" class="bg-slate-50 p-3 rounded-lg text-xs">
          <div class="font-semibold text-slate-700 mb-1">Metadata</div>
          <pre class="whitespace-pre-wrap text-slate-600 font-mono">{{ JSON.stringify(selectedLog.metadata, null, 2) }}</pre>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';

defineProps({
  logs: { type: Array, required: true },
});

const selectedLog = ref(null);

function formatDate(val) {
  if (!val) return '-';
  return new Date(val).toLocaleString('id-ID');
}

function badgeClass(event) {
  if (event.startsWith('security.') || event.includes('failed') || event.includes('locked')) {
    return 'bg-rose-50 text-rose-700';
  }
  if (event.startsWith('transaction.')) {
    return 'bg-emerald-50 text-emerald-700';
  }
  return 'bg-slate-100 text-slate-700';
}
</script>
