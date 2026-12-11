import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import resources from '../api/resources'

function DashboardPage() {
  const [counts, setCounts] = useState({})
  const [errorMessage, setErrorMessage] = useState('')
  const [isLoading, setIsLoading] = useState(true)

  useEffect(() => {
    let isActive = true
    const entries = Object.entries(resources)

    Promise.all(entries.map(([, { service }]) => service.list()))
      .then((results) => {
        if (!isActive) return
        setCounts(Object.fromEntries(entries.map(([name], i) => [name, results[i].length])))
      })
      .catch(() => {
        if (isActive) setErrorMessage('No fue posible consultar la API. Verifica que el backend esté en línea.')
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
          <h1>Resumen del sistema</h1>
          <p className="muted">Registros disponibles en cada recurso de la API.</p>
        </div>
      </div>

      {isLoading && <div className="state-card">Consultando la API…</div>}
      {errorMessage && <div className="alert alert-error">{errorMessage}</div>}

      {!isLoading && !errorMessage && (
        <div className="summary-grid">
          {Object.entries(resources).map(([name, { title }]) => (
            <Link className="info-card summary-card" key={name} to={`/${name}`}>
              <p className="eyebrow">{title}</p>
              <h2>{counts[name] ?? 0}</h2>
            </Link>
          ))}
        </div>
      )}
    </section>
  )
}

export default DashboardPage
