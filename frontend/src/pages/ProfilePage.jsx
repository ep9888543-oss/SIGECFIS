import { useEffect, useState } from 'react'
import authService from '../api/authService'
import { useAuth } from '../context/useAuth'

function ProfilePage() {
  const [profile, setProfile] = useState(null)
  const [errorMessage, setErrorMessage] = useState('')
  const [isLoading, setIsLoading] = useState(true)
  const { token } = useAuth()

  useEffect(() => {
    let isActive = true

    authService
      .getCurrentUser()
      .then((data) => {
        if (isActive) setProfile(data)
      })
      .catch(() => {
        if (isActive) setErrorMessage('No fue posible cargar el perfil.')
      })
      .finally(() => {
        if (isActive) setIsLoading(false)
      })

    return () => {
      isActive = false
    }
  }, [token])

  return (
    <section>
      <div className="page-heading">
        <div>
          <p className="eyebrow">Cuenta</p>
          <h1>Mi perfil</h1>
          <p className="muted">Datos devueltos por el endpoint autenticado.</p>
        </div>
      </div>

      {isLoading && <div className="state-card">Cargando perfil…</div>}
      {errorMessage && <div className="alert alert-error">{errorMessage}</div>}
      {profile && (
        <div className="profile-card">
          <div className="avatar" aria-hidden="true">
            {(profile.name || profile.email || 'U').charAt(0).toUpperCase()}
          </div>
          <div className="profile-details">
            <div className="profile-field">
              <span>Nombre</span>
              <strong>{profile.name || '—'}</strong>
            </div>
            <div className="profile-field">
              <span>Correo electrónico</span>
              <strong>{profile.email || '—'}</strong>
            </div>
          </div>
        </div>
      )}
    </section>
  )
}

export default ProfilePage
