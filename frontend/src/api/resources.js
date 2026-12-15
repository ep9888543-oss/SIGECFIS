import usuariosService from './usuariosService'
import clientesService from './clientesService'
import proyectosService from './proyectosService'
import costosService from './costosService'
import anticiposService from './anticiposService'
import facturasService from './facturasService'
import auditoriasService from './auditoriasService'
import cotizacionesService from './cotizacionesService'
import movimientosService from './movimientosService'

const money = (value) =>
  value == null ? '—' : Number(value).toLocaleString('es-MX', { style: 'currency', currency: 'MXN' })

// Configuración de cada recurso de la API: servicio y columnas de la tabla.
const resources = {
  cotizaciones: {
    title: 'Cotizaciones',
    service: cotizacionesService,
    columns: [
      { key: 'version', label: 'Versión' },
      { key: 'estado', label: 'Estado' },
      { key: 'precio_propuesto', label: 'Precio', format: money },
      { key: 'horas_estimadas', label: 'Horas estimadas' },
      { key: 'tiempo_estimado_dias', label: 'Días estimados' },
      { key: 'complejidad', label: 'Complejidad' },
      { key: 'fecha_envio', label: 'Enviada' },
    ],
  },
  proyectos: {
    title: 'Proyectos',
    service: proyectosService,
    columns: [
      { key: 'nombre', label: 'Nombre' },
      { key: 'estado', label: 'Estado' },
      { key: 'estado_propuesta', label: 'Propuesta' },
      { key: 'presupuesto_inicial', label: 'Presupuesto', format: money },
      { key: 'costos_totales', label: 'Costos', format: money },
      { key: 'saldo_pendiente', label: 'Saldo pendiente', format: money },
      { key: 'fecha_inicio', label: 'Inicio' },
      { key: 'fecha_fin', label: 'Fin' },
    ],
  },
  clientes: {
    title: 'Clientes',
    service: clientesService,
    columns: [
      { key: 'nombre', label: 'Nombre' },
      { key: 'empresa', label: 'Empresa' },
      { key: 'correo', label: 'Correo' },
      { key: 'telefono', label: 'Teléfono' },
      { key: 'estado', label: 'Estado' },
    ],
  },
  costos: {
    title: 'Costos',
    service: costosService,
    columns: [
      { key: 'concepto', label: 'Concepto' },
      { key: 'tipo', label: 'Tipo' },
      { key: 'monto', label: 'Monto', format: money },
      { key: 'proyecto_id', label: 'Proyecto' },
      { key: 'fecha', label: 'Fecha' },
    ],
  },
  anticipos: {
    title: 'Anticipos',
    service: anticiposService,
    columns: [
      { key: 'monto', label: 'Monto', format: money },
      { key: 'metodo_pago', label: 'Método de pago' },
      { key: 'referencia', label: 'Referencia' },
      { key: 'proyecto_id', label: 'Proyecto' },
      { key: 'fecha', label: 'Fecha' },
    ],
  },
  facturas: {
    title: 'Facturas',
    service: facturasService,
    columns: [
      { key: 'folio', label: 'Folio' },
      { key: 'monto', label: 'Monto', format: money },
      { key: 'monto_pagado', label: 'Pagado', format: money },
      { key: 'estado_pago', label: 'Estado de pago' },
      { key: 'fecha_emision', label: 'Emisión' },
      { key: 'fecha_vencimiento', label: 'Vencimiento' },
    ],
  },
  auditorias: {
    title: 'Auditorías',
    service: auditoriasService,
    readOnlyDelete: true, // las auditorías son registros permanentes (no_borrable)
    columns: [
      { key: 'titulo', label: 'Título' },
      { key: 'tipo', label: 'Tipo' },
      { key: 'proyecto_id', label: 'Proyecto' },
      { key: 'resumen', label: 'Resumen' },
      {
        key: 'reporte_costos',
        label: 'Reporte financiero',
        format: (report) => report
          ? `Presupuesto ${money(report.presupuesto_inicial)} · Costos ${money(report.costos_totales)} · Pagado ${money(report.total_pagado)} · Saldo ${money(report.saldo_pendiente)}`
          : '—',
      },
      {
        key: 'reporte_auditoria',
        label: 'Cierre',
        format: (report) => report
          ? `Estado ${report.estado_proyecto ?? '—'} · Cambios ${report.total_solicitudes_cambio ?? 0} · Importe aprobado ${money(report.total_impacto_cambios_aprobados)} · Alertas ${report.total_alertas_riesgo ?? 0}`
          : '—',
      },
      { key: 'generada_en', label: 'Generada' },
    ],
  },
  'movimientos-proyecto': {
    title: 'Movimientos',
    service: movimientosService,
    readOnlyDelete: true,
    columns: [
      { key: 'tipo_evento', label: 'Evento' },
      { key: 'descripcion', label: 'Descripción' },
      { key: 'rol_usuario', label: 'Rol' },
      { key: 'proyecto_id', label: 'Proyecto' },
      { key: 'fecha', label: 'Fecha' },
    ],
  },
  usuarios: {
    title: 'Usuarios',
    service: usuariosService,
    columns: [
      { key: 'nombre', label: 'Nombre' },
      { key: 'correo', label: 'Correo' },
      { key: 'rol', label: 'Rol' },
      { key: 'activo', label: 'Activo', format: (v) => (v ? 'Sí' : 'No') },
    ],
  },
}

export default resources
