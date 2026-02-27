<template>
  <div class="container py-4">
    <!-- Balance card -->
    <div class="balance-card card p-4 shadow mb-4">
      <p class="mb-1 text-white-50 small">Saldo disponível</p>
      <h2 class="text-white fw-bold mb-0">
        {{ formatCurrency(auth.user?.balance ?? 0) }}
      </h2>
      <p class="text-white-50 small mt-1 mb-0">{{ auth.user?.name }}</p>
      <div class="mt-3 d-flex flex-wrap gap-2">
        <span class="balance-pill font-monospace">
          <i class="bi bi-hash me-1"></i>Conta: {{ auth.user?.account_number ?? '—' }}
        </span>
        <router-link to="/pix-key" class="balance-pill text-decoration-none">
          <i class="bi bi-key me-1"></i>Chaves PIX
        </router-link>
      </div>
    </div>

    <!-- Quick actions -->
    <div class="row g-3 mb-4">
      <div class="col-3">
        <router-link to="/deposit" class="text-decoration-none">
          <div class="card h-100 text-center p-3 shadow-sm hover-card">
            <i class="bi bi-plus-circle-fill text-success fs-2"></i>
            <small class="d-block mt-1 fw-semibold text-dark">Depositar</small>
          </div>
        </router-link>
      </div>
      <div class="col-3">
        <router-link to="/transfer" class="text-decoration-none">
          <div class="card h-100 text-center p-3 shadow-sm hover-card">
            <i class="bi bi-arrow-left-right text-primary fs-2"></i>
            <small class="d-block mt-1 fw-semibold text-dark">Transferir</small>
          </div>
        </router-link>
      </div>
      <div class="col-3">
        <router-link to="/pix-key" class="text-decoration-none">
          <div class="card h-100 text-center p-3 shadow-sm hover-card">
            <i class="bi bi-key text-warning fs-2"></i>
            <small class="d-block mt-1 fw-semibold text-dark">Chave PIX</small>
          </div>
        </router-link>
      </div>
      <div class="col-3">
        <router-link to="/transactions" class="text-decoration-none">
          <div class="card h-100 text-center p-3 shadow-sm hover-card">
            <i class="bi bi-list-ul text-secondary fs-2"></i>
            <small class="d-block mt-1 fw-semibold text-dark">Histórico</small>
          </div>
        </router-link>
      </div>
    </div>

    <!-- Recent transactions -->
    <div class="card shadow-sm">
      <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Transações recentes</span>
        <router-link to="/transactions" class="btn btn-sm btn-outline-primary">Ver todas</router-link>
      </div>
      <div class="card-body p-0">
        <div v-if="loading" class="text-center py-4">
          <div class="spinner-border text-primary spinner-border-sm"></div>
        </div>
        <div v-else-if="!transactions.length && !loadError" class="text-center py-4 text-muted">
          <i class="bi bi-inbox fs-3 d-block mb-1"></i>
          Nenhuma transação ainda
        </div>
        <div v-else-if="loadError" class="text-center py-4 text-muted small">
          <i class="bi bi-exclamation-circle me-1"></i>
          Não foi possível carregar as transações.
        </div>
        <ul v-else class="list-group list-group-flush">
          <TransactionItem v-for="t in transactions" :key="t.id" :transaction="t" />
        </ul>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import walletService from '@/services/walletService'
import TransactionItem from '@/components/TransactionItem.vue'

const auth = useAuthStore()
const transactions = ref([])
const loading  = ref(true)
const loadError = ref(false)

function formatCurrency(value) {
  return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value)
}

onMounted(async () => {
  try {
    await auth.fetchProfile()
    const res = await walletService.getTransactions(1)
    transactions.value = res.data.data.slice(0, 5)
  } catch {
    loadError.value = true
  } finally {
    loading.value = false
  }
})
</script>
