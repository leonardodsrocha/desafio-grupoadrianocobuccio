<template>
  <!-- Only shown to authenticated + unverified users -->
  <div v-if="showBanner"
       class="alert alert-warning d-flex align-items-center justify-content-between gap-3 mb-0 rounded-0 border-0 border-bottom"
       style="border-bottom: 1px solid rgba(0,0,0,.08) !important;"
       role="alert">
    <div class="d-flex align-items-center gap-2">
      <i class="bi bi-envelope-exclamation-fill fs-5"></i>
      <span class="small">
        <strong>Confirme seu e-mail.</strong>
        Enviamos um link de ativação para <strong>{{ auth.user?.email }}</strong>.
        Verifique sua caixa de entrada.
      </span>
    </div>
    <button
      class="btn btn-sm btn-outline-warning py-0 px-2 text-nowrap"
      :disabled="sending"
      @click="resend"
    >
      <span v-if="sending" class="spinner-border spinner-border-sm me-1"></span>
      {{ sent ? 'Enviado ✓' : 'Reenviar' }}
    </button>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { authService } from '@/services/authService'

const auth    = useAuthStore()
const sending = ref(false)
const sent    = ref(false)

const showBanner = computed(() =>
  auth.isAuthenticated && auth.user && auth.user.email_verified === false
)

async function resend() {
  if (sending.value || sent.value) return
  sending.value = true
  try {
    await authService.resendVerification()
    sent.value = true
    // Reseta o estado após 30s para permitir novo reenvio.
    setTimeout(() => { sent.value = false }, 30_000)
  } catch (_) {
    // erro silencioso — usuário pode tentar novamente
  } finally {
    sending.value = false
  }
}
</script>
