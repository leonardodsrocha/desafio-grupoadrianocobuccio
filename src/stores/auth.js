import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { authService } from '@/services/authService'

export const useAuthStore = defineStore('auth', () => {
  const user  = ref(JSON.parse(localStorage.getItem('user') || 'null'))
  const token = ref(localStorage.getItem('token') || null)

  const isAuthenticated = computed(() => !!token.value)

  async function register(data) {
    const res = await authService.register(data)
    // Sem sessão: o login só é liberado após verificação de e-mail.
    return res.data
  }

  async function login(data) {
    const res = await authService.login(data)
    setSession(res.data)
    return res.data
  }

  async function logout() {
    try { await authService.logout() } catch (_) {}
    clearSession()
  }

  async function fetchProfile() {
    const res = await authService.me()
    user.value = res.data.data
    localStorage.setItem('user', JSON.stringify(user.value))
  }

  function setSession(data) {
    token.value = data.token
    user.value  = data.user
    localStorage.setItem('token', data.token)
    localStorage.setItem('user', JSON.stringify(data.user))
  }

  function clearSession() {
    token.value = null
    user.value  = null
    localStorage.removeItem('token')
    localStorage.removeItem('user')
  }

  return { user, token, isAuthenticated, register, login, logout, fetchProfile, clearSession }
})
