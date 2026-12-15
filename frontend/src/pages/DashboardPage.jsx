import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { useAuth } from '../auth'
import resources from '../api/resources'
import client from '../api/client'
import { alertError } from '../utils/alerts'

const dashboards = {
  admin: {
    label: 'Administración',
    title: 'Control del sistema',
    description: 'Resumen general de usuarios, clientes y operación financiera.',
    resources: ['usuarios', 'proyectos', 'cotizaciones', 'clientes', 'costos', 'anticipos', 'facturas', 'auditorias', 'movimientos-proyecto'],
  },
  gestor: {
    label: 'Gestión',
    title: 'Operación de proyectos',
    description: 'Seguimiento de proyectos, gastos, anticipos y facturación.',
    resources: ['proyectos', 'cotizaciones', 'costos', 'anticipos', 'facturas', 'movimientos-proyecto'],
  },
  cliente: {
    label: 'Cliente',
    title: 'Seguimiento de tus servicios',
    description: 'Consulta proyectos, facturas y reportes de auditoría.',
    resources: ['proyectos', 'facturas', 'auditorias'],
  },
}

const estadoLabels = {
  propuesta: 'Propuesta',
  rechazada: 'Rechazada',
  aprobado: 'Aprobado',
  en_ejecucion: 'En ejecución',
  finalizado: 'Finalizado',
}

const agingLabels = {
  al_corriente: 'Al corriente',
  '1_30': '1–30 días',
  '31_60': '31–60 días',
  mas_60: 'Más de 60 días',
}

const shortName = (name) => name.replace(/^\[Demo\]\s*/, '')

function DashboardPage() {
  const { user } = useAuth()
  const dashboard = dashboards[user?.rol] ?? dashboards.cliente
  const [counts, setCounts] = useState({})
  const [summary, setSummary] = useState(null)
  const [isLoading, setIsLoading] = useState(true)
  const [error, setError] = useState('')
  const money = (value) => Number(value || 0).toLocaleString('es-MX', { style: 'currency', currency: 'MXN' })
  const projectCount = summary?.proyectos.length ?? 0
  const agingMax = Math.max(...Object.values(summary?.antiguedad_cxc ?? {}).map((item) => item.monto), 1)

  const downloadReport = async () => {
    try {
      const response = await client.get('/dashboard/reporte-pdf', { responseType: 'blob' })
      const url = URL.createObjectURL(response.data)
      const link = document.createElement('a')
      link.href = url
      link.download = 'reporte-ejecutivo-sigecfis.pdf'
      document.body.appendChild(link)
      link.click()
      link.remove()
      window.setTimeout(() => URL.revokeObjectURL(url), 1000)
    } catch {
      await alertError('No se pudo descargar', 'No fue posible generar el reporte ejecutivo.')
    }
  }

  useEffect(() => {
    let isActive = true
    const entries = dashboard.resources.map((name) => [name, resources[name]])

    Promise.all([
      client.get('/dashboard/resumen'),
      ...entries.map(([, { service }]) => service.list()),
    ])
      .then(([summaryResponse, ...results]) => {
        if (!isActive) return
        setSummary(summaryResponse.data.datos)
        setCounts(Object.fromEntries(entries.map(([name], index) => [name, results[index].length])))
      })
      .catch(() => {
        if (isActive) {
          setError('No fue posible consultar los indicadores del sistema.')
          const message = 'No fue posible consultar la API. Verifica que el backend esté en línea.'
          alertError('Error de conexión', message)
        }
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
        {summary && (
          <button className="button button-primary" onClick={downloadReport} type="button">
            Descargar reporte ejecutivo
          </button>
        )}
      </div>

      {isLoading && <div className="state-card">Consultando la API…</div>}
      {!isLoading && (
        <>
          {error && <div className="state-card state-error">{error}</div>}
          {summary && (
            <>
              <div className="kpi-grid">
                <div className="kpi-card"><p>Presupuesto</p><strong>{money(summary.total_presupuestado)}</strong></div>
                <div className="kpi-card"><p>Facturado</p><strong>{money(summary.total_facturado)}</strong></div>
                <div className="kpi-card"><p>Cobrado</p><strong>{money(summary.total_cobrado)}</strong></div>
                <div className="kpi-card"><p>Anticipos</p><strong>{money(summary.total_anticipos)}</strong></div>
                <div className="kpi-card kpi-warning"><p>Saldo pendiente</p><strong>{money(summary.saldo_pendiente)}</strong></div>
                <div className="kpi-card"><p>Costos totales</p><strong>{money(summary.costos_totales)}</strong></div>
                <div className={`kpi-card ${summary.margen_real < 0 ? 'kpi-negative' : ''}`}><p>Margen real</p><strong>{money(summary.margen_real)}</strong><small>Facturado − costos</small></div>
              </div>
              <p className="formula-note">Saldo pendiente = presupuesto − anticipos − cobrado. Se usa el mayor entre presupuesto y facturado, según la regla financiera del sistema.</p>

              <div className="dashboard-charts">
                <section className="chart-card">
                  <h2>Presupuesto vs costos</h2>
                  <div className="bar-chart">
                    {summary.proyectos.map((proyecto) => {
                      const max = Math.max(proyecto.presupuesto, proyecto.costos, 1)
                      const exceeded = proyecto.costos > proyecto.presupuesto
                      return (
                        <div className="bar-row" key={proyecto.id}>
                          <span className="bar-label" title={proyecto.nombre}>{shortName(proyecto.nombre)}</span>
                          <div className="bar-track" title={`${shortName(proyecto.nombre)} · Presupuesto ${money(proyecto.presupuesto)} · Costos ${money(proyecto.costos)}`}>
                            <i className="bar-budget" style={{ width: `${(proyecto.presupuesto / max) * 100}%` }} />
                            <i className={`bar-cost ${exceeded ? 'bar-over' : ''}`} style={{ width: `${(proyecto.costos / max) * 100}%` }} />
                          </div>
                          <span className={`bar-value ${exceeded ? 'text-negative' : ''}`}>{money(proyecto.costos)}</span>
                        </div>
                      )
                    })}
                  </div>
                  <p className="chart-legend"><span className="legend-budget">Presupuesto</span><span className="legend-cost">Costos</span></p>
                </section>

                <section className="chart-card">
                  <h2>Facturado vs cobrado</h2>
                  <div className="bar-chart">
                    {summary.proyectos.map((proyecto) => {
                      const max = Math.max(proyecto.facturado, proyecto.cobrado, 1)
                      return (
                        <div className="bar-row" key={proyecto.id}>
                          <span className="bar-label" title={proyecto.nombre}>{shortName(proyecto.nombre)}</span>
                          <div className="bar-track" title={`${shortName(proyecto.nombre)} · Facturado ${money(proyecto.facturado)} · Cobrado ${money(proyecto.cobrado)}`}>
                            <i className="bar-billed" style={{ width: `${(proyecto.facturado / max) * 100}%` }} />
                            <i className="bar-collected" style={{ width: `${(proyecto.cobrado / max) * 100}%` }} />
                          </div>
                          <span className="bar-value">{money(proyecto.cobrado)}</span>
                        </div>
                      )
                    })}
                  </div>
                  <p className="chart-legend"><span className="legend-billed">Facturado</span><span className="legend-collected">Cobrado</span></p>
                </section>
              </div>

              <div className="dashboard-grid">
                <section className="chart-card">
                  <div className="section-heading"><h2>Margen cotizado vs real</h2><span>{projectCount} proyectos</span></div>
                  <div className="table-wrap compact-table">
                    <table className="data-table">
                      <thead><tr><th>Proyecto</th><th>Cotizado</th><th>Real</th></tr></thead>
                      <tbody>
                        {summary.margenes_por_proyecto.map((margen) => (
                          <tr key={margen.proyecto_id}>
                            <td title={margen.nombre}>{shortName(margen.nombre)}</td>
                            <td>{Number(margen.margen_cotizado).toFixed(1)}%</td>
                            <td className={margen.margen_real < 0 ? 'text-negative' : ''}>{money(margen.margen_real)}</td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                </section>

                <section className="chart-card">
                  <div className="section-heading"><h2>Proyectos por estado</h2><span>{projectCount} total</span></div>
                  <div className="status-summary">
                    {Object.entries(summary.proyectos_por_estado).map(([estado, cantidad]) => (
                      <div key={estado}><span>{estadoLabels[estado] ?? estado}</span><strong>{cantidad}</strong></div>
                    ))}
                  </div>
                </section>
              </div>

              <section className="risk-panel">
                <div className="section-heading"><h2>Proyectos en riesgo</h2><span>{summary.proyectos_en_riesgo.length} proyectos</span></div>
                {summary.proyectos_en_riesgo.length === 0 && <p className="muted">No existen alertas activas.</p>}
                {summary.proyectos_en_riesgo.map((riesgo) => (
                  <Link className="risk-item" to={`/proyectos?proyecto=${riesgo.proyecto_id}`} key={riesgo.proyecto_id}>
                    <span className={`risk-gravity ${riesgo.gravedad}`}>{riesgo.gravedad}</span>
                    <div>
                      <strong>{shortName(riesgo.nombre)}</strong>
                      <div className="risk-alert-tags">
                        {riesgo.alertas.map((alerta) => <span key={alerta.tipo}>{alerta.tipo.replaceAll('_', ' ')}</span>)}
                      </div>
                      {riesgo.alertas.map((alerta) => <p key={`${alerta.tipo}-${alerta.mensaje}`}>{alerta.mensaje}</p>)}
                    </div>
                  </Link>
                ))}
              </section>

              <section className="forecast-panel">
                <div className="section-heading"><h2>Proyección al cierre</h2><span>Ritmo actual</span></div>
                {summary.proyecciones.length === 0 && <p className="muted">No hay proyectos en curso con datos suficientes.</p>}
                {summary.proyecciones.map((proyeccion) => (
                  <Link className="forecast-item" to={`/proyectos?proyecto=${proyeccion.proyecto_id}`} key={proyeccion.proyecto_id}>
                    <div><strong>{shortName(proyeccion.nombre)}</strong><p>Costo proyectado {money(proyeccion.costo_proyectado)}</p></div>
                    <div className={proyeccion.desviacion > 0 ? 'text-negative' : ''}>
                      <strong>{proyeccion.desviacion > 0 ? '+' : ''}{money(proyeccion.desviacion)}</strong>
                      <p>{proyeccion.porcentaje_desviacion > 0 ? '+' : ''}{proyeccion.porcentaje_desviacion}% vs presupuesto</p>
                    </div>
                  </Link>
                ))}
              </section>

              <section className="chart-card aging-card">
                <div className="section-heading"><h2>Antigüedad de cuentas por cobrar</h2><span>Saldo pendiente</span></div>
                <div className="aging-chart">
                  {Object.entries(summary.antiguedad_cxc).map(([rango, datos]) => (
                    <div className="aging-row" key={rango}>
                      <span>{agingLabels[rango]}</span>
                      <div className="aging-track"><i style={{ width: `${(datos.monto / agingMax) * 100}%` }} /></div>
                      <strong>{money(datos.monto)}</strong>
                      <small>{datos.facturas} factura(s)</small>
                    </div>
                  ))}
                </div>
              </section>

              {user?.rol === 'admin' && (
                <section className="chart-card profitability-card">
                  <div className="section-heading"><h2>Rentabilidad por cliente</h2><span>Menor a mayor margen</span></div>
                  <div className="table-wrap compact-table">
                    <table className="data-table">
                      <thead><tr><th>Cliente</th><th>Cobrado</th><th>Costos</th><th>Margen</th><th>%</th></tr></thead>
                      <tbody>
                        {summary.rentabilidad_clientes.map((cliente) => (
                          <tr key={cliente.cliente_id}>
                            <td>{cliente.nombre}</td>
                            <td>{money(cliente.ingresos_cobrados)}</td>
                            <td>{money(cliente.costos)}</td>
                            <td className={cliente.margen < 0 ? 'text-negative' : ''}>{money(cliente.margen)}</td>
                            <td className={cliente.margen_porcentaje < 0 ? 'text-negative' : ''}>{cliente.margen_porcentaje}%</td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                </section>
              )}
            </>
          )}

          <section className="quick-access">
            <p className="eyebrow">Accesos rápidos</p>
            <div className="quick-access-bar">
              {dashboard.resources.map((name) => (
                <Link key={name} to={`/${name}`}>
                  <span>{resources[name].title}</span>
                  <strong>{counts[name] ?? 0}</strong>
                </Link>
              ))}
            </div>
          </section>
        </>
      )}
    </section>
  )
}

export default DashboardPage
