import { useCallback, useEffect, useState } from 'react'
import resources from '../api/resources'
import { useAuth } from '../auth'
import ResourceWorkflow from '../components/ResourceWorkflow'

const getId = (row) => row._id ?? row.id

function ResourcePage({ resourceName }) {
  const { title, service, columns, readOnlyDelete } = resources[resourceName]
  const { user } = useAuth()
  const [rows, setRows] = useState([])
  const [errorMessage, setErrorMessage] = useState('')
  const [isLoading, setIsLoading] = useState(true)
  const [isCreateOpen, setIsCreateOpen] = useState(false)
  const [isCreating, setIsCreating] = useState(false)
  const [editingUserId, setEditingUserId] = useState(null)
  const [createError, setCreateError] = useState('')
  const [newUser, setNewUser] = useState({ nombre: '', correo: '', password: '', rol: 'gestor', empresa: '', telefono: '' })
  const canCreateUser = resourceName === 'usuarios' && user?.rol === 'admin'
  const canDelete = user?.rol === 'admin'
    || (user?.rol === 'gestor' && ['clientes', 'costos', 'anticipos', 'facturas'].includes(resourceName))
  const canDownloadPdf = resourceName === 'facturas'
    || (resourceName === 'auditorias' && ['admin', 'cliente'].includes(user?.rol))
  const hasRowActions = canDelete || canCreateUser || canDownloadPdf

  const load = useCallback(async () => {
    setIsLoading(true)
    setErrorMessage('')

    try {
      const loadedRows = await service.list()
      setRows(loadedRows)
    } catch {
      setRows([])
      setErrorMessage(`No fue posible cargar ${title.toLowerCase()}.`)
    } finally {
      setIsLoading(false)
    }
  }, [service, title])

  useEffect(() => {
    let isCurrent = true

    service.list()
      .then((loadedRows) => {
        if (!isCurrent) return
        setRows(loadedRows)
        setErrorMessage('')
      })
      .catch(() => {
        if (!isCurrent) return
        setRows([])
        setErrorMessage(`No fue posible cargar ${title.toLowerCase()}.`)
      })
      .finally(() => {
        if (isCurrent) setIsLoading(false)
      })

    return () => {
      isCurrent = false
    }
  }, [service, title])

  const handleDelete = async (row) => {
    if (!window.confirm('¿Eliminar este registro?')) return

    try {
      await service.remove(getId(row))
      await load()
    } catch (error) {
      setErrorMessage(error.response?.data?.mensaje || 'No fue posible eliminar el registro.')
    }
  }

  const handleDownloadPdf = async (row) => {
    try {
      const pdf = await service.downloadPdf(getId(row))
      const url = URL.createObjectURL(pdf)
      const link = document.createElement('a')
      link.href = url
      link.download = resourceName === 'facturas'
        ? `factura-${row.folio}.pdf`
        : `auditoria-${getId(row)}.pdf`
      document.body.appendChild(link)
      link.click()
      link.remove()
      window.setTimeout(() => URL.revokeObjectURL(url), 1000)
    } catch (error) {
      setErrorMessage(error.response?.data?.mensaje || `No fue posible descargar el PDF de ${title.toLowerCase()}.`)
    }
  }

  const handleCreateUser = async (event) => {
    event.preventDefault()
    setCreateError('')
    setIsCreating(true)
    const userData = { ...newUser }

    if (!userData.password) {
      delete userData.password
    }

    try {
      if (editingUserId) {
        await service.update(editingUserId, userData)
      } else {
        await service.create(userData)
      }

      setNewUser({ nombre: '', correo: '', password: '', rol: 'gestor', empresa: '', telefono: '' })
      setEditingUserId(null)
      setIsCreateOpen(false)
      await load()
    } catch (error) {
      setCreateError(error.response?.data?.message || error.response?.data?.mensaje || 'No fue posible crear el usuario.')
    } finally {
      setIsCreating(false)
    }
  }

  const handleEditUser = (row) => {
    setNewUser({
      nombre: row.nombre ?? '',
      correo: row.correo ?? '',
      password: '',
      rol: row.rol ?? 'gestor',
      empresa: row.empresa ?? '',
      telefono: row.telefono ?? '',
    })
    setEditingUserId(getId(row))
    setCreateError('')
    setIsCreateOpen(true)
  }

  return (
    <section>
      <div className="page-heading">
        <div>
          <p className="eyebrow">GET /api/{resourceName}</p>
          <h1>{title}</h1>
          <p className="muted">{rows.length} registro(s)</p>
        </div>
        <div className="page-heading-actions">
          {canCreateUser && (
            <button
              className="button button-primary"
              onClick={() => {
                setIsCreateOpen((open) => !open)
                setEditingUserId(null)
                setNewUser({ nombre: '', correo: '', password: '', rol: 'gestor', empresa: '', telefono: '' })
                setCreateError('')
              }}
              type="button"
            >
              {isCreateOpen ? 'Cancelar' : 'Nuevo usuario'}
            </button>
          )}
          <button className="button button-quiet" onClick={load} type="button">
            Actualizar
          </button>
        </div>
      </div>

      {canCreateUser && isCreateOpen && (
        <form className="user-create-form" onSubmit={handleCreateUser}>
          <h2>{editingUserId ? 'Editar usuario' : 'Crear usuario'}</h2>
          <div className="user-form-grid">
            <label>
              Nombre
              <input
                autoComplete="name"
                maxLength={150}
                onChange={(event) => setNewUser({ ...newUser, nombre: event.target.value })}
                required
                value={newUser.nombre}
              />
            </label>
            <label>
              Correo electrónico
              <input
                autoComplete="email"
                maxLength={150}
                onChange={(event) => setNewUser({ ...newUser, correo: event.target.value })}
                required
                type="email"
                value={newUser.correo}
              />
            </label>
            <label>
              {editingUserId ? 'Nueva contraseña (opcional)' : 'Contraseña temporal'}
              <input
                autoComplete="new-password"
                minLength={6}
                onChange={(event) => setNewUser({ ...newUser, password: event.target.value })}
                required={!editingUserId}
                type="password"
                value={newUser.password}
              />
            </label>
            <label>
              Rol
              <select
                onChange={(event) => setNewUser({ ...newUser, rol: event.target.value })}
                value={newUser.rol}
              >
                <option value="admin">Administrador</option>
                <option value="gestor">Gestor</option>
                <option value="cliente">Cliente</option>
              </select>
            </label>
            {newUser.rol === 'cliente' && (
              <>
                <label>
                  Empresa
                  <input
                    autoComplete="organization"
                    maxLength={150}
                    onChange={(event) => setNewUser({ ...newUser, empresa: event.target.value })}
                    value={newUser.empresa}
                  />
                </label>
                <label>
                  Teléfono
                  <input
                    autoComplete="tel"
                    maxLength={30}
                    onChange={(event) => setNewUser({ ...newUser, telefono: event.target.value })}
                    type="tel"
                    value={newUser.telefono}
                  />
                </label>
              </>
            )}
          </div>
          {createError && <p className="alert alert-error" role="alert">{createError}</p>}
          <div className="user-form-actions">
            <button className="button button-primary" disabled={isCreating} type="submit">
              {isCreating ? 'Guardando...' : editingUserId ? 'Guardar cambios' : 'Crear usuario'}
            </button>
          </div>
        </form>
      )}

      <ResourceWorkflow
        resourceName={resourceName}
        reload={load}
        role={user?.rol}
        rows={rows}
        service={service}
      />

      {isLoading && <div className="state-card">Cargando…</div>}
      {errorMessage && <div className="alert alert-error">{errorMessage}</div>}
      {!isLoading && !errorMessage && rows.length === 0 && (
        <div className="state-card">No hay registros todavía.</div>
      )}

      {rows.length > 0 && resourceName !== 'proyectos' && (
        <div className="table-wrap">
          <table className="data-table">
            <thead>
              <tr>
                {columns.map((column) => (
                  <th key={column.key}>{column.label}</th>
                ))}
                {hasRowActions && (!readOnlyDelete || canDownloadPdf) && <th />}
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
                  {hasRowActions && (!readOnlyDelete || canDownloadPdf) && (
                    <td>
                      {canDownloadPdf && (
                        <button
                          className="button button-quiet"
                          onClick={() => handleDownloadPdf(row)}
                          type="button"
                        >
                          Descargar PDF
                        </button>
                      )}
                      {canCreateUser && (
                        <button
                          className="button button-quiet"
                          onClick={() => handleEditUser(row)}
                          type="button"
                        >
                          Editar
                        </button>
                      )}
                      {canDelete && (
                        <button
                          className="button button-quiet"
                          onClick={() => handleDelete(row)}
                          type="button"
                        >
                          Eliminar
                        </button>
                      )}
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
