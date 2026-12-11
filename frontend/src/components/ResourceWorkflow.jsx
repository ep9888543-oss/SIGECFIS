import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import resources from '../api/resources'
import usuariosService from '../api/usuariosService'

const workflows = {
  proyectos: {
    button: 'Nueva propuesta',
    heading: 'Registrar proyecto y propuesta',
    fields: [
      { name: 'nombre', label: 'Nombre del proyecto', required: true },
      { name: 'descripcion', label: 'Descripción', type: 'textarea' },
      { name: 'cliente_id', label: 'Cliente', type: 'clients', required: true },
      { name: 'gestor_id', label: 'Gestor responsable', type: 'managers', required: true },
      { name: 'presupuesto_inicial', label: 'Presupuesto inicial', type: 'number', min: '0.01', step: '0.01', required: true },
      { name: 'fecha_inicio', label: 'Fecha de inicio', type: 'date', required: true },
      { name: 'fecha_fin', label: 'Fecha de fin', type: 'date', required: true },
      { name: 'duracion_dias', label: 'Duración inicial (días)', type: 'number', min: '1', step: '1' },
    ],
  },
  costos: {
    button: 'Registrar costo',
    heading: 'Registrar movimiento o costo',
    fields: [
      { name: 'proyecto_id', label: 'Proyecto', type: 'projects', required: true },
      { name: 'concepto', label: 'Concepto', required: true },
      { name: 'tipo', label: 'Tipo', type: 'select', options: [['operativo', 'Operativo'], ['administrativo', 'Administrativo'], ['extraordinario', 'Extraordinario']] },
      { name: 'monto', label: 'Monto', type: 'number', min: '0', step: '0.01', required: true },
      { name: 'porcentaje_extra', label: 'Porcentaje extra', type: 'number', min: '0', step: '0.01' },
      { name: 'fecha', label: 'Fecha', type: 'date' },
      { name: 'justificacion', label: 'Justificación', type: 'textarea' },
    ],
  },
  anticipos: {
    button: 'Registrar pago',
    heading: 'Registrar anticipo o pago recibido',
    fields: [
      { name: 'proyecto_id', label: 'Proyecto', type: 'projects', required: true },
      { name: 'monto', label: 'Monto recibido', type: 'number', min: '0.01', step: '0.01', required: true },
      { name: 'metodo_pago', label: 'Método de pago', type: 'select', options: [['transferencia', 'Transferencia'], ['efectivo', 'Efectivo'], ['tarjeta', 'Tarjeta'], ['otro', 'Otro']] },
      { name: 'referencia', label: 'Referencia de pago' },
      { name: 'fecha', label: 'Fecha', type: 'date' },
    ],
  },
  facturas: {
    button: 'Crear factura',
    heading: 'Registrar factura y pagos',
    fields: [
      { name: 'proyecto_id', label: 'Proyecto', type: 'projects', required: true },
      { name: 'folio', label: 'Folio', required: true },
      { name: 'monto', label: 'Monto total', type: 'number', min: '0.01', step: '0.01', required: true },
      { name: 'monto_pagado', label: 'Monto pagado', type: 'number', min: '0', step: '0.01' },
      { name: 'fecha_emision', label: 'Fecha de emisión', type: 'date' },
      { name: 'fecha_vencimiento', label: 'Fecha de vencimiento', type: 'date' },
    ],
  },
  auditorias: {
    button: 'Generar cierre',
    heading: 'Generar reportes finales y auditoría',
    fields: [
      { name: 'proyecto_id', label: 'Proyecto finalizado', type: 'projects', required: true },
      { name: 'generar_par_completo', label: 'Crear reporte final y auditorías de cliente y proyecto', type: 'checkbox', defaultValue: true },
    ],
  },
}

const canManage = (role) => role === 'admin' || role === 'gestor'
const canGenerateAudit = (role) => role === 'admin' || role === 'cliente'
const formatCurrency = (value) => Number(value ?? 0).toLocaleString('es-MX', { style: 'currency', currency: 'MXN' })

function ResourceWorkflow({ resourceName, rows, role, service, reload }) {
  const workflow = workflows[resourceName]
  const canCreate = workflow && (resourceName === 'auditorias' ? canGenerateAudit(role) : canManage(role))
  const [isOpen, setIsOpen] = useState(false)
  const [isSaving, setIsSaving] = useState(false)
  const [editingId, setEditingId] = useState(null)
  const [errorMessage, setErrorMessage] = useState('')
  const [formData, setFormData] = useState({})
  const [projectOptions, setProjectOptions] = useState([])
  const [clientOptions, setClientOptions] = useState([])
  const [managerOptions, setManagerOptions] = useState([])
  const [requestingProject, setRequestingProject] = useState(null)
  const [changeRequest, setChangeRequest] = useState({ descripcion: '', impacto_estimado: '' })

  useEffect(() => {
    let active = true
    const requests = []

    if ((canManage(role) && ['costos', 'anticipos', 'facturas', 'auditorias'].includes(resourceName))
      || (resourceName === 'auditorias' && role === 'cliente')) {
      requests.push(resources.proyectos.service.list().then((items) => {
        if (active) setProjectOptions(items)
      }))
    }

    if (resourceName === 'proyectos' && canManage(role)) {
      requests.push(resources.clientes.service.list().then((items) => {
        if (active) setClientOptions(items)
      }))
    }

    if (resourceName === 'proyectos' && role === 'admin') {
      requests.push(usuariosService.list().then((items) => {
        if (active) setManagerOptions(items.filter((item) => item.rol === 'gestor' && item.activo))
      }))
    }

    Promise.all(requests).catch(() => {
      if (active) setErrorMessage('No fue posible cargar las opciones relacionadas.')
    })

    return () => {
      active = false
    }
  }, [resourceName, role])

  if (!workflow && resourceName !== 'proyectos') return null

  const initialValues = () => Object.fromEntries(
    (workflow?.fields ?? []).map((field) => [field.name, field.defaultValue ?? '']),
  )

  const openNewForm = () => {
    setFormData(initialValues())
    setEditingId(null)
    setErrorMessage('')
    setIsOpen(true)
  }

  const editProject = (project) => {
    setFormData(Object.fromEntries(workflow.fields.map((field) => [field.name, project[field.name] ?? ''])))
    setEditingId(project._id ?? project.id)
    setErrorMessage('')
    setIsOpen(true)
  }

  const saveRecord = async (event) => {
    event.preventDefault()
    setErrorMessage('')
    setIsSaving(true)

    const formFields = workflow.fields.filter((field) => field.type !== 'managers' || role === 'admin')
    const payload = Object.fromEntries(formFields.map((field) => {
      const value = formData[field.name]
      return [field.name, field.type === 'number' && value !== '' ? Number(value) : value]
    }))

    try {
      if (editingId) {
        await service.update(editingId, payload)
      } else {
        await service.create(payload)
      }
      setIsOpen(false)
      setEditingId(null)
      await reload()
    } catch (error) {
      setErrorMessage(error.response?.data?.message || error.response?.data?.mensaje || 'No fue posible guardar el registro.')
    } finally {
      setIsSaving(false)
    }
  }

  const decideProposal = async (project, decision) => {
    let motivo_rechazo
    if (decision === 'rechazar') {
      motivo_rechazo = window.prompt('Indica el motivo del rechazo:')
      if (!motivo_rechazo?.trim()) return
    }

    try {
      await service.decidirPropuesta(project._id ?? project.id, { decision, motivo_rechazo })
      await reload()
    } catch (error) {
      setErrorMessage(error.response?.data?.message || error.response?.data?.mensaje || 'No fue posible registrar la decisión.')
    }
  }

  const submitChangeRequest = async (event) => {
    event.preventDefault()
    if (!requestingProject) return

    try {
      await service.solicitarCambio(requestingProject, {
        descripcion: changeRequest.descripcion,
        impacto_estimado: changeRequest.impacto_estimado === '' ? null : Number(changeRequest.impacto_estimado),
      })
      setRequestingProject(null)
      setChangeRequest({ descripcion: '', impacto_estimado: '' })
      await reload()
    } catch (error) {
      setErrorMessage(error.response?.data?.message || error.response?.data?.mensaje || 'No fue posible registrar la solicitud.')
    }
  }

  const resolveChangeRequest = async (project, request, decision) => {
    try {
      await service.resolverSolicitud(project._id ?? project.id, request.id, { decision })
      await reload()
    } catch (error) {
      setErrorMessage(error.response?.data?.message || error.response?.data?.mensaje || 'No fue posible evaluar la solicitud.')
    }
  }

  const renderField = (field) => {
    if (field.type === 'managers' && role !== 'admin') return null

    const value = formData[field.name] ?? ''
    const onChange = (nextValue) => setFormData((current) => ({ ...current, [field.name]: nextValue }))

    if (field.type === 'checkbox') {
      return (
        <label className="workflow-checkbox" key={field.name}>
          <input checked={Boolean(value)} onChange={(event) => onChange(event.target.checked)} type="checkbox" />
          {field.label}
        </label>
      )
    }

    if (field.type === 'textarea') {
      return (
        <label key={field.name}>
          {field.label}
          <textarea maxLength={field.maxLength ?? 2000} onChange={(event) => onChange(event.target.value)} required={field.required} value={value} />
        </label>
      )
    }

    if (field.type === 'select' || field.type === 'projects' || field.type === 'clients' || field.type === 'managers') {
      const options = field.type === 'projects'
        ? projectOptions.map((item) => [item._id ?? item.id, item.nombre])
        : field.type === 'clients'
          ? clientOptions.map((item) => [item._id ?? item.id, `${item.nombre}${item.empresa ? ` · ${item.empresa}` : ''}`])
          : field.type === 'managers'
            ? managerOptions.map((item) => [item._id ?? item.id, item.nombre])
            : field.options

      return (
        <label key={field.name}>
          {field.label}
          <select onChange={(event) => onChange(event.target.value)} required={field.required} value={value}>
            <option value="">Seleccionar…</option>
            {options.map(([optionValue, label]) => <option key={optionValue} value={optionValue}>{label}</option>)}
          </select>
        </label>
      )
    }

    return (
      <label key={field.name}>
        {field.label}
        <input
          max={field.max}
          maxLength={field.maxLength}
          min={field.min}
          onChange={(event) => onChange(event.target.value)}
          required={field.required}
          step={field.step}
          type={field.type ?? 'text'}
          value={value}
        />
      </label>
    )
  }

  return (
    <>
      {canCreate && (
        <div className="workflow-toolbar">
          <button className="button button-primary" onClick={isOpen ? () => setIsOpen(false) : openNewForm} type="button">
            {isOpen ? 'Cancelar' : editingId ? 'Cancelar edición' : workflow.button}
          </button>
        </div>
      )}

      {canCreate && isOpen && (
        <form className="user-create-form workflow-form" onSubmit={saveRecord}>
          <h2>{editingId ? 'Ajustar propuesta' : workflow.heading}</h2>
          <div className="user-form-grid">{workflow.fields.map(renderField)}</div>
          {errorMessage && <p className="alert alert-error" role="alert">{errorMessage}</p>}
          <div className="user-form-actions">
            <button className="button button-primary" disabled={isSaving} type="submit">
              {isSaving ? 'Guardando…' : editingId ? 'Guardar propuesta' : 'Registrar'}
            </button>
          </div>
        </form>
      )}

      {errorMessage && !isOpen && !requestingProject && <p className="alert alert-error" role="alert">{errorMessage}</p>}

      {resourceName === 'proyectos' && rows.length > 0 && (
        <section className="project-workflow-list" aria-label="Proyectos y acciones">
          {rows.map((project) => {
            const projectId = project._id ?? project.id
            const pendingRequests = (project.solicitudes_cambio ?? []).filter((item) => item.estado === 'pendiente_revision')
            const isRequesting = requestingProject === projectId

            return (
              <article className="project-workflow-item" key={projectId}>
                <div className="project-workflow-heading">
                  <div>
                    <p className="eyebrow">{project.estado_propuesta ?? 'Proyecto'}</p>
                    <h2>{project.nombre}</h2>
                    {project.descripcion && <p className="muted">{project.descripcion}</p>}
                  </div>
                  <strong className="project-budget">{formatCurrency(project.presupuesto_inicial)}</strong>
                </div>
                <dl className="project-workflow-metrics">
                  <div><dt>Estado</dt><dd>{project.estado ?? '—'}</dd></div>
                  <div><dt>Inicio</dt><dd>{project.fecha_inicio ?? '—'}</dd></div>
                  <div><dt>Fin</dt><dd>{project.fecha_fin ?? '—'}</dd></div>
                  <div><dt>Avance planificado</dt><dd>{project.duracion_dias ? `${project.dias_transcurridos ?? 0} / ${project.duracion_dias} días` : 'Sin duración'}</dd></div>
                  <div><dt>Saldo pendiente</dt><dd>{formatCurrency(project.saldo_pendiente)}</dd></div>
                </dl>
                {(project.solicitudes_cambio ?? []).length > 0 && (
                  <div className="project-change-status">
                    <strong>Solicitudes de cambio</strong>
                    {(project.solicitudes_cambio ?? []).map((request) => (
                      <p key={request.id}>
                        <span>
                          {request.descripcion}
                          {request.respuesta && <small className="change-response">{request.respuesta}</small>}
                          {request.folio_factura && <Link className="change-invoice-link" to="/facturas">Factura {request.folio_factura}</Link>}
                        </span>
                        <span className="change-status">{request.estado ?? 'pendiente'} · {formatCurrency(request.impacto_estimado)}</span>
                      </p>
                    ))}
                  </div>
                )}
                {(project.alertas_riesgo ?? []).length > 0 && (
                  <div className="project-risk-list" role="status">
                    <strong>Alertas de riesgo</strong>
                    {(project.alertas_riesgo ?? []).map((alerta, index) => <p key={`${alerta.tipo}-${index}`}>{alerta.mensaje}</p>)}
                  </div>
                )}

                {role === 'cliente' && (
                  <div className="workflow-project-actions">
                    {project.estado_propuesta === 'propuesta_enviada' && (
                      <>
                        <button className="button button-primary" onClick={() => decideProposal(project, 'aceptar')} type="button">Aprobar propuesta</button>
                        <button className="button button-quiet" onClick={() => decideProposal(project, 'rechazar')} type="button">Rechazar propuesta</button>
                      </>
                    )}
                    <button
                      className="button button-quiet"
                      onClick={() => {
                        setRequestingProject(isRequesting ? null : projectId)
                        setChangeRequest({ descripcion: '', impacto_estimado: '' })
                        setErrorMessage('')
                      }}
                      type="button"
                    >
                      {isRequesting ? 'Cancelar solicitud' : 'Solicitar cambio'}
                    </button>
                  </div>
                )}

                {isRequesting && (
                  <form className="change-request-form" onSubmit={submitChangeRequest}>
                    <label>
                      Describe el cambio solicitado
                      <textarea maxLength={1000} onChange={(event) => setChangeRequest({ ...changeRequest, descripcion: event.target.value })} required value={changeRequest.descripcion} />
                    </label>
                    <label>
                      Impacto estimado (opcional)
                      <input min="0" onChange={(event) => setChangeRequest({ ...changeRequest, impacto_estimado: event.target.value })} step="0.01" type="number" value={changeRequest.impacto_estimado} />
                    </label>
                    {errorMessage && <p className="alert alert-error" role="alert">{errorMessage}</p>}
                    <div className="user-form-actions">
                      <button className="button button-primary" type="submit">Enviar solicitud</button>
                    </div>
                  </form>
                )}

                {canManage(role) && (
                  <div className="workflow-manager-actions">
                    {project.estado !== 'finalizado' && (
                      <button className="button button-quiet" onClick={() => editProject(project)} type="button">Ajustar propuesta</button>
                    )}
                    {pendingRequests.length > 0 && (
                      <details className="change-review-list">
                        <summary>{pendingRequests.length} solicitud(es) por evaluar</summary>
                        {pendingRequests.map((request) => (
                          <div className="change-review-item" key={request.id}>
                            <p>{request.descripcion}</p>
                            <p className="muted">Impacto estimado: {formatCurrency(request.impacto_estimado)}</p>
                            {request.respuesta && <p className="muted">Respuesta: {request.respuesta}</p>}
                            {request.folio_factura && <Link to="/facturas">Factura generada: {request.folio_factura}</Link>}
                            <div className="workflow-project-actions">
                              <button className="button button-primary" onClick={() => resolveChangeRequest(project, request, 'aprobar')} type="button">Aprobar cambio</button>
                              <button className="button button-quiet" onClick={() => resolveChangeRequest(project, request, 'rechazar')} type="button">Rechazar cambio</button>
                            </div>
                          </div>
                        ))}
                      </details>
                    )}
                  </div>
                )}
              </article>
            )
          })}
        </section>
      )}
    </>
  )
}

export default ResourceWorkflow