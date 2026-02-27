<template>
  <div class="min-vh-100 d-flex align-items-center bg-light">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">

          <!-- ✅ Sucesso: conta criada, aguardando ativação -->
          <div v-if="registered" class="card p-4 shadow-sm text-center">
            <div class="mb-3">
              <i class="bi bi-envelope-check text-success" style="font-size:3rem"></i>
            </div>
            <h5 class="fw-bold mb-2">Verifique seu e-mail!</h5>
            <p class="text-muted small mb-1">
              Enviamos um link de ativação para <strong>{{ form.email }}</strong>.
            </p>
            <p class="text-muted small mb-4">
              Clique no link para ativar sua conta e começar a usar a Carteira Digital.
            </p>
            <router-link to="/login" class="btn btn-primary w-100">
              Ir para o login
            </router-link>
            <p class="text-center mt-3 mb-0 small text-muted">
              Não recebeu o e-mail?
              <button class="btn btn-link btn-sm p-0 text-primary fw-semibold"
                :disabled="resendCooldown > 0" @click="resendEmail">
                <span v-if="resendLoading" class="spinner-border spinner-border-sm me-1"></span>
                {{ resendCooldown > 0 ? `Reenviar (${resendCooldown}s)` : 'Reenviar' }}
              </button>
            </p>
            <div v-if="resendMessage" class="alert alert-success mt-2 py-2 small">{{ resendMessage }}</div>
          </div>

          <!-- 📝 Formulário de cadastro -->
          <div v-else class="card p-4 shadow-sm">
            <div class="text-center mb-4">
              <i class="bi bi-person-plus text-primary" style="font-size:2.5rem"></i>
              <h4 class="mt-2 fw-bold">Criar conta</h4>
              <p class="text-muted small">Preencha os dados abaixo</p>
            </div>

            <form @submit.prevent="handleRegister">
              <!-- Nome -->
              <div class="mb-3">
                <label class="form-label fw-semibold">Nome</label>
                <input v-model="form.name" type="text" class="form-control"
                  :class="{ 'is-invalid': errors.name }" placeholder="Seu nome completo" required />
                <div class="invalid-feedback">{{ errors.name?.[0] }}</div>
              </div>

              <!-- E-mail -->
              <div class="mb-3">
                <label class="form-label fw-semibold">E-mail</label>
                <input v-model="form.email" type="email" class="form-control"
                  :class="{ 'is-invalid': errors.email }" placeholder="seu@email.com" required />
                <div class="invalid-feedback">{{ errors.email?.[0] }}</div>
              </div>

              <!-- CPF / CNPJ -->
              <div class="mb-3">
                <label class="form-label fw-semibold">
                  CPF / CNPJ
                  <span class="badge bg-secondary-subtle text-secondary fw-normal ms-1 small">imutável</span>
                </label>
                <div class="input-group">
                  <input
                    :value="form.document"
                    type="text"
                    inputmode="numeric"
                    class="form-control font-monospace"
                    :class="documentInputClass"
                    :placeholder="documentPlaceholder"
                    maxlength="18"
                    autocomplete="off"
                    required
                    @input="onDocumentInput"
                  />
                  <!-- Async status icon -->
                  <span class="input-group-text">
                    <span v-if="documentStatus === 'checking'"
                      class="spinner-border spinner-border-sm text-secondary" style="width:14px;height:14px;"></span>
                    <i v-else-if="documentStatus === 'available'" class="bi bi-check-circle-fill text-success"></i>
                    <i v-else-if="documentStatus === 'taken'"    class="bi bi-x-circle-fill text-danger"></i>
                    <i v-else-if="documentStatus === 'invalid'"  class="bi bi-exclamation-circle-fill text-warning"></i>
                    <i v-else class="bi bi-person-vcard text-muted"></i>
                  </span>
                </div>
                <!-- Server error -->
                <div v-if="errors.document" class="text-danger small mt-1">{{ errors.document[0] }}</div>
                <!-- Async hints -->
                <div v-else-if="documentStatus === 'available'" class="text-success small mt-1">
                  <i class="bi bi-check-circle me-1"></i>{{ documentTypeLabel }} disponível para cadastro.
                </div>
                <div v-else-if="documentStatus === 'taken'" class="text-danger small mt-1">
                  <i class="bi bi-x-circle me-1"></i>Este {{ documentTypeLabel }} já está cadastrado.
                </div>
                <div v-else-if="documentStatus === 'invalid'" class="text-warning small mt-1">
                  <i class="bi bi-exclamation-circle me-1"></i>{{ documentTypeLabel }} inválido. Verifique os dígitos.
                </div>
                <div v-else class="form-text">
                  <i class="bi bi-lock me-1"></i>Não poderá ser alterado após o cadastro. Pode ser usado como chave PIX.
                </div>
              </div>

              <!-- Telefone -->
              <div class="mb-3">
                <label class="form-label fw-semibold">Celular <span class="text-muted fw-normal small">(opcional)</span></label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-phone"></i></span>
                  <input
                    :value="form.phone"
                    type="tel"
                    inputmode="numeric"
                    class="form-control"
                    :class="phoneInputClass"
                    placeholder="(XX) XXXXX-XXXX"
                    maxlength="15"
                    autocomplete="tel"
                    @input="onPhoneInput"
                  />
                </div>
                <div v-if="errors.phone" class="text-danger small mt-1">{{ errors.phone[0] }}</div>
                <div v-else-if="phoneStatus === 'valid'" class="text-success small mt-1">
                  <i class="bi bi-check-circle me-1"></i>Celular válido. Será usado como chave PIX automaticamente.
                </div>
                <div v-else-if="phoneStatus === 'invalid'" class="text-warning small mt-1">
                  <i class="bi bi-exclamation-circle me-1"></i>Número incompleto. Deve ter 10 ou 11 dígitos.
                </div>
                <div v-else class="form-text">
                  <i class="bi bi-shield-check me-1"></i>Será registrado como chave PIX ao criar a conta.
                </div>
              </div>

              <!-- Senha -->
              <div class="mb-3">
                <label class="form-label fw-semibold">Senha</label>
                <input v-model="form.password" type="password" class="form-control"
                  :class="{ 'is-invalid': errors.password }" placeholder="Mínimo 8 caracteres" required />
                <div class="invalid-feedback">{{ errors.password?.[0] }}</div>
              </div>

              <!-- Confirmar senha -->
              <div class="mb-4">
                <label class="form-label fw-semibold">Confirmar senha</label>
                <input v-model="form.password_confirmation" type="password" class="form-control"
                  :class="{ 'is-invalid': errors.password_confirmation }" placeholder="Repita a senha" required />
                <div class="invalid-feedback">{{ errors.password_confirmation?.[0] }}</div>
              </div>

              <button type="submit" class="btn btn-primary w-100" :disabled="isSubmitDisabled">
                <span v-if="loading" class="spinner-border spinner-border-sm me-2"></span>
                Criar conta
              </button>
            </form>

            <div v-if="errorMessage" class="alert alert-danger mt-3 py-2 small">{{ errorMessage }}</div>

            <p class="text-center mt-3 mb-0 small">
              Já tem conta?
              <router-link to="/login" class="text-primary fw-semibold">Entrar</router-link>
            </p>
          </div><!-- /card (v-else form) -->
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onUnmounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { authService } from '@/services/authService'
import { maskDocument, detectType } from '@/utils/documentMask'
import { useDocumentValidation } from '@/composables/useDocumentValidation'

const auth = useAuthStore()

const form = ref({
  name:                  '',
  email:                 '',
  document:              '',
  phone:                 '',
  password:              '',
  password_confirmation: '',
})
const loading      = ref(false)
const errors       = ref({})
const errorMessage = ref('')

// Controla exibição da tela de sucesso pós-cadastro
const registered = ref(false)

// ─── Reenvio de e-mail (tela de sucesso) ─────────────────────────────────────
const resendLoading = ref(false)
const resendCooldown = ref(0)
const resendMessage  = ref('')
let cooldownTimer = null

async function resendEmail() {
  resendLoading.value = true
  resendMessage.value = ''
  try {
    await authService.resendVerificationPublic(form.value.email)
    resendMessage.value = 'E-mail reenviado! Verifique sua caixa de entrada.'
    resendCooldown.value = 30
    cooldownTimer = setInterval(() => {
      resendCooldown.value--
      if (resendCooldown.value <= 0) clearInterval(cooldownTimer)
    }, 1000)
  } catch {
    resendMessage.value = 'Não foi possível reenviar. Tente novamente.'
  } finally {
    resendLoading.value = false
  }
}

onUnmounted(() => clearInterval(cooldownTimer))

// ─── Phone field ─────────────────────────────────────────────────────────────
const phoneStatus = computed(() => {
  const digits = form.value.phone.replace(/\D/g, '')
  if (!digits) return 'empty'
  if (digits.length >= 10 && digits.length <= 11) return 'valid'
  return 'invalid'
})

const phoneInputClass = computed(() => ({
  'is-invalid': !!errors.value.phone || phoneStatus.value === 'invalid',
  'is-valid':   phoneStatus.value === 'valid',
}))

function maskPhone(value) {
  const digits = value.replace(/\D/g, '').slice(0, 11)
  if (digits.length <= 2)  return digits.replace(/(\d{1,2})/, '($1')
  if (digits.length <= 6)  return digits.replace(/(\d{2})(\d+)/, '($1) $2')
  if (digits.length <= 10) return digits.replace(/(\d{2})(\d{4})(\d+)/, '($1) $2-$3')
  return digits.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3')
}

function onPhoneInput(e) {
  const masked = maskPhone(e.target.value)
  form.value.phone = masked
  e.target.value   = masked
  errors.value.phone = undefined
}

// ─── Document field ───────────────────────────────────────────────────────────
const { documentStatus, checkDocumentAvailability, resetDocumentCheck } = useDocumentValidation()

function onDocumentInput(e) {
  const masked      = maskDocument(e.target.value)
  form.value.document = masked
  e.target.value    = masked
  errors.value.document = undefined
  checkDocumentAvailability(masked)
}

const documentTypeLabel = computed(() => {
  const type = detectType(form.value.document)
  if (type === 'cpf')  return 'CPF'
  if (type === 'cnpj') return 'CNPJ'
  return 'CPF/CNPJ'
})

const documentPlaceholder = computed(() =>
  detectType(form.value.document) === 'cnpj'
    ? '00.000.000/0000-00'
    : '000.000.000-00',
)

const documentInputClass = computed(() => ({
  'is-invalid': !!errors.value.document || documentStatus.value === 'taken' || documentStatus.value === 'invalid',
  'is-valid':   documentStatus.value === 'available',
}))

const isSubmitDisabled = computed(() =>
  loading.value
  || documentStatus.value === 'checking'
  || documentStatus.value === 'taken'
  || documentStatus.value === 'invalid'
  || phoneStatus.value === 'invalid',
)

// ─── Submit ───────────────────────────────────────────────────────────────────
async function handleRegister() {
  loading.value      = true
  errors.value       = {}
  errorMessage.value = ''
  try {
    const payload = {
      ...form.value,
      document: form.value.document?.replace(/\D/g, '') || undefined,
      phone:    form.value.phone?.replace(/\D/g, '') || undefined,
    }
    await auth.register(payload)
    // Mostra tela de sucesso (sem redirecionar — aguarda ativação por e-mail)
    registered.value = true
  } catch (e) {
    if (e.response?.status === 422) {
      errors.value = e.response.data.errors || {}
    } else {
      errorMessage.value = e.response?.data?.message || 'Erro ao criar conta.'
    }
  } finally {
    loading.value = false
  }
}
</script>
