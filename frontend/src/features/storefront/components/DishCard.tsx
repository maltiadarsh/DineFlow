import { Star, ShoppingCart, Check } from 'lucide-react'
import { useState } from 'react'

import type { Dish } from '../data/dishData'
import { useCartStore } from '../../../stores/cartStore'

interface DishCardProps {
  dish: Dish
}

export default function DishCard({ dish }: DishCardProps) {
  const addItem = useCartStore((state) => state.addItem)
  const [added, setAdded] = useState(false)

  const handleAddToCart = () => {
    addItem(dish)
    setAdded(true)

    window.setTimeout(() => {
      setAdded(false)
    }, 1200)
  }

  return (
    <article className="group overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-xl">
      <div className="relative overflow-hidden">
        <img
          src={dish.image}
          alt={dish.name}
          className="h-64 w-full object-cover transition duration-500 group-hover:scale-105"
        />

        <span className="absolute left-4 top-4 rounded-full bg-white px-4 py-2 text-xs font-bold text-orange-600 shadow-sm">
          {dish.tag}
        </span>
      </div>

      <div className="p-5">
        <div className="flex items-start justify-between gap-3">
          <h3 className="text-lg font-extrabold text-gray-900">
            {dish.name}
          </h3>

          <div className="flex shrink-0 items-center gap-1 text-sm font-semibold text-gray-700">
            <Star size={17} className="fill-yellow-400 text-yellow-400" />
            {dish.rating}
          </div>
        </div>

        <p className="mt-3 min-h-12 text-sm leading-6 text-gray-500">
          {dish.description}
        </p>

        <div className="mt-4 flex items-center justify-between border-t border-gray-100 pt-4">
          <div>
            <p className="text-xl font-extrabold text-gray-900">
              ₹{dish.price}
            </p>
            <p className="mt-1 text-xs text-gray-400">Demo listing</p>
          </div>

          <button
            type="button"
            onClick={handleAddToCart}
            aria-label={`Add ${dish.name} to cart`}
            className={`inline-flex items-center gap-2 rounded-full px-4 py-3 text-sm font-bold text-white transition ${
              added
                ? 'bg-green-600 hover:bg-green-700'
                : 'bg-orange-500 hover:bg-orange-600'
            }`}
          >
            {added ? <Check size={17} /> : <ShoppingCart size={17} />}
            {added ? 'Added' : 'Add to Cart'}
          </button>
        </div>
      </div>
    </article>
  )
}