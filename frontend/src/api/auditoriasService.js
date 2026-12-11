import createResourceService from './createResourceService'
import client from './client'

const resourceService = createResourceService('auditorias')

const auditoriasService = {
	...resourceService,
	downloadPdf: async (id) => {
		const { data } = await client.get(`/auditorias/${id}/pdf`, { responseType: 'blob' })
		return data
	},
}

export default auditoriasService
