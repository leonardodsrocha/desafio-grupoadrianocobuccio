import { ref } from 'vue'
import favoriteService from '@/services/favoriteService'

/**
 * Composable para busca assíncrona e debounced de destinatário.
 * Uso:
 *   const { recipient, lookupStatus, lookup, resetLookup } = useRecipientLookup()
 *   lookup('pix', 'user@email.com')
 */
export function useRecipientLookup() {
  /** @type {import('vue').Ref<object|null>} Dados do destinatário encontrado */
  const recipient    = ref(null)

  /**
   * Status do lookup:
   *  'idle'      → nenhuma busca iniciada / campo vazio
   *  'loading'   → aguardando debounce ou resposta
   *  'found'     → destinatário encontrado
   *  'not_found' → nenhum usuário encontrado com esse dado
   */
  const lookupStatus = ref('idle')

  let debounceTimer  = null
  let requestCounter = 0 // controle de requisições concorrentes

  function resetLookup() {
    if (debounceTimer) clearTimeout(debounceTimer)
    debounceTimer      = null
    recipient.value    = null
    lookupStatus.value = 'idle'
  }

  /**
   * Dispara a busca com debounce de 600 ms.
   * @param {'doc_ted'|'pix'} type
   * @param {string} q
   */
  function lookup(type, q) {
    if (debounceTimer) clearTimeout(debounceTimer)

    const trimmed = (q ?? '').trim()

    // Não buscar com menos de 3 caracteres
    if (trimmed.length < 3) {
      resetLookup()
      return
    }

    lookupStatus.value = 'loading'

    const thisCycle = ++requestCounter

    debounceTimer = setTimeout(async () => {
      try {
        const res = await favoriteService.lookupUser(type, trimmed)

        // Descartar se uma busca mais nova foi iniciada
        if (thisCycle !== requestCounter) return

        if (res.data?.data) {
          recipient.value    = res.data.data
          lookupStatus.value = 'found'
        } else {
          recipient.value    = null
          lookupStatus.value = 'not_found'
        }
      } catch {
        if (thisCycle !== requestCounter) return
        recipient.value    = null
        lookupStatus.value = 'not_found'
      }
    }, 600)
  }

  return { recipient, lookupStatus, lookup, resetLookup }
}
