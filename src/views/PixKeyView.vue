<template>
  <div class="container py-4" style="max-width: 560px;">
    <!-- Header -->
    <div class="d-flex align-items-center mb-4">
      <router-link to="/dashboard" class="btn btn-outline-secondary btn-sm me-3">
        <i class="bi bi-arrow-left"></i>
      </router-link>
      <h4 class="mb-0"><i class="bi bi-key me-2 text-primary"></i>Minhas Chaves PIX</h4>
    </div>

    <!-- Account number -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <p class="text-muted small mb-1">Número da Conta</p>
        <div class="d-flex align-items-center gap-2">
          <span class="fs-5 fw-bold font-monospace text-primary">{{ auth.user?.account_number ?? '—' }}</span>
          <button
            v-if="auth.user?.account_number"
            class="btn btn-outline-secondary btn-sm"
            title="Copiar número da conta"
            @click="copy(auth.user.account_number, 'account')"
          >
            <i class="bi" :class="copied.account ? 'bi-check2' : 'bi-clipboard'"></i>
          </button>
        </div>
        <p class="text-muted small mt-1 mb-0">Use para receber transferências DOC/TED</p>
      </div>
    </div>

    <!-- Global messages -->
    <div v-if="successMessage" class="alert alert-success py-2 small" role="alert">
      <i class="bi bi-check-circle me-1"></i>{{ successMessage }}
    </div>
    <div v-if="errorMessage" class="alert alert-danger py-2 small" role="alert">
      <i class="bi bi-exclamation-triangle me-1"></i>{{ errorMessage }}
    </div>

    <!-- PIX Keys list -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="bi bi-list-ul me-2 text-primary"></i>Chaves cadastradas</h6>
        <span v-if="listLoading" class="spinner-border spinner-border-sm text-secondary"></span>
      </div>

      <div v-if="!listLoading && pixKeys.length === 0" class="card-body text-muted small py-3">
        <i class="bi bi-info-circle me-1"></i>Nenhuma chave PIX cadastrada ainda.
      </div>

      <ul v-else class="list-group list-group-flush">
        <li
          v-for="key in pixKeys"
          :key="key.id"
          class="list-group-item d-flex align-items-center gap-3 py-3"
        >
          <!-- Type icon -->
          <div class="flex-shrink-0 text-center" style="width: 36px;">
            <i class="bi fs-4" :class="typeIcon(key.type)" :style="{ color: typeColor(key.type) }"></i>
          </div>

          <!-- Key info -->
          <div class="flex-grow-1 overflow-hidden">
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <span class="fw-semibold small">{{ key.type_label }}</span>
              <span
                class="badge small"
                :class="key.status ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary'"
              >
                {{ key.status ? 'Ativa' : 'Inativa' }}
              </span>
              <span v-if="key.type === 'email'" class="badge bg-warning-subtle text-warning border border-warning-subtle small">
                <i class="bi bi-lock me-1"></i>Imutável
              </span>
              <span v-if="key.type === 'document'" class="badge bg-warning-subtle text-warning border border-warning-subtle small">
                <i class="bi bi-lock me-1"></i>Imutável
              </span>
            </div>
            <div class="d-flex align-items-center gap-1 mt-1">
              <span class="text-muted small font-monospace text-truncate">{{ key.key_masked }}</span>
              <button
                class="btn btn-link btn-sm p-0 text-muted"
                title="Copiar"
                @click="copy(key.key, `k${key.id}`)"
              >
                <i class="bi small" :class="copied[`k${key.id}`] ? 'bi-check2 text-success' : 'bi-clipboard'"></i>
              </button>
            </div>
          </div>

          <!-- Actions -->
          <div class="flex-shrink-0 d-flex gap-1">
            <!-- Toggle status (all types) -->
            <button
              class="btn btn-sm"
              :class="key.status ? 'btn-outline-warning' : 'btn-outline-success'"
              :title="key.status ? 'Desativar' : 'Ativar'"
              :disabled="toggling === key.id"
              @click="handleToggle(key)"
            >
              <span v-if="toggling === key.id" class="spinner-border spinner-border-sm"></span>
              <i v-else class="bi" :class="key.status ? 'bi-pause-circle' : 'bi-play-circle'"></i>
            </button>
            <!-- Delete (hidden for document and email) -->
            <button
              v-if="key.type !== 'document' && key.type !== 'email'"
              class="btn btn-sm btn-outline-danger"
              title="Remover"
              :disabled="deleting === key.id"
              @click="handleDelete(key)"
            >
              <span v-if="deleting === key.id" class="spinner-border spinner-border-sm"></span>
              <i v-else class="bi bi-trash"></i>
            </button>
          </div>
        </li>
      </ul>
    </div>

    <!-- Add new key form -->
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-transparent border-bottom">
        <h6 class="mb-0"><i class="bi bi-plus-circle me-2 text-success"></i>Adicionar chave PIX</h6>
      </div>
      <div class="card-body">
        <!-- All addable types already registered -->
        <div v-if="!listLoading && availableTypes.length === 0" class="text-muted small">
          <i class="bi bi-check-circle-fill text-success me-1"></i>
          Todas as chaves PIX disponíveis já estão cadastradas. Para liberar um tipo, exclua a chave correspondente na lista acima.
        </div>

        <form v-else @submit.prevent="handleAdd">
          <!-- Type selector -->
          <div class="mb-3">
            <label class="form-label fw-semibold">Tipo de chave</label>
            <select v-model="addForm.type" class="form-select" @change="addForm.key = ''; addErrors = {}">
              <option value="">Selecione…</option>
              <option v-for="t in availableTypes" :key="t.value" :value="t.value">{{ t.label }}</option>
            </select>
            <div class="form-text"><i class="bi bi-lock me-1"></i>A chave CPF/CNPJ e e-mail são geradas automaticamente no cadastro.</div>
            <div v-if="addErrors.type" class="text-danger small mt-1">{{ addErrors.type[0] }}</div>
          </div>

          <!-- Key input -->
          <div v-if="addForm.type" class="mb-3">
            <label class="form-label fw-semibold">Número de celular</label>
            <input
              :value="addForm.key"
              type="tel"
              inputmode="numeric"
              class="form-control"
              :class="{ 'is-invalid': addErrors.key }"
              placeholder="(XX) XXXXX-XXXX"
              maxlength="15"
              @input="onAddKeyInput"
            />
            <div v-if="addErrors.key" class="invalid-feedback">{{ addErrors.key[0] }}</div>
          </div>

          <button
            type="submit"
            class="btn btn-success"
            :disabled="!addForm.type || !addForm.key || adding"
          >
            <span v-if="adding" class="spinner-border spinner-border-sm me-2"></span>
            <i v-else class="bi bi-plus-lg me-2"></i>
            {{ adding ? 'Salvando…' : 'Adicionar chave' }}
          </button>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import pixKeyService from '@/services/pixKeyService'
import { maskDocument } from '@/utils/documentMask'
import { useConfirm } from '@/composables/useConfirm'

const auth = useAuthStore()

// ─── State ─────────────────────────────────────────────────────────────────────
const pixKeys       = ref([])
const listLoading   = ref(false)
const successMessage = ref('')
const errorMessage   = ref('')
const copied        = reactive({})

const toggling = ref(null)  // id da chave sendo alternada
const deleting = ref(null)  // id da chave sendo excluída

const { confirm } = useConfirm()

const adding    = ref(false)
const addErrors = reactive({})
const addForm   = reactive({ type: '', key: '' })

// Tipos que o usuário pode adicionar manualmente (e-mail e documento são criados automaticamente)
const ALL_ADDABLE_TYPES = [
  { value: 'phone', label: 'Celular' },
]

const availableTypes = computed(() => {
  const registered = new Set(pixKeys.value.map(k => k.type))
  return ALL_ADDABLE_TYPES.filter(t => !registered.has(t.value))
})

// ─── Load keys ─────────────────────────────────────────────────────────────────
async function loadKeys() {
  listLoading.value = true
  try {
    const res  = await pixKeyService.getPixKeys()
    pixKeys.value = res.data.data
  } catch {
    errorMessage.value = 'Erro ao carregar chaves PIX.'
  } finally {
    listLoading.value = false
  }
}

onMounted(loadKeys)

// ─── Type helpers ──────────────────────────────────────────────────────────────
function typeIcon(type) {
  return { email: 'bi-envelope-fill', phone: 'bi-phone-fill', document: 'bi-person-vcard-fill' }[type] ?? 'bi-key-fill'
}

function typeColor(type) {
  return { email: '#0d6efd', phone: '#198754', document: '#fd7e14' }[type] ?? '#6c757d'
}

// ─── Masks ─────────────────────────────────────────────────────────────────────
function phoneMask(value) {
  const d = String(value).replace(/\D/g, '').slice(0, 11)
  if (d.length === 0) return ''
  if (d.length <= 2)  return `(${d}`
  if (d.length <= 7)  return `(${d.slice(0, 2)}) ${d.slice(2)}`
  return `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`
}

function onAddKeyInput(e) {
  if (addForm.type === 'phone') {
    addForm.key = phoneMask(e.target.value)
  } else {
    addForm.key = maskDocument(e.target.value)
  }
}

// ─── Toggle status ─────────────────────────────────────────────────────────────
async function handleToggle(key) {
  toggling.value      = key.id
  successMessage.value = ''
  errorMessage.value   = ''
  try {
    const res = await pixKeyService.togglePixKey(key.id)
    const idx = pixKeys.value.findIndex(k => k.id === key.id)
    if (idx !== -1) pixKeys.value[idx] = res.data.data
    successMessage.value = res.data.message
  } catch (err) {
    errorMessage.value = err.response?.data?.message ?? 'Erro ao alterar chave PIX.'
  } finally {
    toggling.value = null
  }
}

// ─── Delete key ────────────────────────────────────────────────────────────────
async function handleDelete(key) {
  const ok = await confirm({ title: 'Remover chave PIX', message: `Tem certeza que deseja remover a chave ${key.type_label}? Esta ação não pode ser desfeita.` })
  if (!ok) return
  deleting.value       = key.id
  successMessage.value = ''
  errorMessage.value   = ''
  try {
    await pixKeyService.deletePixKey(key.id)
    pixKeys.value = pixKeys.value.filter(k => k.id !== key.id)
    successMessage.value = 'Chave PIX removida com sucesso.'
  } catch (err) {
    errorMessage.value = err.response?.data?.message ?? 'Erro ao remover chave PIX.'
  } finally {
    deleting.value = null
  }
}

// ─── Add key ───────────────────────────────────────────────────────────────────
async function handleAdd() {
  Object.keys(addErrors).forEach(k => delete addErrors[k])
  successMessage.value = ''
  errorMessage.value   = ''
  adding.value = true
  try {
    const res = await pixKeyService.addPixKey({ type: addForm.type, key: addForm.key })
    pixKeys.value.push(res.data.data)
    successMessage.value = res.data.message
    addForm.type = ''
    addForm.key  = ''
  } catch (err) {
    if (err.response?.status === 422) {
      const errs = err.response.data.errors ?? {}
      Object.assign(addErrors, errs)
      errorMessage.value = err.response.data.message ?? 'Dados inválidos.'
    } else {
      errorMessage.value = err.response?.data?.message ?? 'Erro ao adicionar chave PIX.'
    }
  } finally {
    adding.value = false
  }
}

// ─── Copy to clipboard ─────────────────────────────────────────────────────────
async function copy(text, copyKey) {
  try {
    await navigator.clipboard.writeText(text)
    copied[copyKey] = true
    setTimeout(() => (copied[copyKey] = false), 2000)
  } catch (_) {}
}
</script>
