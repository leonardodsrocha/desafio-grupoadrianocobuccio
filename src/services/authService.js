import http from './http'

export const authService = {
  register:             (data) => http.post('/auth/register', data),
  login:                (data) => http.post('/auth/login', data),
  logout:               ()     => http.post('/auth/logout'),
  me:                   ()     => http.get('/auth/me'),
  /** Verifica se um CPF/CNPJ já está cadastrado. Retorna { available: bool } */
  checkDocument:        (doc)  => http.get('/auth/check-document', { params: { document: doc } }),
  /** Reenvia o link de ativação para o usuário autenticado. */
  resendVerification:        ()      => http.post('/auth/resend-verification'),
  /** Público: reenvia ativação informando apenas o e-mail. */
  resendVerificationPublic:  (email) => http.post('/auth/resend-verification-public', { email }),
  /** Público: solicita link de redefinição de senha (requer e-mail + documento). */
  forgotPassword:            (data)  => http.post('/auth/forgot-password', data),
  /** Público: consome o token e define a nova senha. */
  resetPassword:             (data)  => http.post('/auth/reset-password', data),
}
