<template>
  <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container">
      <router-link class="navbar-brand" to="/dashboard">
        <i class="bi bi-wallet2 me-2"></i>Carteira Digital
      </router-link>

      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto align-items-center gap-2">
          <li class="nav-item">
            <router-link class="nav-link" to="/dashboard">
              <i class="bi bi-speedometer2 me-1"></i>Dashboard
            </router-link>
          </li>
          <li class="nav-item">
            <router-link class="nav-link" to="/transactions">
              <i class="bi bi-list-ul me-1"></i>Histórico
            </router-link>
          </li>
          <li class="nav-item">
            <router-link class="nav-link" to="/deposit">
              <i class="bi bi-arrow-down-circle me-1"></i>Depositar
            </router-link>
          </li>
          <li class="nav-item">
            <router-link class="nav-link" to="/transfer">
              <i class="bi bi-arrow-left-right me-1"></i>Transferir
            </router-link>
          </li>
          <li class="nav-item">
            <router-link class="nav-link" to="/pix-key">
              <i class="bi bi-key me-1"></i>Chave PIX
            </router-link>
          </li>
          <li class="nav-item">
            <button class="btn btn-outline-light btn-sm" @click="handleLogout">
              <i class="bi bi-box-arrow-right me-1"></i>Sair
            </button>
          </li>
        </ul>
      </div>
    </div>
  </nav>
</template>

<script setup>
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth   = useAuthStore()
const router = useRouter()

async function handleLogout() {
  await auth.logout()
  router.push('/login')
}
</script>
