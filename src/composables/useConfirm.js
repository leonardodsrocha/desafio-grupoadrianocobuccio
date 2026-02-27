import { reactive } from 'vue'

const state = reactive({
  visible:  false,
  title:    '',
  message:  '',
  confirmLabel: 'Confirmar',
  confirmClass: 'btn-danger',
  resolve:  null,
})

/**
 * Shows a confirmation modal and returns a Promise<boolean>.
 *
 * Usage:
 *   const ok = await confirm({ message: 'Tem certeza?' })
 *   if (!ok) return
 */
export function useConfirm() {
  function confirm({ title = 'Confirmação', message, confirmLabel = 'Confirmar', confirmClass = 'btn-danger' } = {}) {
    state.title        = title
    state.message      = message
    state.confirmLabel = confirmLabel
    state.confirmClass = confirmClass
    state.visible      = true

    return new Promise((resolve) => {
      state.resolve = resolve
    })
  }

  function _answer(value) {
    state.visible = false
    if (state.resolve) state.resolve(value)
    state.resolve = null
  }

  return { confirm, _state: state, _answer }
}
