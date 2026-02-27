import http from './http'

export const walletService = {
  getTransactions: (page = 1, perPage = 10) =>
    http.get('/transactions', { params: { page, per_page: perPage } }),

  getTransaction: (ulid) =>
    http.get(`/transactions/${ulid}`),

  deposit: (data) =>
    http.post('/transactions/deposit', data),

  transfer: (data) =>
    http.post('/transactions/transfer', data),

  reverse: (ulid) =>
    http.post(`/transactions/${ulid}/reverse`),

  getAccount: () =>
    http.get('/user/account'),

  /** Returns wallet configuration such as doc_ted_delay_seconds. */
  getConfig: () =>
    http.get('/wallet-config'),
}

export default walletService
