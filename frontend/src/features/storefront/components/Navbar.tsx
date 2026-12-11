import { Link, NavLink } from 'react-router-dom'
import {
  ShoppingBag,
  Search,
  Menu,
  UserRound,
} from 'lucide-react'

import { useCartStore } from '../../../stores/cartStore'
import { selectCartItemCount } from '../../../stores/cartSelectors'

const navigationLinks = [
  { label: 'Home', path: '/' },
  { label: 'Menu', path: '/menu' },
  { label: 'About', path: '/about' },
  { label: 'Contact', path: '/contact' },
]

export default function Navbar() {
  const cartCount = useCartStore((state) =>
  selectCartItemCount(state.items),
)

  return (
    <header className="sticky top-0 z-50 border-b border-gray-100 bg-white/95 backdrop-blur">
      <nav className="mx-auto flex h-20 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        {/* Logo */}
        <Link
          to="/"
          className="text-2xl font-extrabold tracking-tight text-gray-900"
        >
          Dine<span className="text-orange-500">Flow.</span>
        </Link>

        {/* Desktop Navigation */}
        <div className="hidden items-center gap-8 md:flex">
          {navigationLinks.map((item) => (
            <NavLink
              key={item.path}
              to={item.path}
              end={item.path === '/'}
              className="text-sm font-medium text-gray-600 transition-colors hover:text-orange-500"
            >
              {item.label}
            </NavLink>
          ))}
        </div>

        {/* Actions */}
        <div className="flex items-center gap-3">
          <button
            type="button"
            aria-label="Search"
            className="rounded-full p-2 text-gray-700 transition hover:bg-orange-50 hover:text-orange-500"
          >
            <Search size={20} />
          </button>

          {/* Cart */}
          <Link
            to="/cart"
            aria-label={`Shopping cart with ${cartCount} items`}
            className="relative rounded-full p-2 text-gray-700 transition hover:bg-orange-50 hover:text-orange-500"
          >
            <ShoppingBag size={21} />

            {cartCount > 0 && (
              <span className="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-orange-500 px-1 text-[10px] font-bold text-white">
                {cartCount > 99 ? '99+' : cartCount}
              </span>
            )}
          </Link>

          {/* Login */}
          <Link
            to="/login"
            className="hidden items-center gap-2 rounded-full bg-orange-500 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-600 sm:flex"
          >
            <UserRound size={17} />
            Login
          </Link>

          {/* Mobile Menu Icon */}
          <button
            type="button"
            aria-label="Open navigation menu"
            className="rounded-lg p-2 text-gray-700 hover:bg-gray-100 md:hidden"
          >
            <Menu size={23} />
          </button>
        </div>
      </nav>
    </header>
  )
}