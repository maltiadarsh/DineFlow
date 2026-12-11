
import { Navigate, Route, Routes } from 'react-router-dom'

import HomePage from '../features/storefront/pages/HomePage'
import MenuPage from '../features/storefront/pages/MenuPage'
import CartPage from '../features/cart/pages/CartPage'
import RegisterPage from '../features/auth/pages/RegisterPage'

export default function AppRoutes() {
  return (
    <Routes>
      <Route path="/" element={<HomePage />} />
      <Route path="/menu" element={<MenuPage />} />
      <Route path="/cart" element={<CartPage />} />
      <Route path="/register" element={<RegisterPage />} />

      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  )
}
