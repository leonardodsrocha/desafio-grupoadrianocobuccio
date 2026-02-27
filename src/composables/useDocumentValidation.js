import { ref } from 'vue'
import { authService } from '@/services/authService'
import { validateDocument, detectType } from '@/utils/documentMask'

/**
 * Composable for async CPF/CNPJ uniqueness validation during registration.
 *
 * Usage:
 *   const { documentStatus, documentHint, checkDocumentAvailability, resetDocumentCheck } = useDocumentValidation()
 *
 * documentStatus values:
 *   'idle'      — not yet checked
 *   'checking'  — debounced request in flight
 *   'available' — valid document, not yet registered
 *   'taken'     — already registered
 *   'invalid'   — fails CPF/CNPJ digit check
 */
export function useDocumentValidation() {
  const documentStatus = ref('idle')

  let debounceTimer  = null
  let currentReqId   = 0

  /**
   * Trigger async availability check for the given CPF/CNPJ value.
   * Debounced at 600 ms; ignores stale responses.
   */
  function checkDocumentAvailability(rawValue) {
    clearTimeout(debounceTimer)
    documentStatus.value = 'idle'

    const digits = rawValue.replace(/\D/g, '')

    // Exige no mínimo um CPF completo (11 dígitos) ou CNPJ (14) para validar.
    if (digits.length < 11) return

    if (!validateDocument(rawValue)) {
      documentStatus.value = 'invalid'
      return
    }

    documentStatus.value = 'checking'
    const reqId = ++currentReqId

    debounceTimer = setTimeout(async () => {
      try {
        const res = await authService.checkDocument(rawValue)
        if (reqId !== currentReqId) return
        documentStatus.value = res.data.available ? 'available' : 'taken'
      } catch {
        if (reqId !== currentReqId) return
        documentStatus.value = 'idle'
      }
    }, 600)
  }

  function resetDocumentCheck() {
    clearTimeout(debounceTimer)
    documentStatus.value = 'idle'
    currentReqId++
  }

  return { documentStatus, checkDocumentAvailability, resetDocumentCheck }
}
