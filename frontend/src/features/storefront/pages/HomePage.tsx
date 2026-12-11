
import { Link } from 'react-router-dom'
import {
  ArrowRight,
  Clock,
  ShieldCheck,
  Truck,
} from 'lucide-react'

import Navbar from '../components/Navbar'
import CategorySection from '../components/CategorySection'
import DishSection from '../components/DishSection'
import OfferSection from '../components/OfferSection'

import heroImage from '../../../assets/hero-burger.jpg'

export default function HomePage() {
  return (
    <>
      <Navbar />

      <main className="overflow-hidden bg-white">

        {/* ================= HERO SECTION ================= */}
        <section className="mx-auto grid max-w-7xl items-center gap-12 px-4 py-16 sm:px-6 md:py-24 lg:grid-cols-2 lg:px-8">

          {/* Hero Content */}
          <div className="max-w-2xl">

            <div className="mb-6 inline-flex items-center gap-2 rounded-full bg-orange-50 px-4 py-2 text-sm font-semibold text-orange-600">
              <span className="h-2 w-2 rounded-full bg-orange-500" />
              Fresh food, made with love
            </div>

            <h1 className="text-5xl font-extrabold leading-tight tracking-tight text-gray-900 sm:text-6xl lg:text-7xl">
              Delicious food,
              <span className="text-orange-500"> delivered </span>
              to your door.
            </h1>

            <p className="mt-7 max-w-xl text-lg leading-8 text-gray-600">
              Discover delicious meals from your favourite restaurants.
              Fresh ingredients, amazing flavours and a better food
              ordering experience.
            </p>

            {/* CTA Buttons */}
            <div className="mt-9 flex flex-wrap items-center gap-4">

              <Link
                to="/menu"
                className="inline-flex items-center gap-3 rounded-full bg-orange-500 px-7 py-4 font-semibold text-white shadow-lg shadow-orange-200 transition hover:-translate-y-1 hover:bg-orange-600"
              >
                Explore Menu
                <ArrowRight size={19} />
              </Link>

              <Link
                to="/register"
                className="rounded-full border border-gray-200 px-7 py-4 font-semibold text-gray-800 transition hover:border-orange-500 hover:text-orange-500"
              >
                Create Account
              </Link>

            </div>

            {/* Trust Indicators */}
            <div className="mt-12 grid grid-cols-1 gap-5 border-t border-gray-100 pt-8 sm:grid-cols-3">

              <div className="flex items-center gap-3">
                <div className="rounded-xl bg-orange-50 p-3 text-orange-500">
                  <Truck size={22} />
                </div>

                <div>
                  <p className="font-bold text-gray-900">Fast Delivery</p>
                  <p className="text-sm text-gray-500">At your doorstep</p>
                </div>
              </div>

              <div className="flex items-center gap-3">
                <div className="rounded-xl bg-orange-50 p-3 text-orange-500">
                  <ShieldCheck size={22} />
                </div>

                <div>
                  <p className="font-bold text-gray-900">Fresh Food</p>
                  <p className="text-sm text-gray-500">Quality ingredients</p>
                </div>
              </div>

              <div className="flex items-center gap-3">
                <div className="rounded-xl bg-orange-50 p-3 text-orange-500">
                  <Clock size={22} />
                </div>

                <div>
                  <p className="font-bold text-gray-900">Easy Ordering</p>
                  <p className="text-sm text-gray-500">Simple experience</p>
                </div>
              </div>

            </div>
          </div>

          {/* Hero Image */}
          <div className="relative mx-auto w-full max-w-xl">

            <div className="absolute -right-8 -top-8 h-40 w-40 rounded-full bg-orange-100 blur-3xl" />

            <div className="relative overflow-hidden rounded-[2rem] bg-orange-50 shadow-2xl shadow-orange-100">
              <img
                src={heroImage}
                alt="Freshly prepared gourmet burger"
                className="h-[420px] w-full object-cover sm:h-[520px]"
              />
            </div>

            <div className="absolute -bottom-6 -left-5 rounded-2xl bg-white p-5 shadow-xl sm:-left-10">
              <p className="text-sm text-gray-500">Made fresh</p>

              <p className="mt-1 text-xl font-extrabold text-gray-900">
                Every single day
              </p>

              <p className="mt-1 text-sm font-medium text-orange-500">
                Taste the difference!
              </p>
            </div>

          </div>
        </section>

        {/* ================= FOOD CATEGORIES ================= */}
        <CategorySection />

        {/* ================= FEATURED DISHES ================= */}
        <DishSection />

        {/* ================= SPECIAL OFFERS ================= */}
        <OfferSection />

      </main>
    </>
  )
}
