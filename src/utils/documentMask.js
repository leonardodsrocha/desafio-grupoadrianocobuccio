/**
 * Utilitários para manipulação de CPF e CNPJ brasileiros.
 * - maskDocument: aplica máscara dinâmica durante a digitação (detecta CPF vs CNPJ automaticamente)
 * - validateDocument: valida os dígitos verificadores
 * - formatDocument: formata uma string de dígitos puros no formato canônico
 * - detectType: retorna 'cpf' | 'cnpj' | 'unknown'
 */

/**
 * Aplica a máscara de CPF (000.000.000-00) ou CNPJ (00.000.000/0000-00) dinamicamente.
 * Detecta o tipo pelo número de dígitos: até 11 → CPF, 12-14 → CNPJ.
 */
export function maskDocument(value) {
  const d = String(value).replace(/\D/g, '').slice(0, 14)

  if (d.length <= 11) {
    if (d.length <= 3) return d
    if (d.length <= 6) return `${d.slice(0, 3)}.${d.slice(3)}`
    if (d.length <= 9) return `${d.slice(0, 3)}.${d.slice(3, 6)}.${d.slice(6)}`
    return `${d.slice(0, 3)}.${d.slice(3, 6)}.${d.slice(6, 9)}-${d.slice(9)}`
  }

  if (d.length <= 2)  return d
  if (d.length <= 5)  return `${d.slice(0, 2)}.${d.slice(2)}`
  if (d.length <= 8)  return `${d.slice(0, 2)}.${d.slice(2, 5)}.${d.slice(5)}`
  if (d.length <= 12) return `${d.slice(0, 2)}.${d.slice(2, 5)}.${d.slice(5, 8)}/${d.slice(8)}`
  return `${d.slice(0, 2)}.${d.slice(2, 5)}.${d.slice(5, 8)}/${d.slice(8, 12)}-${d.slice(12)}`
}

/**
 * Retorna 'cpf', 'cnpj' ou 'unknown' de acordo com a quantidade de dígitos.
 */
export function detectType(value) {
  const len = String(value).replace(/\D/g, '').length
  if (len === 11) return 'cpf'
  if (len === 14) return 'cnpj'
  return 'unknown'
}

/**
 * Retorna true se o valor for um CPF ou CNPJ válido.
 */
export function validateDocument(value) {
  const d = String(value).replace(/\D/g, '')
  if (d.length === 11) return _validateCpf(d)
  if (d.length === 14) return _validateCnpj(d)
  return false
}

/**
 * Formata dígitos puros no formato canônico 000.000.000-00 ou 00.000.000/0000-00.
 */
export function formatDocument(value) {
  const d = String(value).replace(/\D/g, '')
  if (d.length === 11) {
    return `${d.slice(0,3)}.${d.slice(3,6)}.${d.slice(6,9)}-${d.slice(9)}`
  }
  if (d.length === 14) {
    return `${d.slice(0,2)}.${d.slice(2,5)}.${d.slice(5,8)}/${d.slice(8,12)}-${d.slice(12)}`
  }
  return value
}

// ─── Internal validators ──────────────────────────────────────────────────────

function _validateCpf(d) {
  if (/^(\d)\1{10}$/.test(d)) return false

  let sum = 0
  for (let i = 0; i < 9; i++) sum += parseInt(d[i]) * (10 - i)
  let rem = sum % 11
  if (parseInt(d[9]) !== (rem < 2 ? 0 : 11 - rem)) return false

  sum = 0
  for (let i = 0; i < 10; i++) sum += parseInt(d[i]) * (11 - i)
  rem = sum % 11
  return parseInt(d[10]) === (rem < 2 ? 0 : 11 - rem)
}

function _validateCnpj(d) {
  if (/^(\d)\1{13}$/.test(d)) return false

  const w1 = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]
  let sum  = 0
  for (let i = 0; i < 12; i++) sum += parseInt(d[i]) * w1[i]
  let rem = sum % 11
  if (parseInt(d[12]) !== (rem < 2 ? 0 : 11 - rem)) return false

  const w2 = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]
  sum = 0
  for (let i = 0; i < 13; i++) sum += parseInt(d[i]) * w2[i]
  rem = sum % 11
  return parseInt(d[13]) === (rem < 2 ? 0 : 11 - rem)
}
