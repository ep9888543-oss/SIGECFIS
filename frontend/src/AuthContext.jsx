import { useEffect, useState } from 'react'
import client from './api/client'
import { AuthContext } from './auth'

const TOKEN_KEY = 'sigecfis_token'

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [loading, setLoading] = useState(() => Boolean(localStorage.getItem(TOKEN_KEY)))

  useEffect(() => {
    if (!localStorage.getItem(TOKEN_KEY)) {
      return
    }

    client.get('/me')
      .then(({ data }) => setUser(data.user))
      .catch(() => localStorage.removeItem(TOKEN_KEY))
      .finally(() => setLoading(false))
  }, [])

  async function login(credentials) {
    const { data } = await client.post('/login', credentials)
    localStorage.setItem(TOKEN_KEY, data.token)
    setUser(data.user)
  }

  async function logout() {
    try {
      await client.post('/logout')
    } finally {
      localStorage.removeItem(TOKEN_KEY)
      setUser(null)
    }
  }

  return (
    <AuthContext.Provider value={{ user, loading, login, logout }}>
      {children}
    </AuthContext.Provider>
  )
}