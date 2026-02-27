<template>
  <div class="min-vh-100 d-flex align-items-center bg-light">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
          <div class="card p-4 shadow-sm">
            <div class="text-center mb-4">
              <i class="bi bi-wallet2 text-primary" style="font-size:2.5rem"></i>
              <h4 class="mt-2 fw-bold">Carteira Digital</h4>
              <p class="text-muted small">Entre na sua conta</p>
            </div>

            <form @submit.prevent="handleLogin">
              <div class="mb-3">
                <label class="form-label fw-semibold">E-mail</label>
                <input v-model="form.email" type="email" class="form-control"
                  :class="{ 'is-invalid': errors.email }" placeholder="seu@email.com" required />
                <div class="invalid-feedback">{{ errors.email?.[0] }}</div>
              </div>

              <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center">
                  <label class="form-label fw-semibold mb-0">Senha</label>
                </div>
                <input v-model="form.password" type="password" class="form-control mt-1"
                  :class="{ 'is-invalid': errors.password }" placeholder="••••••••" required />
                <router-link to="/forgot-password" class="text-primary small">Esqueceu a senha?</router-link>
                <div class="invalid-feedback">{{ errors.password?.[0] }}</div>
              </div>

              <button type="submit" class="btn btn-primary w-100" :disabled="loading">
                <span v-if="loading" class="spinner-border spinner-border-sm me-2"></span>
                Entrar
              </button>
            </form>

            <!-- Erro genérico -->
            <div v-if="errorMessage && !emailNotVerified" class="alert alert-danger mt-3 py-2 small">
              {{ errorMessage }}
            </div>

            <!-- Aviso: conta não ativada -->
            <div v-if="emailNotVerified" class="mt-3">
              <div class="alert alert-warning py-2 small mb-2">
                <i class="bi bi-envelope-exclamation me-1"></i>
                {{ errorMessage }}
              </div>
              <p class="small text-muted mb-1">Não recebeu o e-mail?</p>
              <button class="btn btn-outline-primary btn-sm w-100"
                :disabled="resendLoading || resendCooldown > 0"
                @click="resendEmail">
                <span v-if="resendLoading" class="spinner-border spinner-border-sm me-1"></span>
                <i v-else class="bi bi-send me-1"></i>
                {{ resendCooldown > 0 ? `Reenviar link (${resendCooldown}s)` : 'Reenviar e-mail de ativação' }}
              </button>
              <div v-if="resendFeedback" class="alert mt-2 py-2 small"
                :class="resendFeedback.ok ? 'alert-success' : 'alert-danger'">
                {{ resendFeedback.message }}
              </div>
            </div>

            <p class="text-center mt-3 mb-0 small">
              Não tem conta?
              <router-link to="/register" class="text-primary fw-semibold">Criar conta</router-link>
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { authService } from '@/services/authService'

const auth   = useAuthStore()
const router = useRouter()

const form = ref({ email: '', password: '' })
const loading = ref(false)
const errors  = ref({})
const errorMessage     = ref('')
const emailNotVerified = ref(false)

// ─── Reenvio de ativação ──────────────────────────────────────────────────────
const resendLoading  = ref(false)
const resendCooldown = ref(0)
const resendFeedback = ref(null)
let cooldownTimer = null

async function resendEmail() {
  resendLoading.value  = true
  resendFeedback.value = null
  try {
    const res = await authService.resendVerificationPublic(form.value.email)
    resendFeedback.value = { ok: true, message: res.data.message }
    resendCooldown.value = 30
    cooldownTimer = setInterval(() => {
      resendCooldown.value--
      if (resendCooldown.value <= 0) clearInterval(cooldownTimer)
    }, 1000)
  } catch {
    resendFeedback.value = { ok: false, message: 'Não foi possível reenviar. Tente novamente.' }
  } finally {
    resendLoading.value = false
  }
}

onUnmounted(() => clearInterval(cooldownTimer))

// ─── Login ────────────────────────────────────────────────────────────────────
async function handleLogin() {
  loading.value        = true
  errors.value         = {}
  errorMessage.value   = ''
  emailNotVerified.value = false
  resendFeedback.value = null
  try {
    await auth.login(form.value)
    router.push('/dashboard')
  } catch (e) {
    if (e.response?.status === 422) {
      errors.value = e.response.data.errors || {}
    } else if (e.response?.status === 403 && e.response.data?.email_not_verified) {
      emailNotVerified.value = true
      errorMessage.value = e.response.data.message
    } else {
      errorMessage.value = e.response?.data?.message || 'Erro ao realizar login.'
    }
  } finally {
    loading.value = false
  }
}
</script>
