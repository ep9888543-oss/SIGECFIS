import { NavLink, Outlet } from 'react-router-dom'
import { useAuth } from '../auth'
import resources from '../api/resources'

const navigationByRole = {
  admin: ['proyectos', 'cotizaciones', 'costos', 'anticipos', 'facturas', 'auditorias', 'movimientos-proyecto'],
  gestor: ['proyectos', 'cotizaciones', 'costos', 'anticipos', 'facturas', 'movimientos-proyecto'],
  cliente: ['proyectos', 'facturas', 'auditorias'],
}

function AppLayout() {
  const { user, logout } = useAuth()

  return (
    <div className="app-shell">
      <header className="topbar">
        <NavLink className="brand" to="/">
          <span className="brand-mark">S</span>
          <span>SIGECFIS</span>
        </NavLink>
        <nav className="main-nav" aria-label="Navegación principal">
          {user?.rol !== 'cliente' && (
            <NavLink to="/" end>
              Inicio
            </NavLink>
          )}
          {Object.entries(resources)
            .filter(([name]) => navigationByRole[user?.rol]?.includes(name))
            .map(([name, { title }]) => (
              <NavLink key={name} to={`/${name}`}>
                {title}
              </NavLink>
            ))}
        </nav>
        <div className="account-actions">
          <span className="account-name">{user?.nombre}</span>
          <button className="button button-quiet" type="button" onClick={logout}>
            Cerrar sesión
          </button>
        </div>
      </header>
      <main className="main-content">
        <Outlet />
      </main>
      <footer className="footer">SIGECFIS · API Laravel + MongoDB</footer>
    </div>
  )
}

export default AppLayout
