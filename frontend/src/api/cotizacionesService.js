import createResourceService from './createResourceService'
import client from './client'

const resourceService = createResourceService('cotizaciones')

const cotizacionesService = {
  ...resourceService,
  decidir: async (id, payload) => {
    const { data } = await client.post(`/cotizaciones/${id}/decision`, payload)
    return data
  },
}

export default cotizacionesService
