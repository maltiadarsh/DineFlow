import { useMemo, useState } from 'react'
import { Search, SlidersHorizontal, X } from 'lucide-react'
import Navbar from '../components/Navbar'
import DishCard from '../components/DishCard'
import { featuredDishes } from '../data/dishData'

const categories = ['All', 'Pizza', 'Burgers', 'Indian', 'Pasta']

type SortOption = 'default' | 'price-low' | 'price-high' | 'rating'

export default function MenuPage() {
  const [selectedCategory, setSelectedCategory] = useState('All')
  const [searchQuery, setSearchQuery] = useState('')
  const [sortOption, setSortOption] = useState<SortOption>('default')

  const filteredDishes = useMemo(() => {
    let result = [...featuredDishes]

    // Filter by category
    if (selectedCategory !== 'All') {
      result = result.filter(
        (dish) => dish.category === selectedCategory,
      )
    }

    // Search by dish name or description
    if (searchQuery.trim()) {
      const query = searchQuery.toLowerCase().trim()

      result = result.filter(
        (dish) =>
          dish.name.toLowerCase().includes(query) ||
          dish.description.toLowerCase().includes(query) ||
          dish.category.toLowerCase().includes(query),
      )
    }

    // Sort dishes
    switch (sortOption) {
      case 'price-low':
        result.sort((a, b) => a.price - b.price)
        break

      case 'price-high':
        result.sort((a, b) => b.price - a.price)
        break

      case 'rating':
        result.sort((a, b) => b.rating - a.rating)
        break
    }

    return result
  }, [selectedCategory, searchQuery, sortOption])

  const clearFilters = () => {
    setSelectedCategory('All')
    setSearchQuery('')
    setSortOption('default')
  }

  return (
    <>
      <Navbar />

      <main className="min-h-screen bg-gray-50">
        {/* Page Header */}
        <section className="bg-white px-4 py-16 sm:px-6 lg:px-8">
          <div className="mx-auto max-w-7xl">
            <p className="mb-3 text-sm font-bold uppercase tracking-widest text-orange-500">
              Explore Our Menu
            </p>

            <h1 className="text-4xl font-extrabold tracking-tight text-gray-900 sm:text-5xl">
              Find your favourite food.
            </h1>

            <p className="mt-4 max-w-2xl text-lg text-gray-600">
              Explore delicious meals prepared to make your day better.
              Choose your favourite and discover something tasty.
            </p>
          </div>
        </section>

        {/* Menu Content */}
        <section className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
          {/* Search and Sort */}
          <div className="mb-8 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div className="relative w-full md:max-w-md">
              <Search
                size={20}
                className="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"
              />

              <input
                type="text"
                value={searchQuery}
                onChange={(event) => setSearchQuery(event.target.value)}
                placeholder="Search your favourite food..."
                className="w-full rounded-2xl border border-gray-200 bg-white py-3.5 pl-12 pr-11 text-sm outline-none transition focus:border-orange-500 focus:ring-2 focus:ring-orange-100"
              />

              {searchQuery && (
                <button
                  type="button"
                  onClick={() => setSearchQuery('')}
                  aria-label="Clear search"
                  className="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700"
                >
                  <X size={18} />
                </button>
              )}
            </div>

            <div className="flex items-center gap-3">
              <SlidersHorizontal size={19} className="text-gray-500" />

              <label htmlFor="dish-sort" className="text-sm font-medium text-gray-600">
                Sort by:
              </label>

              <select
                id="dish-sort"
                value={sortOption}
                onChange={(event) =>
                  setSortOption(event.target.value as SortOption)
                }
                className="rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm font-medium text-gray-700 outline-none focus:border-orange-500"
              >
                <option value="default">Recommended</option>
                <option value="price-low">Price: Low to High</option>
                <option value="price-high">Price: High to Low</option>
                <option value="rating">Highest Rated</option>
              </select>
            </div>
          </div>

          {/* Categories */}
          <div className="mb-10">
            <h2 className="mb-4 text-lg font-bold text-gray-900">
              Food Categories
            </h2>

            <div className="flex flex-wrap gap-3">
              {categories.map((category) => (
                <button
                  key={category}
                  type="button"
                  onClick={() => setSelectedCategory(category)}
                  className={`rounded-full px-6 py-2.5 text-sm font-semibold transition ${
                    selectedCategory === category
                      ? 'bg-orange-500 text-white shadow-md shadow-orange-200'
                      : 'border border-gray-200 bg-white text-gray-600 hover:border-orange-400 hover:text-orange-500'
                  }`}
                >
                  {category}
                </button>
              ))}
            </div>
          </div>

          {/* Results Header */}
          <div className="mb-6 flex items-center justify-between">
            <div>
              <h2 className="text-2xl font-extrabold text-gray-900">
                {selectedCategory === 'All'
                  ? 'All Dishes'
                  : selectedCategory}
              </h2>

              <p className="mt-1 text-sm text-gray-500">
                {filteredDishes.length} dishes found
              </p>
            </div>

            {(selectedCategory !== 'All' ||
              searchQuery ||
              sortOption !== 'default') && (
              <button
                type="button"
                onClick={clearFilters}
                className="text-sm font-semibold text-orange-500 hover:text-orange-600"
              >
                Clear filters
              </button>
            )}
          </div>

          {/* Dish Grid */}
          {filteredDishes.length > 0 ? (
            <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
              {filteredDishes.map((dish) => (
                <DishCard key={dish.id} dish={dish} />
              ))}
            </div>
          ) : (
            <div className="rounded-3xl border border-dashed border-gray-300 bg-white px-6 py-20 text-center">
              <div className="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-orange-50 text-orange-500">
                <Search size={28} />
              </div>

              <h3 className="text-xl font-bold text-gray-900">
                No dishes found
              </h3>

              <p className="mt-2 text-gray-500">
                Try another search term or select a different category.
              </p>

              <button
                type="button"
                onClick={clearFilters}
                className="mt-6 rounded-full bg-orange-500 px-6 py-3 text-sm font-semibold text-white transition hover:bg-orange-600"
              >
                Clear filters
              </button>
            </div>
          )}
        </section>
      </main>
    </>
  )
}