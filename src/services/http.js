import axios from 'axios'

const http = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || '/api',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

// Anexa o Bearer token em todas as requisições e guarda uma cópia para detectar 401s obsoletos.
http.interceptors.request.use((config) => {
  const token = localStorage.getItem('token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
    config._sentToken = token   // token usado nesta requisição
  }
  return config
})

// Tratamento global de erros HTTP
http.interceptors.response.use(
  (res) => res,
  (error) => {
    if (error.response?.status === 401) {
      const sentToken    = error.config?._sentToken ?? null
      const currentToken = localStorage.getItem('token')

      // Ignora 401s obsoletos (sessão anterior ainda em trânsito) para não
      // invalidar um token recém-criado por um novo login concorrente.
      if (!sentToken || sentToken !== currentToken) {
        return Promise.reject(error)
      }

      window.dispatchEvent(new CustomEvent('wallet:unauthorized'))
    }
    return Promise.reject(error)
  }
)

export default http
