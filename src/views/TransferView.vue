<template>
  <div class="container py-4" style="max-width: 580px;">
    <!-- Header -->
    <div class="d-flex align-items-center mb-4">
      <router-link to="/dashboard" class="btn btn-outline-secondary btn-sm me-3">
        <i class="bi bi-arrow-left"></i>
      </router-link>
      <h4 class="mb-0"><i class="bi bi-arrow-left-right me-2 text-primary"></i>Transferir</h4>
    </div>

    <!-- Transfer type toggle -->
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body pb-0">
        <p class="fw-semibold mb-2">Tipo de transferência</p>
        <div class="d-flex gap-2 mb-0">
          <button
            type="button"
            class="btn flex-fill"
            :class="form.transfer_type === 'doc_ted' ? 'btn-primary' : 'btn-outline-secondary'"
            @click="setType('doc_ted')"
          >
            <i class="bi bi-bank me-2"></i>DOC / TED
          </button>
          <button
            type="button"
            class="btn flex-fill"
            :class="form.transfer_type === 'pix' ? 'btn-success' : 'btn-outline-secondary'"
            @click="setType('pix')"
          >
            <i class="bi bi-lightning-charge me-2"></i>PIX
          </button>
        </div>
        <!-- Info bar -->
        <div class="mt-3 mb-0 px-1 pb-3 small text-muted">
          <span v-if="form.transfer_type === 'doc_ted'">
            <i class="bi bi-info-circle me-1"></i>Informe o <strong>número da conta</strong> do destinatário no formato <code>xxxxxx-x</code>.
            <span class="d-block mt-1 text-warning">
              <i class="bi bi-clock me-1"></i>DOC/TED leva <strong>{{ docTedDelay }} segundo{{ docTedDelay === 1 ? '' : 's' }}</strong> para ser processada — o valor é reservado imediatamente.
            </span>
          </span>
          <span v-else>
            <i class="bi bi-info-circle me-1"></i>Informe a <strong>chave PIX</strong> do destinatário (e-mail, telefone ou <strong>CPF/CNPJ</strong>).
            <span class="d-block mt-1 text-success"><i class="bi bi-lightning-charge me-1"></i>PIX é processado instantaneamente.</span>
          </span>
        </div>
      </div>
    </div>

    <!-- Form card -->
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body">
        <div v-if="successMessage" class="alert alert-success py-2" role="alert">
          <i class="bi bi-check-circle me-2"></i>{{ successMessage }}
        </div>
        <div v-if="errorMessage" class="alert alert-danger py-2" role="alert">
          <i class="bi bi-exclamation-triangle me-2"></i>{{ errorMessage }}
        </div>
        <div v-if="favoriteError" class="alert alert-warning py-2" role="alert">
          <i class="bi bi-star me-2"></i>{{ favoriteError }}
        </div>

        <!-- Tag do favorito selecionado -->
        <div
          v-if="lockedByFavorite && selectedFavorite"
          class="alert alert-primary py-2 d-flex align-items-center justify-content-between mb-3"
        >
          <div class="small">
            <i class="bi bi-star-fill text-warning me-2"></i>
            <strong>{{ selectedFavorite.account?.name }}</strong> selecionado dos favoritos
          </div>
          <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" @click="handleDeselect">
            <i class="bi bi-x-lg"></i>
          </button>
        </div>

        <form @submit.prevent="handleTransfer">
          <!-- DOC/TED: account number -->
          <div v-if="form.transfer_type === 'doc_ted'" class="mb-1">
            <label class="form-label fw-semibold">Número da conta</label>
            <input
              :value="form.recipient_account"
              type="text"
              class="form-control font-monospace"
              :class="recipientInputClass('recipient_account')"
              placeholder="000000-0"
              maxlength="8"
              :disabled="lockedByFavorite"
              required
              @input="onAccountInput"
            />
            <div v-if="errors.recipient_account" class="invalid-feedback d-block">{{ errors.recipient_account[0] }}</div>
            <div v-if="!lockedByFavorite" class="form-text">Formato: 6 dígitos + hífen + 1 dígito (ex: 123456-3)</div>
          </div>

          <!-- PIX: type selector + key input -->
          <template v-else>
            <!-- PIX key type combobox -->
            <div class="mb-2">
              <label class="form-label fw-semibold">Tipo de chave PIX</label>
              <select
                v-model="form.pix_key_type"
                class="form-select"
                :disabled="lockedByFavorite"
                required
                @change="onPixKeyTypeChange"
              >
                <option value="">Selecione o tipo…</option>
                <option value="email">E-mail</option>
                <option value="phone">Celular</option>
                <option value="document">CPF / CNPJ</option>
              </select>
            </div>

            <!-- Key input — shown only after a type is chosen -->
            <div v-if="form.pix_key_type" class="mb-1">
              <label class="form-label fw-semibold">Chave PIX</label>
              <input
                :value="form.recipient_pix_key"
                :type="pixKeyInputType"
                :inputmode="pixKeyInputMode"
                class="form-control"
                :class="recipientInputClass('recipient_pix_key')"
                :placeholder="pixKeyPlaceholder"
                :maxlength="pixKeyMaxLength"
                :disabled="lockedByFavorite"
                required
                @input="onPixKeyInput"
              />
              <div v-if="errors.recipient_pix_key" class="invalid-feedback d-block">{{ errors.recipient_pix_key[0] }}</div>
              <div v-if="!lockedByFavorite" class="form-text">{{ pixKeyHint }}</div>
            </div>
          </template>

          <!-- Feedback da busca assíncrona -->
          <div v-if="!lockedByFavorite" class="mb-3 mt-1" style="min-height: 20px;">
            <div v-if="lookupStatus === 'loading'" class="small text-muted d-flex align-items-center gap-1">
              <span class="spinner-border spinner-border-sm" style="width:12px;height:12px;"></span>
              Buscando destinatário…
            </div>
            <div v-else-if="lookupStatus === 'found'" class="small text-success d-flex align-items-center gap-1">
              <i class="bi bi-person-check-fill"></i>
              <strong>{{ recipient.name }}</strong>
              <span class="text-muted">— {{ recipient.email }}</span>
            </div>
            <div v-else-if="lookupStatus === 'not_found'" class="small text-danger d-flex align-items-center gap-1">
              <i class="bi bi-person-x-fill"></i>
              Nenhum usuário encontrado com esse dado.
            </div>
          </div>
          <div v-else class="mb-3"></div>

          <!-- Amount -->
          <div class="mb-3">
            <div class="d-flex justify-content-between align-items-baseline mb-1">
              <label class="form-label fw-semibold mb-0">Valor (R$)</label>
              <span class="small text-muted">
                Saldo disponível:
                <span class="fw-semibold" :class="auth.user?.balance > 0 ? 'text-success' : 'text-danger'">
                  {{ formatCurrency(auth.user?.balance ?? 0) }}
                </span>
              </span>
            </div>
            <div class="input-group">
              <span class="input-group-text">R$</span>
              <input
                v-model="form.amount"
                type="number"
                step="0.01"
                min="0.01"
                class="form-control"
                :class="{ 'is-invalid': errors.amount }"
                placeholder="0,00"
                required
              />
              <div class="invalid-feedback">{{ errors.amount?.[0] }}</div>
            </div>
            <!-- Balance after transfer -->
            <div v-if="form.amount > 0" class="d-flex align-items-center gap-1 mt-1 small">
              <i class="bi bi-arrow-right-short text-muted"></i>
              <span class="text-muted">Saldo após a transferência:</span>
              <span class="fw-semibold ms-1" :class="balanceAfterTransfer >= 0 ? 'text-primary' : 'text-danger'">
                {{ formatCurrency(balanceAfterTransfer) }}
              </span>
              <span v-if="balanceAfterTransfer < 0" class="text-danger ms-1">
                <i class="bi bi-exclamation-circle-fill"></i> Saldo insuficiente
              </span>
            </div>
          </div>

          <!-- Description -->
          <div class="mb-4">
            <label class="form-label fw-semibold">
              Descrição <span class="text-muted fw-normal">(opcional)</span>
            </label>
            <input
              v-model="form.description"
              type="text"
              class="form-control"
              placeholder="Ex: Pagamento aluguel"
              maxlength="255"
            />
          </div>

          <!-- Botão Favoritar contato (aparece acima do enviar quando destinatário é novo) -->
          <button
            v-if="canFavorite"
            type="button"
            class="btn btn-outline-warning w-100 mb-2 d-flex align-items-center justify-content-center gap-2"
            :disabled="favoriteAdding"
            @click="handleAddFavorite"
          >
            <span v-if="favoriteAdding" class="spinner-border spinner-border-sm"></span>
            <i v-else class="bi bi-star"></i>
            {{ favoriteAdding ? 'Salvando…' : 'Favoritar este contato' }}
          </button>

          <!-- Indicador de já favoritado -->
          <div
            v-else-if="lookupStatus === 'found' && isFavorited(recipient?.id) && !lockedByFavorite"
            class="d-flex align-items-center gap-1 small text-warning mb-2"
          >
            <i class="bi bi-star-fill"></i>
            Este contato já está nos seus favoritos.
          </div>

          <!-- Botão enviar -->
          <button
            type="submit"
            class="btn w-100"
            :class="form.transfer_type === 'pix' ? 'btn-success' : 'btn-primary'"
            :disabled="loading || isSubmitDisabled"
          >
            <span v-if="loading" class="spinner-border spinner-border-sm me-2"></span>
            <i v-else class="bi me-2" :class="form.transfer_type === 'pix' ? 'bi-lightning-charge' : 'bi-send'"></i>
            {{ form.transfer_type === 'pix' ? 'Enviar via PIX' : 'Enviar DOC/TED' }}
          </button>
        </form>
      </div>
    </div>

    <!-- Card de contas favoritadas -->
    <FavoriteAccountsCard
      :favorites="favorites"
      :selected-id="selectedFavorite?.id ?? null"
      :loading="favoritesLoading"
      @select="handleSelect"
      @deselect="handleDeselect"
      @delete="handleDeleteFavorite"
    />
  </div>
</template>

<script setup>
import { reactive, ref, computed, watch, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import walletService from '@/services/walletService'
import { useRecipientLookup } from '@/composables/useRecipientLookup'
import { useFavorites } from '@/composables/useFavorites'
import FavoriteAccountsCard from '@/components/FavoriteAccountsCard.vue'
import { maskDocument, detectType } from '@/utils/documentMask'

// ─── Auth ─────────────────────────────────────────────────────────────────────
const auth = useAuthStore()

// ─── Form state ───────────────────────────────────────────────────────────────
const form = reactive({
  transfer_type:     'doc_ted',
  recipient_account: '',
  recipient_pix_key: '',
  pix_key_type:      '',
  amount:            '',
  description:       '',
})

const loading        = ref(false)
const errors         = reactive({})
const successMessage = ref('')
const errorMessage   = ref('')
const docTedDelay    = ref(10) // segundos — carregado de /api/wallet-config ao montar

/** True quando o destinatário foi preenchido via seleção de favorito (trava os inputs) */
const lockedByFavorite = ref(false)

// ─── Composables ──────────────────────────────────────────────────────────────
const { recipient, lookupStatus, lookup, resetLookup } = useRecipientLookup()

const {
  favorites,
  favoritesLoading,
  favoriteAdding,
  favoriteError,
  selectedFavorite,
  loadFavorites,
  selectFavorite,
  deselectFavorite,
  removeFavorite,
  addFavorite,
  isFavorited,
} = useFavorites()

// ─── Computed ─────────────────────────────────────────────────────────────────

/** Valor atual do campo de destinatário conforme o tipo de transferência */
const recipientIdentifier = computed(() => {
  if (form.transfer_type === 'doc_ted') return form.recipient_account
  // Só aciona a busca quando um tipo de chave PIX foi selecionado.
  return form.pix_key_type ? form.recipient_pix_key : ''
})

// ── PIX key type helpers ──────────────────────────────────────────────────────
const pixKeyInputType = computed(() =>
  ({ email: 'email', phone: 'tel', document: 'text' })[form.pix_key_type] ?? 'text'
)
const pixKeyInputMode = computed(() =>
  ({ email: 'email', phone: 'numeric', document: 'numeric' })[form.pix_key_type] ?? 'text'
)
const pixKeyPlaceholder = computed(() =>
  ({ email: 'exemplo@email.com', phone: '(XX) XXXXX-XXXX', document: '000.000.000-00' })[form.pix_key_type] ?? ''
)
const pixKeyMaxLength = computed(() =>
  ({ email: 254, phone: 15, document: 18 })[form.pix_key_type] ?? 254
)
const pixKeyHint = computed(() =>
  ({
    email:    'Informe o e-mail cadastrado como chave PIX.',
    phone:    'Informe o celular no formato (XX) XXXXX-XXXX.',
    document: 'Informe o CPF ou CNPJ cadastrado como chave PIX.',
  })[form.pix_key_type] ?? ''
)

/** Exibe o botão "Favoritar" quando o destinatário foi encontrado e ainda não está nos favoritos */
const canFavorite = computed(() =>
  !lockedByFavorite.value
  && lookupStatus.value === 'found'
  && recipient.value !== null
  && !isFavorited(recipient.value.id),
)

/** Impede o envio enquanto a busca está em andamento para evitar envio com dado inválido */
const isSubmitDisabled = computed(() =>
  !lockedByFavorite.value
  && lookupStatus.value === 'loading'
  && recipientIdentifier.value.length >= 3,
)

/** Saldo após a transferência, calculado dinamicamente */
const balanceAfterTransfer = computed(() => {
  const balance = parseFloat(auth.user?.balance ?? 0)
  const amount  = parseFloat(form.amount)
  if (!amount || isNaN(amount)) return balance
  return balance - amount
})

// ─── Watchers ─────────────────────────────────────────────────────────────────

/** Dispara o lookup debounced a cada alteração no campo de destinatário */
watch(recipientIdentifier, (q) => {
  if (lockedByFavorite.value) return
  lookup(form.transfer_type, q)
})

// ─── Lifecycle ────────────────────────────────────────────────────────────────
onMounted(async () => {
  loadFavorites()
  try {
    const res = await walletService.getConfig()
    docTedDelay.value = res.data.data?.doc_ted_delay_seconds ?? 10
  } catch (_) { /* keep default */ }
})

// ─── Methods ──────────────────────────────────────────────────────────────────

/** Aplica máscara 000000-0 ao número da conta enquanto o usuário digita */
function onAccountInput(event) {
  const el      = event.target
  const raw     = el.value.replace(/\D/g, '').slice(0, 7) // apenas dígitos, max 7
  const masked  = raw.length > 6 ? `${raw.slice(0, 6)}-${raw.slice(6)}` : raw
  form.recipient_account = masked
  // Mantém o cursor no lugar certo mesmo após a inserção do hífen
  const cursorAt = masked.length
  el.value = masked
  el.setSelectionRange(cursorAt, cursorAt)
}

/**
 * Aplica máscara correta com base no tipo de chave PIX selecionado.
 */
function onPixKeyInput(event) {
  const raw = event.target.value
  let final = raw
  if (form.pix_key_type === 'phone') {
    const d = raw.replace(/\D/g, '').slice(0, 11)
    if (d.length <= 2)      final = d.length ? `(${d}` : ''
    else if (d.length <= 7) final = `(${d.slice(0, 2)}) ${d.slice(2)}`
    else                    final = `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`
  } else if (form.pix_key_type === 'document') {
    final = maskDocument(raw)
  }
  form.recipient_pix_key = final
  event.target.value     = final
}

/** Limpa a chave PIX quando o tipo muda */
function onPixKeyTypeChange() {
  form.recipient_pix_key = ''
  resetLookup()
  Object.keys(errors).forEach((k) => delete errors[k])
}

function setType(type) {
  if (form.transfer_type === type) return
  form.transfer_type     = type
  form.recipient_account = ''
  form.recipient_pix_key = ''
  form.pix_key_type      = ''
  lockedByFavorite.value = false
  deselectFavorite()
  resetLookup()
  clearMessages()
}

function clearMessages() {
  successMessage.value = ''
  errorMessage.value   = ''
  Object.keys(errors).forEach((k) => delete errors[k])
}

/** Preenche o formulário com os dados do favorito e trava os inputs de destinatário */
function handleSelect(fav) {
  selectFavorite(fav)
  lockedByFavorite.value = true
  resetLookup()
  clearMessages()

  if (form.transfer_type === 'doc_ted') {
    form.recipient_account = fav.account?.account_number ?? ''
  } else {
    // Prioridade de chave PIX: celular > documento > e-mail.
    const pixKeys  = fav.account?.pix_keys ?? []
    const phoneKey = pixKeys.find(k => k.type === 'phone')
    const docKey   = pixKeys.find(k => k.type === 'document')
    const emailKey = pixKeys.find(k => k.type === 'email')
    const chosen   = phoneKey ?? docKey ?? emailKey
    form.pix_key_type      = chosen?.type ?? 'email'
    form.recipient_pix_key = chosen?.key  ?? fav.account?.email ?? ''
  }
}

/** Desfaz a seleção de favorito e limpa o campo de destinatário */
function handleDeselect() {
  deselectFavorite()
  lockedByFavorite.value = false
  form.recipient_account = ''
  form.recipient_pix_key = ''
  form.pix_key_type      = ''
  resetLookup()
}

/** Remove um favorito; deseleciona primeiro se estiver selecionado */
async function handleDeleteFavorite(fav) {
  if (selectedFavorite.value?.id === fav.id) {
    handleDeselect()
  }
  await removeFavorite(fav.id)
}

/** Salva o destinatário encontrado na lista de favoritos */
async function handleAddFavorite() {
  if (!recipient.value?.id) return
  await addFavorite(recipient.value.id)
}

function recipientInputClass(field) {
  const hasError = !!errors[field]
  return {
    'is-invalid':       hasError,
    'is-valid':         !hasError && lookupStatus.value === 'found' && !lockedByFavorite.value,
    'border-primary':   lockedByFavorite.value,
    'bg-primary-subtle': lockedByFavorite.value,
  }
}

async function handleTransfer() {
  clearMessages()
  loading.value = true

  const payload = {
    transfer_type: form.transfer_type,
    amount:        form.amount,
    description:   form.description || undefined,
  }

  if (form.transfer_type === 'doc_ted') {
    payload.recipient_account = form.recipient_account
  } else {
    payload.recipient_pix_key = form.recipient_pix_key
  }

  try {
    const res = await walletService.transfer(payload)
    await auth.fetchProfile()

    const amount = formatCurrency(res.data.data?.amount ?? form.amount)
    const isDocTed = form.transfer_type === 'doc_ted'
    successMessage.value = isDocTed
      ? `DOC/TED de ${amount} agendada! Será processada em ${docTedDelay.value} segundo${docTedDelay.value === 1 ? '' : 's'}.`
      : `PIX de ${amount} enviado com sucesso!`

    form.recipient_account = ''
    form.recipient_pix_key = ''
    form.pix_key_type      = ''
    form.amount            = ''
    form.description       = ''
    lockedByFavorite.value = false
    deselectFavorite()
    resetLookup()
  } catch (e) {
    if (e.response?.status === 422) {
      const errs = e.response.data.errors ?? {}
      Object.assign(errors, errs)
      errorMessage.value = e.response.data.message ?? 'Dados inválidos.'
    } else {
      errorMessage.value = e.response?.data?.message ?? 'Erro ao realizar transferência.'
    }
  } finally {
    loading.value = false
  }
}

function formatCurrency(value) {
  return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value)
}
</script>
