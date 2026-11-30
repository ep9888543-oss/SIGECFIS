import client from './client'

const pruebaService = {
  getStatus: async () => {
    const { data } = await client.get('/prueba')
    return data
  },
}

export default pruebaService
