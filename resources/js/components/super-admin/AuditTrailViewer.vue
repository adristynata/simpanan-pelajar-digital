<template>
  <div class="space-y-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-slate-200 dark:border-gray-700 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 dark:divide-gray-700 text-sm">
          <thead class="bg-slate-50 dark:bg-gray-900 text-slate-600 dark:text-gray-400 uppercase text-xs font-semibold">
            <tr>
              <th class="px-4 py-3 text-left">Waktu</th>
              <th class="px-4 py-3 text-left">Event</th>
              <th class="px-4 py-3 text-left">Tenant</th>
              <th class="px-4 py-3 text-left">Aktor</th>
              <th class="px-4 py-3 text-left">IP</th>
              <th class="px-4 py-3 text-right">Detail</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-gray-700">
            <tr v-if="logs.length === 0">
              <td colspan="6" class="px-4 py-8 text-center text-slate-500 dark:text-gray-400">Tidak ada catatan audit log.</td>
            </tr>
            <tr v-for="log in logs" :key="log.id" class="hover:bg-slate-50/70 dark:hover:bg-gray-700/40">
              <td class="px-4 py-3 text-xs text-slate-500 dark:text-gray-400 whitespace-nowrap">{{ formatDate(log.created_at) }}</td>
              <td class="px-4 py-3">
                <span :class="badgeClass(log.event)" class="px-2 py-0.5 rounded text-xs font-mono font-semibold">
                  {{ log.event }}
                </span>
              </td>
              <td class="px-4 py-3 text-xs">
                <span v-if="log.tenant" class="font-medium text-slate-800 dark:text-gray-200">{{ log.tenant.school_code }}</span>
                <span v-else class="text-slate-400 dark:text-gray-500">Global</span>
              </td>
              <td class="px-4 py-3 text-xs">
                <div class="font-medium text-slate-800 dark:text-gray-200">{{ log.actor?.name ?? 'System / Guest' }}</div>
                <div class="text-slate-400 dark:text-gray-500">{{ log.actor_role ?? '-' }}</div>
              </td>
              <td class="px-4 py-3 font-mono text-xs text-slate-500 dark:text-gray-400">{{ log.ip_address ?? '-' }}</td>
              <td class="px-4 py-3 text-right">
                <button type="button" @click="selectedLog = log" class="text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 dark:hover:text-indigo-300 text-xs font-semibold">
                  Inspect
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div v-if="selectedLog" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
      <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl max-w-2xl w-full p-6 space-y-4 max-h-[85vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-gray-700 pb-3">
          <div>
            <h3 class="text-lg font-bold text-slate-900 dark:text-gray-100 font-mono">{{ selectedLog.event }}</h3>
            <p class="text-xs text-slate-500 dark:text-gray-400">{{ formatDate(selectedLog.created_at) }} • IP {{ selectedLog.ip_address || '-' }}</p>
          </div>
          <button type="button" @click="selectedLog = null" class="text-slate-400 hover:text-slate-600 dark:hover:text-gray-300 text-xl">&times;</button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
          <div class="bg-slate-50 dark:bg-gray-900 p-3 rounded-lg">
            <div class="font-semibold text-slate-700 dark:text-gray-300 mb-1">Old Values</div>
            <pre class="whitespace-pre-wrap text-slate-600 dark:text-gray-300 font-mono">{{ JSON.stringify(selectedLog.old_values, null, 2) }}</pre>
          </div>
          <div class="bg-slate-50 dark:bg-gray-900 p-3 rounded-lg">
            <div class="font-semibold text-slate-700 dark:text-gray-300 mb-1">New Values</div>
            <pre class="whitespace-pre-wrap text-slate-600 dark:text-gray-300 font-mono">{{ JSON.stringify(selectedLog.new_values, null, 2) }}</pre>
          </div>
        </div>

        <div v-if="selectedLog.metadata" class="bg-slate-50 dark:bg-gray-900 p-3 rounded-lg text-xs">
          <div class="font-semibold text-slate-700 dark:text-gray-300 mb-1">Metadata</div>
          <pre class="whitespace-pre-wrap text-slate-600 dark:text-gray-300 font-mono">{{ JSON.stringify(selectedLog.metadata, null, 2) }}</pre>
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
    return 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300';
  }
  if (event.startsWith('transaction.')) {
    return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300';
  }
  return 'bg-slate-100 text-slate-700 dark:bg-gray-700 dark:text-gray-300';
}
</script>
