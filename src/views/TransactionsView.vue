<template>
  <div class="container py-4">
    <h5 class="fw-bold mb-4">
      <i class="bi bi-list-ul me-2 text-secondary"></i>Histórico de transações
    </h5>

    <div v-if="loading && !transactions.length" class="text-center py-5">
      <div class="spinner-border text-primary"></div>
    </div>

    <div v-else-if="!transactions.length" class="text-center py-5 text-muted">
      <i class="bi bi-inbox fs-2 d-block mb-2"></i>
      Nenhuma transação encontrada.
    </div>

    <div v-else>
      <div class="card shadow-sm mb-3">
        <ul class="list-group list-group-flush">
          <TransactionItem
            v-for="t in transactions"
            :key="t.id"
            :transaction="t"
            @reversed="onReversed"
          />
        </ul>
      </div>

      <!-- Pagination -->
      <nav v-if="meta.last_page > 1">
        <ul class="pagination justify-content-center mb-0">
          <li class="page-item" :class="{ disabled: meta.current_page === 1 }">
            <button class="page-link" @click="loadPage(meta.current_page - 1)">
              <i class="bi bi-chevron-left"></i>
            </button>
          </li>
          <li
            v-for="p in meta.last_page"
            :key="p"
            class="page-item"
            :class="{ active: p === meta.current_page }"
          >
            <button class="page-link" @click="loadPage(p)">{{ p }}</button>
          </li>
          <li class="page-item" :class="{ disabled: meta.current_page === meta.last_page }">
            <button class="page-link" @click="loadPage(meta.current_page + 1)">
              <i class="bi bi-chevron-right"></i>
            </button>
          </li>
        </ul>
      </nav>
    </div>

    <div v-if="errorMessage" class="alert alert-danger mt-3 py-2 small">{{ errorMessage }}</div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import walletService from '@/services/walletService'
import TransactionItem from '@/components/TransactionItem.vue'

const auth = useAuthStore()
const transactions = ref([])
const meta    = ref({ current_page: 1, last_page: 1 })
const loading = ref(false)
const errorMessage = ref('')

async function loadPage(page) {
  if (loading.value) return
  loading.value = true
  errorMessage.value = ''
  try {
    const res = await walletService.getTransactions(page)
    transactions.value = res.data.data
    meta.value = res.data.meta
  } catch {
    errorMessage.value = 'Erro ao carregar transações.'
  } finally {
    loading.value = false
  }
}

async function onReversed() {
  await auth.fetchProfile()
  await loadPage(meta.value.current_page)
}

onMounted(() => loadPage(1))
</script>
