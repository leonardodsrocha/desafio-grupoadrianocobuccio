<template>
  <div class="min-vh-100 d-flex align-items-center bg-light">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">

          <!-- ✅ Senha redefinida -->
          <div v-if="success" class="card p-4 shadow-sm text-center">
            <div class="mb-3">
              <i class="bi bi-check-circle text-success" style="font-size:3rem"></i>
            </div>
            <h5 class="fw-bold mb-2">Senha redefinida!</h5>
            <p class="text-muted small mb-4">
              Sua senha foi alterada com sucesso. Você já pode entrar com sua nova senha.
            </p>
            <router-link to="/login" class="btn btn-primary w-100">
              Ir para o login
            </router-link>
          </div>

          <!-- ❌ Link inválido/expirado -->
          <div v-else-if="invalidToken" class="card p-4 shadow-sm text-center">
            <div class="mb-3">
              <i class="bi bi-x-circle text-danger" style="font-size:3rem"></i>
            </div>
            <h5 class="fw-bold mb-2">Link inválido ou expirado</h5>
            <p class="text-muted small mb-4">
              {{ errorMessage }}
            </p>
            <router-link to="/forgot-password" class="btn btn-primary w-100">
              Solicitar novo link
            </router-link>
          </div>

          <!-- 📝 Formulário de nova senha -->
          <div v-else class="card p-4 shadow-sm">
            <div class="text-center mb-4">
              <i class="bi bi-lock text-primary" style="font-size:2.5rem"></i>
              <h4 class="mt-2 fw-bold">Nova senha</h4>
              <p class="text-muted small">Crie uma nova senha para sua conta.</p>
            </div>

            <form @submit.prevent="handleSubmit">
              <div class="mb-3">
                <label class="form-label fw-semibold">Nova senha</label>
                <input v-model="form.password" type="password" class="form-control"
                  :class="{ 'is-invalid': errors.password }"
                  placeholder="Mínimo 8 caracteres" required minlength="8" />
                <div class="invalid-feedback">{{ errors.password?.[0] }}</div>
              </div>

              <div class="mb-4">
                <label class="form-label fw-semibold">Confirmar nova senha</label>
                <input v-model="form.password_confirmation" type="password" class="form-control"
                  :class="{ 'is-invalid': errors.password_confirmation || passwordMismatch }"
                  placeholder="Repita a nova senha" required />
                <div v-if="passwordMismatch" class="invalid-feedback d-block">
                  As senhas não coincidem.
                </div>
                <div class="invalid-feedback">{{ errors.password_confirmation?.[0] }}</div>
              </div>

              <button type="submit" class="btn btn-primary w-100"
                :disabled="loading || passwordMismatch || !form.password">
                <span v-if="loading" class="spinner-border spinner-border-sm me-2"></span>
                Redefinir senha
              </button>
            </form>
          </div>

        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { authService } from '@/services/authService'

const route = useRoute()

const form = ref({ password: '', password_confirmation: '' })
const loading      = ref(false)
const errors       = ref({})
const success      = ref(false)
const invalidToken = ref(false)
const errorMessage = ref('')

// Token e e-mail vêm dos query params da URL (?token=xxx&email=xxx).
const token = ref('')
const email = ref('')

onMounted(() => {
  token.value = String(route.query.token || '')
  email.value = String(route.query.email || '')

  if (!token.value || !email.value) {
    invalidToken.value = true
    errorMessage.value = 'O link de redefinição é inválido. Solicite um novo.'
  }
})

const passwordMismatch = computed(() =>
  !!form.value.password_confirmation &&
  form.value.password !== form.value.password_confirmation
)

async function handleSubmit() {
  if (passwordMismatch.value) return
  loading.value = true
  errors.value  = {}
  try {
    await authService.resetPassword({
      email:                 email.value,
      token:                 token.value,
      password:              form.value.password,
      password_confirmation: form.value.password_confirmation,
    })
    success.value = true
  } catch (e) {
    if (e.response?.status === 422) {
      const data = e.response.data
      if (data.errors) {
        errors.value = data.errors
      } else {
        // Token inválido ou expirado.
        invalidToken.value = true
        errorMessage.value = data.message || 'O link de redefinição expirou.'
      }
    } else {
      invalidToken.value = true
      errorMessage.value = 'Ocorreu um erro. Solicite um novo link.'
    }
  } finally {
    loading.value = false
  }
}
</script>
