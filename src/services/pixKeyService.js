import http from './http'

export const pixKeyService = {
  /** GET /api/pix-keys — list all pix keys for the authenticated user */
  getPixKeys: () =>
    http.get('/pix-keys'),

  /** POST /api/pix-keys — add a new pix key (type: 'phone' | 'document') */
  addPixKey: (data) =>
    http.post('/pix-keys', data),

  /** PATCH /api/pix-keys/:id/toggle — toggle active/inactive */
  togglePixKey: (id) =>
    http.patch(`/pix-keys/${id}/toggle`),

  /** DELETE /api/pix-keys/:id — remove a pix key (not allowed for email) */
  deletePixKey: (id) =>
    http.delete(`/pix-keys/${id}`),
}

export default pixKeyService
