<template>
  <div>
    <NavBar v-if="auth.isAuthenticated" />
    <EmailVerificationBanner v-if="auth.isAuthenticated" />

    <!-- Email verification toast -->
    <div v-if="verificationToast.show"
         class="position-fixed top-0 start-50 translate-middle-x mt-3"
         style="z-index:9999;min-width:320px;">
      <div :class="['alert', verificationToast.type === 'success' ? 'alert-success' : 'alert-danger',
                    'd-flex align-items-center gap-2 shadow']" role="alert">
        <i :class="['bi', verificationToast.type === 'success' ? 'bi-check-circle-fill' : 'bi-x-circle-fill']"></i>
        <span>{{ verificationToast.message }}</span>
        <button type="button" class="btn-close ms-auto" @click="verificationToast.show = false"></button>
      </div>
    </div>

    <router-view />
    <ConfirmModal />
  </div>
</template>

<script setup>
import { onMounted, onUnmounted, reactive } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import NavBar from '@/components/NavBar.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import EmailVerificationBanner from '@/components/EmailVerificationBanner.vue'
import { useAuthStore } from '@/stores/auth'

const auth   = useAuthStore()
const router = useRouter()
const route  = useRoute()

const verificationToast = reactive({ show: false, type: 'success', message: '' })

function handleUnauthorized() {
  if (!auth.isAuthenticated) return
  auth.clearSession()
  router.push('/login')
}

onMounted(async () => {
  window.addEventListener('wallet:unauthorized', handleUnauthorized)

  // Trata o redirecionamento após o clique no link de verificação de e-mail.
  const emailVerified = route.query.email_verified
  const emailError    = route.query.email_error

  if (emailVerified === '1') {
    // Atualiza o perfil para refletir o e-mail verificado.
    if (auth.isAuthenticated) {
      try { await auth.fetchProfile() } catch (_) {}
    }
    verificationToast.type    = 'success'
    verificationToast.message = '✅ E-mail confirmado com sucesso! Sua conta está ativa.'
    verificationToast.show    = true
    router.replace({ query: {} })
    setTimeout(() => { verificationToast.show = false }, 8000)
  } else if (emailError === 'invalid_link') {
    verificationToast.type    = 'danger'
    verificationToast.message = '❌ Link de verificação inválido ou expirado. Solicite um novo link.'
    verificationToast.show    = true
    router.replace({ query: {} })
    setTimeout(() => { verificationToast.show = false }, 8000)
  }
})

onUnmounted(() => window.removeEventListener('wallet:unauthorized', handleUnauthorized))
</script>
