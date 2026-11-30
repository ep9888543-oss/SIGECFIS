import { useState } from 'react'
import { Navigate, useLocation, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/useAuth'

function LoginPage() {
  const [accessToken, setAccessToken] = useState('')
  const [errorMessage, setErrorMessage] = useState('')
  const [isSubmitting, setIsSubmitting] = useState(false)
  const { login, token } = useAuth()
  const location = useLocation()
  const navigate = useNavigate()

  if (token) {
    return <Navigate to="/" replace />
  }

  const handleSubmit = async (event) => {
    event.preventDefault()
    setIsSubmitting(true)
    setErrorMessage('')

    try {
      await login(accessToken)
      navigate(location.state?.from?.pathname || '/', { replace: true })
    } catch {
      setErrorMessage('No se pudo validar el token. Revisa el token y que la API esté disponible.')
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <main className="login-page">
      <section className="login-card">
        <div className="brand brand-login">
          <span className="brand-mark">S</span>
          <span>SIGECFIS</span>
        </div>
        <p className="eyebrow">Acceso a la plataforma</p>
        <h1>Iniciar sesión</h1>
        <p className="muted">
          Introduce un token Bearer de Sanctum existente para validar tu acceso.
        </p>
        <form className="form-stack" onSubmit={handleSubmit}>
          <label htmlFor="access-token">Token de acceso</label>
          <input
            autoComplete="off"
            id="access-token"
            onChange={(event) => setAccessToken(event.target.value)}
            placeholder="Pega aquí tu token"
            required
            type="password"
            value={accessToken}
          />
          {errorMessage && <p className="alert alert-error">{errorMessage}</p>}
          <button className="button button-primary button-full" disabled={isSubmitting} type="submit">
            {isSubmitting ? 'Validando…' : 'Validar token'}
          </button>
        </form>
        <p className="login-note">
          La API actual no incluye un endpoint para emitir tokens. Solicita uno a quien administre el backend.
        </p>
      </section>
    </main>
  )
}

export default LoginPage
