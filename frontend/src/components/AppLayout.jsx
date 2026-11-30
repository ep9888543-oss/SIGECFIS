import { NavLink, Outlet, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/useAuth'

function AppLayout() {
  const { logout, token, user } = useAuth()
  const navigate = useNavigate()

  const handleLogout = () => {
    logout()
    navigate('/login', { replace: true })
  }

  return (
    <div className="app-shell">
      <header className="topbar">
        <NavLink className="brand" to="/">
          <span className="brand-mark">S</span>
          <span>SIGECFIS</span>
        </NavLink>
        <nav className="main-nav" aria-label="Navegación principal">
          <NavLink to="/" end>
            Inicio
          </NavLink>
          <NavLink to="/perfil">Mi perfil</NavLink>
        </nav>
        <div className="account-actions">
          {user?.name && <span className="account-name">{user.name}</span>}
          {token ? (
            <button className="button button-quiet" onClick={handleLogout} type="button">
              Cerrar sesión
            </button>
          ) : (
            <NavLink className="button button-quiet" to="/login">
              Iniciar sesión
            </NavLink>
          )}
        </div>
      </header>
      <main className="main-content">
        <Outlet />
      </main>
      <footer className="footer">SIGECFIS · API Laravel</footer>
    </div>
  )
}

export default AppLayout
