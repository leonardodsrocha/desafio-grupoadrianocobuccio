<template>
  <li class="list-group-item py-3">
    <div class="d-flex justify-content-between align-items-start gap-2">
      <!-- Icon + info -->
      <div class="d-flex gap-3 align-items-start">
        <div class="rounded-circle d-flex align-items-center justify-content-center"
          :class="iconBg" style="width:40px;height:40px;flex-shrink:0">
          <i :class="['bi', icon, 'fs-5']"></i>
        </div>
        <div>
          <div class="fw-semibold">{{ typeLabel }}</div>
          <div class="text-muted small">
            <span v-if="counterpartName" class="text-body-secondary fw-medium">{{ counterpartName }}</span>
            <span v-if="counterpartName && transaction.description"> &mdash; </span>
            <span>{{ transaction.description || (counterpartName ? '' : '—') }}</span>
          </div>
          <div class="text-muted small">{{ formattedDate }}</div>
          <!-- Scheduled info for pending DOC/TED -->
          <div v-if="transaction.status === 'pending' && transaction.scheduled_at" class="small text-warning mt-1">
            <i class="bi bi-clock me-1"></i>Processamento em {{ formattedScheduledAt }}
          </div>
        </div>
      </div>

      <!-- Amount + badges -->
      <div class="text-end d-flex flex-column align-items-end gap-1">
        <span :class="['fw-bold', amountColor]">{{ formattedAmount }}</span>
        <span :class="['badge', statusBadge]">{{ statusLabel }}</span>
        <button v-if="transaction.is_reversible" class="btn btn-outline-warning btn-sm py-0"
          :disabled="reversing" @click="reverse">
          <span v-if="reversing" class="spinner-border spinner-border-sm me-1"></span>
          Estornar
        </button>
      </div>
    </div>
  </li>
</template>

<script setup>
import { ref, computed } from 'vue'
import walletService from '@/services/walletService'
import { useAuthStore } from '@/stores/auth'
import { useConfirm } from '@/composables/useConfirm'

const auth = useAuthStore()

const props = defineProps({
  transaction: { type: Object, required: true }
})
const emit = defineEmits(['reversed'])

const { confirm } = useConfirm()
const reversing = ref(false)

const typeMap = {
  deposit:  { label: 'Depósito',      icon: 'bi-plus-circle-fill', iconBg: 'bg-success bg-opacity-10 text-success' },
  transfer: { label: 'Transferência', icon: 'bi-arrow-left-right',  iconBg: 'bg-primary bg-opacity-10 text-primary' },
  reversal: { label: 'Estorno',       icon: 'bi-arrow-counterclockwise', iconBg: 'bg-warning bg-opacity-10 text-warning' },
}

const statusBadgeMap = {
  completed: 'bg-success-subtle text-success',
  pending:   'bg-warning-subtle text-warning',
  reversed:  'bg-secondary-subtle text-secondary',
  failed:    'bg-danger-subtle text-danger',
}

const typeLabel  = computed(() => typeMap[props.transaction.type]?.label || props.transaction.type)
const icon       = computed(() => typeMap[props.transaction.type]?.icon || 'bi-circle')
const iconBg     = computed(() => typeMap[props.transaction.type]?.iconBg || '')
const statusLabelMap = {
  completed: 'Concluído',
  pending:   'Pendente',
  reversed:  'Estornado',
  failed:    'Cancelado',
}
const statusLabel = computed(() => statusLabelMap[props.transaction.status] || props.transaction.status)
const statusBadge = computed(() => statusBadgeMap[props.transaction.status] || 'bg-secondary-subtle text-secondary')

const counterpartName = computed(() => {
  const { type, sender, recipient } = props.transaction
  const myId = Number(auth.user?.id)
  if (type === 'transfer' || type === 'reversal') {
    // Exibe o nome do destinatário quando sou o remetente, e vice-versa.
    return Number(sender?.id) === myId
      ? (recipient?.name ?? null)
      : (sender?.name ?? null)
  }
  return null
})

const amountColor = computed(() => {
  const { type, status } = props.transaction
  if (status === 'reversed' || status === 'failed') return 'text-muted text-decoration-line-through'
  if (type === 'reversal' || type === 'transfer') {
    // Destinatários veem verde/+; remetentes veem vermelho/-.
    return Number(props.transaction.recipient?.id) === Number(auth.user?.id) ? 'text-success' : 'text-danger'
  }
  return type === 'deposit' ? 'text-success' : 'text-danger'
})

const formattedAmount = computed(() => {
  let sign = '+ '
  if (props.transaction.type === 'reversal' || props.transaction.type === 'transfer') {
    sign = Number(props.transaction.recipient?.id) === Number(auth.user?.id) ? '+ ' : '- '
  }
  return sign + new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(props.transaction.amount)
})

const formattedDate = computed(() => {
  return new Date(props.transaction.created_at).toLocaleString('pt-BR', {
    day: '2-digit', month: '2-digit', year: 'numeric',
    hour: '2-digit', minute: '2-digit'
  })
})

const formattedScheduledAt = computed(() => {
  if (!props.transaction.scheduled_at) return ''
  return new Date(props.transaction.scheduled_at).toLocaleTimeString('pt-BR', {
    hour: '2-digit', minute: '2-digit', second: '2-digit'
  })
})

async function reverse() {
  const ok = await confirm({
    title: 'Estornar transação',
    message: 'Deseja realmente estornar esta transação? O valor será devolvido ao remetente.',
    confirmLabel: 'Estornar',
    confirmClass: 'btn-warning',
  })
  if (!ok) return
  reversing.value = true
  try {
    await walletService.reverse(props.transaction.ulid)
    emit('reversed')
  } catch (e) {
    await confirm({
      title: 'Erro ao estornar',
      message: e.response?.data?.message || 'Erro ao estornar transação.',
      confirmLabel: 'OK',
      confirmClass: 'btn-secondary',
    })
  } finally {
    reversing.value = false
  }
}
</script>
