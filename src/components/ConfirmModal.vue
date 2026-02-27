<template>
  <Teleport to="body">
    <Transition name="confirm-fade">
      <div v-if="state.visible" class="confirm-backdrop" @mousedown.self="_answer(false)">
        <div class="confirm-dialog card shadow-lg border-0" role="dialog" aria-modal="true">
          <div class="card-header border-bottom-0 pt-4 pb-0 px-4 bg-transparent d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-circle-fill text-warning fs-5"></i>
            <h6 class="mb-0 fw-bold">{{ state.title }}</h6>
          </div>
          <div class="card-body px-4 py-3">
            <p class="mb-0 text-secondary" style="font-size:.925rem;">{{ state.message }}</p>
          </div>
          <div class="card-footer bg-transparent border-top-0 pb-4 px-4 d-flex justify-content-end gap-2">
            <button class="btn btn-outline-secondary btn-sm px-3" @click="_answer(false)">Cancelar</button>
            <button class="btn btn-sm px-3" :class="state.confirmClass" @click="_answer(true)">
              {{ state.confirmLabel }}
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { useConfirm } from '@/composables/useConfirm'

const { _state: state, _answer } = useConfirm()
</script>

<style scoped>
.confirm-backdrop {
  position: fixed;
  inset: 0;
  z-index: 1060;
  background: rgba(0, 0, 0, .45);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
}

.confirm-dialog {
  width: 100%;
  max-width: 420px;
  border-radius: .75rem;
}

/* Transition */
.confirm-fade-enter-active,
.confirm-fade-leave-active {
  transition: opacity .18s ease;
}
.confirm-fade-enter-active .confirm-dialog,
.confirm-fade-leave-active .confirm-dialog {
  transition: transform .18s ease;
}
.confirm-fade-enter-from,
.confirm-fade-leave-to {
  opacity: 0;
}
.confirm-fade-enter-from .confirm-dialog {
  transform: scale(.95);
}
</style>
