import { NavLink, Outlet } from 'react-router-dom'
import resources from '../api/resources'

function AppLayout() {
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
          {Object.entries(resources).map(([name, { title }]) => (
            <NavLink key={name} to={`/${name}`}>
              {title}
            </NavLink>
          ))}
        </nav>
      </header>
      <main className="main-content">
        <Outlet />
      </main>
      <footer className="footer">SIGECFIS · API Laravel + MongoDB</footer>
    </div>
  )
}

export default AppLayout
