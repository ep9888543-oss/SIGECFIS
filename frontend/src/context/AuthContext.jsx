import { useCallback, useMemo, useState } from 'react'
import authService from '../api/authService'
import { TOKEN_KEY } from '../api/client'
import { AuthContext } from './authContext'

export function AuthProvider({ children }) {
  const [token, setToken] = useState(() => localStorage.getItem(TOKEN_KEY))
  const [user, setUser] = useState(null)

  const login = useCallback(async (accessToken) => {
    const normalizedToken = accessToken.trim()
    localStorage.setItem(TOKEN_KEY, normalizedToken)

    try {
      const currentUser = await authService.getCurrentUser()
      setToken(normalizedToken)
      setUser(currentUser)
      return currentUser
    } catch (error) {
      localStorage.removeItem(TOKEN_KEY)
      setToken(null)
      setUser(null)
      throw error
    }
  }, [])

  const logout = useCallback(() => {
    localStorage.removeItem(TOKEN_KEY)
    setToken(null)
    setUser(null)
  }, [])

  const value = useMemo(
    () => ({ token, user, login, logout }),
    [token, user, login, logout],
  )

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}
