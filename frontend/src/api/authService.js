import client from './client'

const authService = {
  getCurrentUser: async () => {
    const { data } = await client.get('/user')
    return data
  },
}

export default authService
