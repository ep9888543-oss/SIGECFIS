import client from './client'

// La API responde { estado, mensaje?, datos }. Este helper devuelve siempre `datos`.
export default function createResourceService(resource) {
  return {
    list: async (params = {}) => {
      const { data } = await client.get(`/${resource}`, { params })
      const rows = data.datos
      if (data.paginacion) {
        rows.paginacion = data.paginacion
      }
      return rows
    },
    get: async (id) => {
      const { data } = await client.get(`/${resource}/${id}`)
      return data.datos
    },
    create: async (payload) => {
      const { data } = await client.post(`/${resource}`, payload)
      return data
    },
    update: async (id, payload) => {
      const { data } = await client.put(`/${resource}/${id}`, payload)
      return data
    },
    remove: async (id) => {
      const { data } = await client.delete(`/${resource}/${id}`)
      return data
    },
  }
}
