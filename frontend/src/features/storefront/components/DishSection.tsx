
import { ArrowRight } from 'lucide-react'
import { Link } from 'react-router-dom'

import DishCard from './DishCard'
import { featuredDishes } from '../data/dishData'

export default function DishSection() {
  return (
    <section className="bg-white py-20">
      <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

        <div className="mb-10 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
          <div>
            <p className="mb-3 text-sm font-bold uppercase tracking-widest text-orange-500">
              Our Selection
            </p>

            <h2 className="text-3xl font-extrabold tracking-tight text-gray-900 sm:text-4xl">
              Featured Dishes
            </h2>

            <p className="mt-3 text-gray-600">
              Discover some of our most popular food choices.
            </p>
          </div>

          <Link
            to="/menu"
            className="inline-flex items-center gap-2 font-semibold text-orange-500 transition hover:text-orange-600"
          >
            Explore Menu
            <ArrowRight size={18} />
          </Link>
        </div>

        <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
          {featuredDishes.map((dish) => (
            <DishCard key={dish.id} dish={dish} />
          ))}
        </div>

      </div>
    </section>
  )
}
