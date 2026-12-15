import createResourceService from './createResourceService'
import client from './client'

const resourceService = createResourceService('proyectos')

const proyectosService = {
	...resourceService,
	decidirPropuesta: async (id, payload) => {
		const { data } = await client.post(`/proyectos/${id}/decision`, payload)
		return data
	},
	solicitarCambio: async (id, payload) => {
		const { data } = await client.post(`/proyectos/${id}/solicitudes-cambio`, payload)
		return data
	},
	resolverSolicitud: async (id, solicitudId, payload) => {
		const { data } = await client.patch(`/proyectos/${id}/solicitudes-cambio/${solicitudId}`, payload)
		return data
	},
	cerrar: async (id) => {
		const { data } = await client.patch(`/proyectos/${id}/cerrar`)
		return data
	},
}

export default proyectosService
