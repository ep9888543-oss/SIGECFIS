import createResourceService from './createResourceService'
import client from './client'

const resourceService = createResourceService('facturas')

const facturasService = {
	...resourceService,
	downloadPdf: async (id) => {
		const { data } = await client.get(`/facturas/${id}/pdf`, { responseType: 'blob' })
		return data
	},
}

export default facturasService
