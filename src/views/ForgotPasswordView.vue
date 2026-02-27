<template>
  <div class="min-vh-100 d-flex align-items-center bg-light">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">

          <!-- ✅ E-mail enviado -->
          <div v-if="sent" class="card p-4 shadow-sm text-center">
            <div class="mb-3">
              <i class="bi bi-envelope-check text-success" style="font-size:3rem"></i>
            </div>
            <h5 class="fw-bold mb-2">Verifique seu e-mail</h5>
            <p class="text-muted small mb-4">
              Se as informações estiverem corretas, você receberá um e-mail com o link para redefinir sua senha.
              Verifique também a pasta de spam.
            </p>
            <router-link to="/login" class="btn btn-primary w-100">
              Voltar ao login
            </router-link>
          </div>

          <!-- 📝 Formulário -->
          <div v-else class="card p-4 shadow-sm">
            <div class="text-center mb-4">
              <i class="bi bi-shield-lock text-primary" style="font-size:2.5rem"></i>
              <h4 class="mt-2 fw-bold">Redefinir senha</h4>
              <p class="text-muted small">Informe seu e-mail e documento para receber o link de redefinição.</p>
            </div>

            <form @submit.prevent="handleSubmit">
              <div class="mb-3">
                <label class="form-label fw-semibold">E-mail</label>
                <input v-model="form.email" type="email" class="form-control"
                  :class="{ 'is-invalid': errors.email }"
                  placeholder="seu@email.com" required />
                <div class="invalid-feedback">{{ errors.email?.[0] }}</div>
              </div>

              <div class="mb-4">
                <label class="form-label fw-semibold">CPF / CNPJ</label>
                <input
                  :value="form.document"
                  type="text"
                  inputmode="numeric"
                  class="form-control font-monospace"
                  :class="{ 'is-invalid': errors.document }"
                  placeholder="000.000.000-00"
                  maxlength="18"
                  autocomplete="off"
                  required
                  @input="onDocumentInput"
                />
                <div class="invalid-feedback">{{ errors.document?.[0] }}</div>
              </div>

              <button type="submit" class="btn btn-primary w-100" :disabled="loading">
                <span v-if="loading" class="spinner-border spinner-border-sm me-2"></span>
                Enviar link de redefinição
              </button>
            </form>

            <p class="text-center mt-3 mb-0 small">
              Lembrou a senha?
              <router-link to="/login" class="text-primary fw-semibold">Entrar</router-link>
            </p>
          </div>

        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { authService } from '@/services/authService'
import { maskDocument } from '@/utils/documentMask'

const form    = ref({ email: '', document: '' })
const loading = ref(false)
const errors  = ref({})
const sent    = ref(false)

function onDocumentInput(e) {
  const masked = maskDocument(e.target.value)
  form.value.document = masked
  e.target.value = masked
  errors.value.document = undefined
}

async function handleSubmit() {
  loading.value = true
  errors.value  = {}
  try {
    await authService.forgotPassword({
      email:    form.value.email,
      document: form.value.document.replace(/\D/g, ''),
    })
    sent.value = true
  } catch (e) {
    if (e.response?.status === 422) {
      errors.value = e.response.data.errors || {}
    }
    // Em qualquer outro erro, exibe sucesso para não revelar se o e-mail existe.
    else {
      sent.value = true
    }
  } finally {
    loading.value = false
  }
}
</script>
