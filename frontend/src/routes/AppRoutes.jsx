import { Route, Routes } from 'react-router-dom'
import AppLayout from '../components/AppLayout'
import DashboardPage from '../pages/DashboardPage'
import NotFoundPage from '../pages/NotFoundPage'
import ResourcePage from '../pages/ResourcePage'
import resources from '../api/resources'

function AppRoutes() {
  return (
    <Routes>
      <Route element={<AppLayout />}>
        <Route index element={<DashboardPage />} />
        {Object.keys(resources).map((name) => (
          <Route key={name} path={name} element={<ResourcePage resourceName={name} />} />
        ))}
      </Route>
      <Route path="*" element={<NotFoundPage />} />
    </Routes>
  )
}

export default AppRoutes
