import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { useAuth } from '../auth'
import resources from '../api/resources'

const dashboards = {
  admin: {
    label: 'Administración',
    title: 'Control del sistema',
    description: 'Resumen general de usuarios, clientes y operación financiera.',
    resources: ['usuarios', 'proyectos', 'clientes', 'costos', 'anticipos', 'facturas', 'auditorias'],
  },
  gestor: {
    label: 'Gestión',
    title: 'Operación de proyectos',
    description: 'Seguimiento de proyectos, gastos, anticipos y facturación.',
    resources: ['proyectos', 'costos', 'anticipos', 'facturas'],
  },
  cliente: {
    label: 'Cliente',
    title: 'Seguimiento de tus servicios',
    description: 'Consulta proyectos, facturas y reportes de auditoría.',
    resources: ['proyectos', 'facturas', 'auditorias'],
  },
}

function DashboardPage() {
  const { user } = useAuth()
  const dashboard = dashboards[user?.rol] ?? dashboards.cliente
  const [counts, setCounts] = useState({})
  const [errorMessage, setErrorMessage] = useState('')
  const [isLoading, setIsLoading] = useState(true)

  useEffect(() => {
    let isActive = true
    const entries = dashboard.resources.map((name) => [name, resources[name]])

    Promise.all(entries.map(([, { service }]) => service.list()))
      .then((results) => {
        if (!isActive) return
        setCounts(Object.fromEntries(entries.map(([name], index) => [name, results[index].length])))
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
  }, [dashboard])

  return (
    <section>
      <div className="page-heading">
        <div>
          <p className="eyebrow">{dashboard.label}</p>
          <h1>{dashboard.title}</h1>
          <p className="muted">{dashboard.description}</p>
        </div>
      </div>

      {isLoading && <div className="state-card">Consultando la API…</div>}
      {errorMessage && <div className="alert alert-error">{errorMessage}</div>}

      {!isLoading && !errorMessage && (
        <div className="summary-grid">
          {dashboard.resources.map((name) => (
            <Link className="info-card summary-card" key={name} to={`/${name}`}>
              <p className="eyebrow">{resources[name].title}</p>
              <h2>{counts[name] ?? 0}</h2>
              <span className="summary-link">Abrir sección</span>
            </Link>
          ))}
        </div>
      )}
    </section>
  )
}

export default DashboardPage
