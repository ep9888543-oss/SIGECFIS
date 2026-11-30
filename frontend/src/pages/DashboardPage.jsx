import { useEffect, useState } from 'react'
import pruebaService from '../api/pruebaService'

function DashboardPage() {
  const [status, setStatus] = useState(null)
  const [errorMessage, setErrorMessage] = useState('')
  const [isLoading, setIsLoading] = useState(true)

  useEffect(() => {
    let isActive = true

    pruebaService
      .getStatus()
      .then((data) => {
        if (isActive) setStatus(data)
      })
      .catch(() => {
        if (isActive) setErrorMessage('No fue posible consultar el estado de la API.')
      })
      .finally(() => {
        if (isActive) setIsLoading(false)
      })

    return () => {
      isActive = false
    }
  }, [])

  return (
    <section>
      <div className="page-heading">
        <div>
          <p className="eyebrow">Panel principal</p>
          <h1>Estado de la API</h1>
          <p className="muted">Consulta la respuesta del endpoint público disponible.</p>
        </div>
      </div>

      {isLoading && <div className="state-card">Consultando la API…</div>}
      {errorMessage && <div className="alert alert-error">{errorMessage}</div>}
      {status && (
        <div className="status-card">
          <div className="status-indicator" aria-hidden="true">
            <span />
          </div>
          <div>
            <p className="eyebrow">GET /api/prueba</p>
            <h2>{status.estado ? 'Conexión establecida' : 'Respuesta recibida'}</h2>
            <p className="muted">{status.mensaje}</p>
          </div>
          <span className={`status-badge ${status.estado ? 'is-online' : ''}`}>
            {status.estado ? 'En línea' : 'Respuesta'}
          </span>
        </div>
      )}

      <div className="info-card">
        <h2>Recursos disponibles</h2>
        <p className="muted">
          El backend solo expone el estado de la API y el perfil autenticado. No hay endpoints CRUD definidos.
        </p>
      </div>
    </section>
  )
}

export default DashboardPage
