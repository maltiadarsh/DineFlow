
import { ArrowRight } from 'lucide-react'

import pizzaImage from '../../../assets/images/categories/pizza.jpg'
import burgerImage from '../../../assets/images/categories/burger.jpg'
import indianImage from '../../../assets/images/categories/indian.jpg'
import chineseImage from '../../../assets/images/categories/chinese.jpg'
import pastaImage from '../../../assets/images/categories/pasta.jpg'
import dessertImage from '../../../assets/images/categories/dessert.jpg'

const categories = [
  { id: 1, name: 'Pizza', image: pizzaImage, description: 'Cheesy and delicious' },
  { id: 2, name: 'Burgers', image: burgerImage, description: 'Juicy and satisfying' },
  { id: 3, name: 'Indian', image: indianImage, description: 'Rich authentic flavours' },
  { id: 4, name: 'Chinese', image: chineseImage, description: 'Asian favourites' },
  { id: 5, name: 'Pasta', image: pastaImage, description: 'Italian comfort food' },
  { id: 6, name: 'Desserts', image: dessertImage, description: 'Sweet treats' },
]

export default function CategorySection() {
  return (
    <section className="bg-gray-50 py-20">
      <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

        {/* Section Header */}
        <div className="mb-10 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
          <div>
            <p className="mb-3 text-sm font-bold uppercase tracking-widest text-orange-500">
              Explore Categories
            </p>

            <h2 className="text-3xl font-extrabold tracking-tight text-gray-900 sm:text-4xl">
              What are you craving today?
            </h2>

            <p className="mt-3 text-gray-600">
              Explore our delicious collection of food categories.
            </p>
          </div>

          <button
            type="button"
            className="inline-flex items-center gap-2 font-semibold text-orange-500 transition hover:text-orange-600"
          >
            View All
            <ArrowRight size={18} />
          </button>
        </div>

        {/* Category Grid */}
        <div className="grid grid-cols-2 gap-5 sm:grid-cols-3 lg:grid-cols-6">
          {categories.map((category) => (
            <article
              key={category.id}
              className="group overflow-hidden rounded-2xl bg-white shadow-sm transition duration-300 hover:-translate-y-2 hover:shadow-xl"
            >
              <div className="aspect-square overflow-hidden">
                <img
                  src={category.image}
                  alt={category.name}
                  loading="lazy"
                  className="h-full w-full object-cover transition duration-500 group-hover:scale-110"
                />
              </div>

              <div className="p-4">
                <h3 className="font-bold text-gray-900">
                  {category.name}
                </h3>

                <p className="mt-1 text-xs text-gray-500">
                  {category.description}
                </p>
              </div>
            </article>
          ))}
        </div>

      </div>
    </section>
  )
}
