import { ref, computed } from 'vue'
import favoriteService from '@/services/favoriteService'

/**
 * Composable para gerenciar a lista de contas favoritas.
 *
 * Uso:
 *   const {
 *     favorites, favoritesLoading, selectedFavorite,
 *     loadFavorites, selectFavorite, deselectFavorite,
 *     addFavorite, removeFavorite, isFavorited,
 *   } = useFavorites()
 */
export function useFavorites() {
  /** @type {import('vue').Ref<Array>} Lista de favoritos carregada da API */
  const favorites        = ref([])
  const favoritesLoading = ref(false)
  const favoriteAdding   = ref(false)
  const favoriteError    = ref('')

  /** Favorito atualmente selecionado para preencher o formulário */
  const selectedFavorite = ref(null)

  // ─── Load ──────────────────────────────────────────────────────────────────

  async function loadFavorites() {
    favoritesLoading.value = true
    try {
      const res       = await favoriteService.getFavorites()
      favorites.value = res.data?.data ?? []
    } finally {
      favoritesLoading.value = false
    }
  }

  // ─── Selection ─────────────────────────────────────────────────────────────

  function selectFavorite(fav) {
    selectedFavorite.value = fav
  }

  function deselectFavorite() {
    selectedFavorite.value = null
  }

  // ─── Add / Remove ─────────────────────────────────────────────────────────

  async function addFavorite(userId) {
    favoriteAdding.value = true
    favoriteError.value  = ''
    try {
      await favoriteService.addFavorite(userId)
      await loadFavorites()
    } catch (err) {
      favoriteError.value = err.response?.data?.message ?? 'Erro ao favoritar contato.'
    } finally {
      favoriteAdding.value = false
    }
  }

  async function removeFavorite(favId) {
    await favoriteService.removeFavorite(favId)
    if (selectedFavorite.value?.id === favId) {
      selectedFavorite.value = null
    }
    await loadFavorites()
  }

  // ─── Helpers ───────────────────────────────────────────────────────────────

  /** Verifica se um userId já está na lista de favoritos */
  const isFavorited = (userId) =>
    favorites.value.some((f) => f.account?.id === userId)

  /** Encontra a entrada de favorito pelo userId (para obter o favId) */
  const findFavoriteByUserId = (userId) =>
    favorites.value.find((f) => f.account?.id === userId) ?? null

  return {
    favorites,
    favoritesLoading,
    favoriteAdding,
    favoriteError,
    selectedFavorite,
    loadFavorites,
    selectFavorite,
    deselectFavorite,
    addFavorite,
    removeFavorite,
    isFavorited,
    findFavoriteByUserId,
  }
}
