
import { ArrowRight, TicketPercent } from 'lucide-react'
import { Link } from 'react-router-dom'

import { offers } from '../data/offerData'

export default function OfferSection() {
  return (
    <section className="bg-gray-50 py-20">
      <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

        {/* Section Header */}
        <div className="mb-10">
          <p className="mb-3 text-sm font-bold uppercase tracking-widest text-orange-500">
            Special Deals
          </p>

          <h2 className="text-3xl font-extrabold tracking-tight text-gray-900 sm:text-4xl">
            Delicious deals for you
          </h2>

          <p className="mt-3 text-gray-600">
            Explore our promotional offers and enjoy more with DineFlow.
          </p>
        </div>

        {/* Offer Cards */}
        <div className="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">

          {offers.map((offer) => (
            <article
              key={offer.id}
              className={`relative overflow-hidden rounded-3xl bg-gradient-to-br ${offer.theme} p-7 text-white shadow-lg transition duration-300 hover:-translate-y-1 hover:shadow-xl`}
            >
              {/* Decorative Circle */}
              <div className="absolute -right-12 -top-12 h-40 w-40 rounded-full bg-white/10" />
              <div className="absolute -bottom-16 -left-10 h-40 w-40 rounded-full bg-black/10" />

              <div className="relative">

                {/* Offer Icon */}
                <div className={`mb-6 inline-flex rounded-2xl ${offer.accent} p-3`}>
                  <TicketPercent size={28} />
                </div>

                <p className="text-sm font-semibold text-white/80">
                  {offer.subtitle}
                </p>

                <h3 className="mt-2 text-2xl font-extrabold">
                  {offer.title}
                </h3>

                <p className="mt-3 text-4xl font-black tracking-tight">
                  {offer.discount}
                </p>

                <p className="mt-3 text-sm leading-6 text-white/80">
                  {offer.description}
                </p>

                {/* Coupon Code */}
                <div className="mt-7 flex items-center justify-between gap-3 rounded-xl border border-dashed border-white/50 bg-white/10 p-3">
                  <div>
                    <p className="text-xs text-white/70">
                      Coupon Code
                    </p>
                    <p className="mt-1 font-bold tracking-wider">
                      {offer.couponCode}
                    </p>
                  </div>

                  <span className="rounded-lg bg-white px-3 py-2 text-xs font-bold text-gray-900">
                    DEMO
                  </span>
                </div>

                {/* CTA */}
                <Link
                  to="/menu"
                  className="mt-6 inline-flex items-center gap-2 font-bold transition hover:gap-4"
                >
                  Explore Menu
                  <ArrowRight size={18} />
                </Link>

              </div>
            </article>
          ))}

        </div>
      </div>
    </section>
  )
}
