
import { Link } from 'react-router-dom'
import { ShoppingBag, ArrowRight, Trash2 } from 'lucide-react'

import Navbar from '../../storefront/components/Navbar'
import CartItem from '../components/CartItem'

import { useCartStore } from '../../../stores/cartStore'
import { selectCartSubtotal } from '../../../stores/cartSelectors'

export default function CartPage() {
  const items = useCartStore((state) => state.items)
  const clearCart = useCartStore((state) => state.clearCart)

  const subtotal = selectCartSubtotal(items)

  const deliveryFee = items.length > 0 ? 40 : 0
  const total = subtotal + deliveryFee

  return (
    <>
      <Navbar />

      <main className="min-h-screen bg-gray-50 px-4 py-12 sm:px-6 lg:px-8">
        <div className="mx-auto max-w-7xl">

          {/* Page Heading */}
          <div className="mb-10">
            <p className="mb-3 text-sm font-bold uppercase tracking-widest text-orange-500">
              Your Shopping Cart
            </p>

            <h1 className="text-3xl font-extrabold text-gray-900 sm:text-4xl">
              Your delicious choices.
            </h1>

            <p className="mt-3 text-gray-500">
              Review your items before proceeding to checkout.
            </p>
          </div>

          {items.length === 0 ? (
            /* Empty Cart */
            <div className="rounded-3xl border border-gray-100 bg-white px-6 py-20 text-center shadow-sm">
              <div className="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-orange-50 text-orange-500">
                <ShoppingBag size={36} />
              </div>

              <h2 className="mt-6 text-2xl font-extrabold text-gray-900">
                Your cart is empty
              </h2>

              <p className="mx-auto mt-3 max-w-md text-gray-500">
                Looks like you haven't added anything to your cart yet.
                Explore our menu and find something delicious.
              </p>

              <Link
                to="/menu"
                className="mt-8 inline-flex items-center gap-2 rounded-full bg-orange-500 px-7 py-3.5 font-semibold text-white transition hover:bg-orange-600"
              >
                Explore Menu
                <ArrowRight size={18} />
              </Link>
            </div>
          ) : (
            /* Cart Content */
            <div className="grid grid-cols-1 items-start gap-8 lg:grid-cols-3">

              {/* Cart Items */}
              <section className="space-y-5 lg:col-span-2">
                <div className="flex items-center justify-between">
                  <h2 className="text-xl font-bold text-gray-900">
                    Cart Items ({items.reduce(
                      (count, item) => count + item.quantity,
                      0,
                    )})
                  </h2>

                  <button
                    type="button"
                    onClick={clearCart}
                    className="inline-flex items-center gap-2 text-sm font-semibold text-red-500 hover:text-red-600"
                  >
                    <Trash2 size={16} />
                    Clear Cart
                  </button>
                </div>

                {items.map((item) => (
                  <CartItem key={item.dish.id} item={item} />
                ))}

                <Link
                  to="/menu"
                  className="inline-flex items-center gap-2 pt-3 text-sm font-bold text-orange-500 hover:text-orange-600"
                >
                  <ArrowRight className="rotate-180" size={17} />
                  Continue Shopping
                </Link>
              </section>

              {/* Order Summary */}
              <aside className="rounded-3xl border border-gray-100 bg-white p-6 shadow-sm">
                <h2 className="text-xl font-extrabold text-gray-900">
                  Order Summary
                </h2>

                <div className="mt-7 space-y-4">
                  <div className="flex justify-between text-sm text-gray-600">
                    <span>Subtotal</span>
                    <span className="font-semibold text-gray-900">
                      ₹{subtotal}
                    </span>
                  </div>

                  <div className="flex justify-between text-sm text-gray-600">
                    <span>Delivery Fee (demo)</span>
                    <span className="font-semibold text-gray-900">
                      ₹{deliveryFee}
                    </span>
                  </div>

                  <div className="border-t border-gray-100 pt-4">
                    <div className="flex justify-between">
                      <span className="font-bold text-gray-900">
                        Total
                      </span>

                      <span className="text-xl font-extrabold text-orange-500">
                        ₹{total}
                      </span>
                    </div>
                  </div>
                </div>

                <button
                  type="button"
                  disabled
                  className="mt-8 flex w-full cursor-not-allowed items-center justify-center gap-2 rounded-full bg-gray-300 px-6 py-4 font-bold text-white"
                >
                  Proceed to Checkout
                  <ArrowRight size={18} />
                </button>

                <p className="mt-3 text-center text-xs leading-5 text-gray-400">
                  Checkout will be enabled after authentication and Laravel
                  backend integration.
                </p>
              </aside>
            </div>
          )}
        </div>
      </main>
    </>
  )
}
