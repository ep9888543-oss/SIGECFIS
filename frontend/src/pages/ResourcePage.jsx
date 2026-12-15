import { useCallback, useEffect, useState } from 'react'
import resources from '../api/resources'
import { useAuth } from '../auth'
import ResourceWorkflow from '../components/ResourceWorkflow'
import { alertConfirm, alertError, alertSuccess } from '../utils/alerts'

const getId = (row) => row._id ?? row.id

function ResourcePage({ resourceName }) {
  const { title, service, columns, readOnlyDelete } = resources[resourceName]
  const { user } = useAuth()
  const [rows, setRows] = useState([])
  const [isLoading, setIsLoading] = useState(true)
  const [isCreateOpen, setIsCreateOpen] = useState(false)
  const [isCreating, setIsCreating] = useState(false)
  const [editingUserId, setEditingUserId] = useState(null)
  const [pagination, setPagination] = useState({ page: 1, per_page: 15, total: 0, last_page: 1 })
  const [newUser, setNewUser] = useState({ nombre: '', correo: '', password: '', rol: 'gestor', empresa: '', telefono: '' })
  const canCreateUser = resourceName === 'usuarios' && user?.rol === 'admin'
  const readOnlyResource = resources[resourceName]?.readOnlyDelete || ['cotizaciones', 'movimientos-proyecto'].includes(resourceName)
  const canDelete = !readOnlyResource && (user?.rol === 'admin'
    || (user?.rol === 'gestor' && ['clientes', 'costos', 'anticipos', 'facturas'].includes(resourceName)))
  const canDownloadPdf = resourceName === 'facturas'
    || (resourceName === 'auditorias' && ['admin', 'cliente'].includes(user?.rol))
  const hasRowActions = canDelete || canCreateUser || canDownloadPdf

  const load = useCallback(async () => {
    setIsLoading(true)

    try {
      const loadedRows = await service.list({ page: pagination.page, per_page: pagination.per_page })
      setRows(loadedRows)
      if (loadedRows.paginacion) setPagination(loadedRows.paginacion)
    } catch {
      const message = `No fue posible cargar ${title.toLowerCase()}.`
      setRows([])
      await alertError('Error al cargar', message)
    } finally {
      setIsLoading(false)
    }
  }, [service, title, pagination.page, pagination.per_page])

  useEffect(() => {
    let isCurrent = true

    service.list({ page: pagination.page, per_page: pagination.per_page })
      .then((loadedRows) => {
        if (!isCurrent) return
        setRows(loadedRows)
        if (loadedRows.paginacion) setPagination(loadedRows.paginacion)
      })
      .catch(() => {
        if (!isCurrent) return
        const message = `No fue posible cargar ${title.toLowerCase()}.`
        setRows([])
        alertError('Error al cargar', message)
      })
      .finally(() => {
        if (isCurrent) setIsLoading(false)
      })

    return () => {
      isCurrent = false
    }
  }, [service, title, pagination.page, pagination.per_page])

  const handleDelete = async (row) => {
    const result = await alertConfirm('¿Eliminar este registro?', 'Esta acción no se puede deshacer.')
    if (!result.isConfirmed) return

    try {
      await service.remove(getId(row))
      await load()
      await alertSuccess('Registro eliminado')
    } catch (error) {
      const message = error.response?.data?.mensaje || 'No fue posible eliminar el registro.'
      await alertError('No se pudo eliminar', message)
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
      const message = error.response?.data?.mensaje || `No fue posible descargar el PDF de ${title.toLowerCase()}.`
      await alertError('No se pudo descargar el PDF', message)
    }
  }

  const handleCreateUser = async (event) => {
    event.preventDefault()
    setIsCreating(true)
    const userData = { ...newUser }

    if (!userData.password) {
      delete userData.password
    }

    const wasEditing = Boolean(editingUserId)

    try {
      if (wasEditing) {
        await service.update(editingUserId, userData)
      } else {
        await service.create(userData)
      }

      setNewUser({ nombre: '', correo: '', password: '', rol: 'gestor', empresa: '', telefono: '' })
      setEditingUserId(null)
      setIsCreateOpen(false)
      await load()
      await alertSuccess(wasEditing ? 'Usuario actualizado' : 'Usuario creado')
    } catch (error) {
      const message = error.response?.data?.message || error.response?.data?.mensaje || 'No fue posible crear el usuario.'
      await alertError(editingUserId ? 'No se pudo actualizar el usuario' : 'No se pudo crear el usuario', message)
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
                minLength={8}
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
      {!isLoading && rows.length === 0 && (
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
      {pagination.last_page > 1 && (
        <div className="pagination-controls">
          <button
            className="button button-quiet"
            disabled={pagination.page <= 1}
            onClick={() => setPagination((current) => ({ ...current, page: current.page - 1 }))}
            type="button"
          >
            Anterior
          </button>
          <span>Página {pagination.page} de {pagination.last_page}</span>
          <button
            className="button button-quiet"
            disabled={pagination.page >= pagination.last_page}
            onClick={() => setPagination((current) => ({ ...current, page: current.page + 1 }))}
            type="button"
          >
            Siguiente
          </button>
        </div>
      )}
    </section>
  )
}

export default ResourcePage
