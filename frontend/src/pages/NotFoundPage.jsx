import { Link } from 'react-router-dom'

function NotFoundPage() {
  return (
    <main className="login-page">
      <section className="login-card">
        <p className="eyebrow">404</p>
        <h1>Página no encontrada</h1>
        <Link className="button button-primary" to="/">
          Volver al inicio
        </Link>
      </section>
    </main>
  )
}

export default NotFoundPage
