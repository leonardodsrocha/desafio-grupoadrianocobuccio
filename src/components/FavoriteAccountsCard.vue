<template>
  <div class="card border-0 shadow-sm">
    <div class="card-body">
      <div class="d-flex align-items-center mb-3">
        <i class="bi bi-star-fill text-warning me-2"></i>
        <h6 class="mb-0 fw-semibold">Contas Favoritadas</h6>
        <span v-if="favorites.length" class="badge bg-secondary ms-2">{{ favorites.length }}</span>
      </div>

      <!-- Loading skeleton -->
      <div v-if="loading" class="d-flex gap-2 flex-wrap">
        <div
          v-for="n in 3"
          :key="n"
          class="favorite-item skeleton-box"
          style="width: 130px; height: 72px;"
        ></div>
      </div>

      <!-- Empty state -->
      <div v-else-if="!favorites.length" class="text-center py-3 text-muted">
        <i class="bi bi-star fs-3 d-block mb-2 opacity-50"></i>
        <small>Nenhuma conta favoritada ainda.<br>Faça uma transferência para favoritar contatos.</small>
      </div>

      <!-- Favorites list -->
      <div v-else class="d-flex gap-2 flex-wrap">
        <button
          v-for="fav in favorites"
          :key="fav.id"
          type="button"
          class="favorite-item btn text-start p-2 border rounded-3 position-relative"
          :class="itemClass(fav)"
          :disabled="isDisabled(fav)"
          @click="handleClick(fav)"
        >
          <!-- Avatar initials -->
          <div class="d-flex align-items-center gap-2">
            <div
              class="avatar-circle flex-shrink-0"
              :class="selectedId === fav.id ? 'bg-primary text-white' : 'bg-secondary-subtle text-secondary'"
            >
              {{ initials(fav.account?.name) }}
            </div>
            <div class="overflow-hidden">
              <div class="fw-semibold text-truncate small" style="max-width: 100px;">
                {{ fav.account?.name }}
              </div>
              <div class="text-muted" style="font-size: 0.7rem;">
                <span v-if="fav.account?.account_number">
                  <i class="bi bi-bank me-1"></i>{{ fav.account.account_number }}
                </span>
              </div>
            </div>
          </div>

          <!-- Selected checkmark -->
          <span
            v-if="selectedId === fav.id"
            class="position-absolute top-0 end-0 translate-middle badge rounded-circle bg-primary"
            style="font-size: 0.6rem; padding: 4px 5px;"
          >
            <i class="bi bi-check-lg"></i>
          </span>

          <!-- Delete button -->
          <button
            type="button"
            class="favorite-delete btn btn-sm p-0 text-danger border-0 bg-transparent position-absolute bottom-0 end-0 me-1 mb-1"
            title="Remover favorito"
            @click.stop="handleDelete(fav)"
          >
            <i class="bi bi-x-circle-fill" style="font-size: 0.8rem;"></i>
          </button>
        </button>
      </div>

      <!-- Selected hint -->
      <div v-if="selectedId" class="mt-2 small text-primary">
        <i class="bi bi-info-circle me-1"></i>
        Clique no favorito novamente para deselecionar e limpar o formulário.
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useConfirm } from '@/composables/useConfirm'

const props = defineProps({
  favorites:  { type: Array,  default: () => [] },
  selectedId: { type: Number, default: null },
  loading:    { type: Boolean, default: false },
})

const emit = defineEmits(['select', 'deselect', 'delete'])

const { confirm } = useConfirm()

async function handleDelete(fav) {
  const ok = await confirm({
    title:        'Remover favorito',
    message:      `Deseja remover "${fav.account?.name ?? 'este contato'}" dos favoritos?`,
    confirmLabel: 'Remover',
    confirmClass: 'btn-danger',
  })
  if (ok) emit('delete', fav)
}

function handleClick(fav) {
  if (props.selectedId === fav.id) {
    emit('deselect', fav)
  } else {
    emit('select', fav)
  }
}

function isDisabled(fav) {
  return props.selectedId !== null && props.selectedId !== fav.id
}

function itemClass(fav) {
  if (props.selectedId === fav.id) {
    return 'border-primary shadow-sm bg-primary-subtle'
  }
  if (props.selectedId !== null) {
    return 'opacity-50 border-secondary-subtle bg-light'
  }
  return 'border-secondary-subtle bg-white favorite-item-hover'
}

function initials(name) {
  if (!name) return '?'
  return name
    .split(' ')
    .filter(Boolean)
    .slice(0, 2)
    .map((w) => w[0].toUpperCase())
    .join('')
}
</script>

<style scoped>
.favorite-item {
  min-width: 130px;
  max-width: 170px;
  cursor: pointer;
  transition: all 0.15s ease;
}

.favorite-item-hover:hover {
  border-color: var(--bs-primary) !important;
  background-color: var(--bs-primary-bg-subtle) !important;
}

.favorite-delete {
  opacity: 0;
  transition: opacity 0.15s ease;
}

.favorite-item:hover .favorite-delete {
  opacity: 1;
}

.avatar-circle {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.75rem;
  font-weight: 700;
  flex-shrink: 0;
}

.skeleton-box {
  border-radius: 0.5rem;
  background: linear-gradient(90deg, #e9ecef 25%, #dee2e6 50%, #e9ecef 75%);
  background-size: 200% 100%;
  animation: skeleton-shimmer 1.4s infinite;
}

@keyframes skeleton-shimmer {
  0%   { background-position: 200% 0; }
  100% { background-position: -200% 0; }
}
</style>
