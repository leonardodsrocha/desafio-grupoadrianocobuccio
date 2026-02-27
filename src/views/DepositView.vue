<template>
  <div class="container py-4">
    <div class="row justify-content-center">
      <div class="col-md-7 col-lg-5">
        <div class="card shadow-sm p-4">
          <h5 class="fw-bold mb-4">
            <i class="bi bi-plus-circle-fill text-success me-2"></i>Depositar
          </h5>

          <form @submit.prevent="handleDeposit">
            <div class="mb-3">
              <label class="form-label fw-semibold">Valor (R$)</label>
              <div class="input-group">
                <span class="input-group-text">R$</span>
                <input v-model="form.amount" type="number" step="0.01" min="0.01"
                  class="form-control" :class="{ 'is-invalid': errors.amount }"
                  placeholder="0,00" required />
                <div class="invalid-feedback">{{ errors.amount?.[0] }}</div>
              </div>
            </div>

            <div class="mb-4">
              <label class="form-label fw-semibold">Descrição <span class="text-muted">(opcional)</span></label>
              <input v-model="form.description" type="text" class="form-control"
                placeholder="Ex: Recarga mensal" />
            </div>

            <button type="submit" class="btn btn-success w-100" :disabled="loading">
              <span v-if="loading" class="spinner-border spinner-border-sm me-2"></span>
              Confirmar depósito
            </button>
          </form>

          <div v-if="successMessage" class="alert alert-success mt-3 py-2 small">
            <i class="bi bi-check-circle me-1"></i>{{ successMessage }}
          </div>
          <div v-if="errorMessage" class="alert alert-danger mt-3 py-2 small">{{ errorMessage }}</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useAuthStore } from '@/stores/auth'
import walletService from '@/services/walletService'

const auth = useAuthStore()
const form = ref({ amount: '', description: '' })
const loading = ref(false)
const errors  = ref({})
const successMessage = ref('')
const errorMessage   = ref('')

async function handleDeposit() {
  loading.value = true
  errors.value  = {}
  successMessage.value = ''
  errorMessage.value   = ''
  try {
    const res = await walletService.deposit(form.value)
    await auth.fetchProfile()
    successMessage.value = `Depósito de ${formatCurrency(res.data.data.amount)} realizado com sucesso!`
    form.value = { amount: '', description: '' }
  } catch (e) {
    if (e.response?.status === 422) {
      errors.value = e.response.data.errors || {}
    } else {
      errorMessage.value = e.response?.data?.message || 'Erro ao realizar depósito.'
    }
  } finally {
    loading.value = false
  }
}

function formatCurrency(value) {
  return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value)
}
</script>
