import { Navigate, Outlet, Route, Routes, useLocation } from 'react-router-dom'
import AppLayout from '../components/AppLayout'
import { useAuth } from '../auth'
import DashboardPage from '../pages/DashboardPage'
import LoginPage from '../pages/LoginPage'
import NotFoundPage from '../pages/NotFoundPage'
import ResourcePage from '../pages/ResourcePage'
import resources from '../api/resources'

function RequireAuth() {
  const { user, loading } = useAuth()
  const location = useLocation()

  if (loading) {
    return <div className="login-page">Verificando la sesión...</div>
  }

  return user ? <Outlet /> : <Navigate to="/login" replace state={{ from: location }} />
}

function AppRoutes() {
  const { user } = useAuth()

  return (
    <Routes>
      <Route path="/login" element={<LoginPage />} />
      <Route element={<RequireAuth />}>
        <Route element={<AppLayout />}>
          <Route index element={<DashboardPage />} />
          {Object.keys(resources).map((name) => {
            const gestorSinAuditorias = name === 'auditorias' && user?.rol === 'gestor'

            return (
              <Route
                key={name}
                path={name}
                element={gestorSinAuditorias ? <Navigate to="/" replace /> : <ResourcePage resourceName={name} />}
              />
            )
          })}
        </Route>
      </Route>
      <Route path="*" element={<NotFoundPage />} />
    </Routes>
  )
}

export default AppRoutes
