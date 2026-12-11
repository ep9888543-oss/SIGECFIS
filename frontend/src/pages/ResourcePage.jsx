import { useCallback, useEffect, useState } from 'react'
import resources from '../api/resources'

const getId = (row) => row._id ?? row.id

function ResourcePage({ resourceName }) {
  const { title, service, columns, readOnlyDelete } = resources[resourceName]
  const [rows, setRows] = useState([])
  const [errorMessage, setErrorMessage] = useState('')
  const [isLoading, setIsLoading] = useState(true)

  const load = useCallback(async () => {
    setIsLoading(true)
    setErrorMessage('')

    try {
      setRows(await service.list())
    } catch {
      setRows([])
      setErrorMessage(`No fue posible cargar ${title.toLowerCase()}.`)
    } finally {
      setIsLoading(false)
    }
  }, [service, title])

  useEffect(() => {
    load()
  }, [load])

  const handleDelete = async (row) => {
    if (!window.confirm('¿Eliminar este registro?')) return

    try {
      await service.remove(getId(row))
      await load()
    } catch (error) {
      setErrorMessage(error.response?.data?.mensaje || 'No fue posible eliminar el registro.')
    }
  }

  return (
    <section>
      <div className="page-heading">
        <div>
          <p className="eyebrow">GET /api/{resourceName}</p>
          <h1>{title}</h1>
          <p className="muted">{rows.length} registro(s)</p>
        </div>
        <button className="button button-quiet" onClick={load} type="button">
          Actualizar
        </button>
      </div>

      {isLoading && <div className="state-card">Cargando…</div>}
      {errorMessage && <div className="alert alert-error">{errorMessage}</div>}
      {!isLoading && !errorMessage && rows.length === 0 && (
        <div className="state-card">No hay registros todavía.</div>
      )}

      {rows.length > 0 && (
        <div className="table-wrap">
          <table className="data-table">
            <thead>
              <tr>
                {columns.map((column) => (
                  <th key={column.key}>{column.label}</th>
                ))}
                {!readOnlyDelete && <th />}
              </tr>
            </thead>
            <tbody>
              {rows.map((row) => (
                <tr key={getId(row)}>
                  {columns.map((column) => {
                    const value = row[column.key]
                    return (
                      <td key={column.key}>
                        {column.format ? column.format(value) : (value ?? '—')}
                      </td>
                    )
                  })}
                  {!readOnlyDelete && (
                    <td>
                      <button
                        className="button button-quiet"
                        onClick={() => handleDelete(row)}
                        type="button"
                      >
                        Eliminar
                      </button>
                    </td>
                  )}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </section>
  )
}

export default ResourcePage
