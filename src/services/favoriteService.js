import http from './http'

export const favoriteService = {
  /** GET /api/favorites — lista favoritos do usuário autenticado */
  getFavorites: () =>
    http.get('/favorites'),

  /** POST /api/favorites — adiciona favorito */
  addFavorite: (favoriteUserId) =>
    http.post('/favorites', { favorite_user_id: favoriteUserId }),

  /** DELETE /api/favorites/{id} — remove favorito pelo id do registro */
  removeFavorite: (id) =>
    http.delete(`/favorites/${id}`),

  /**
   * GET /api/user/lookup — busca assíncrona de destinatário
   * @param {'doc_ted'|'pix'} type
   * @param {string} q — número de conta ou chave PIX
   */
  lookupUser: (type, q) =>
    http.get('/user/lookup', { params: { type, q } }),
}

export default favoriteService
