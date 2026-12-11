
export interface Offer {
  id: number
  title: string
  subtitle: string
  discount: string
  couponCode: string
  description: string
  theme: string
  accent: string
}

export const offers: Offer[] = [
  {
    id: 1,
    title: 'First Order Special',
    subtitle: 'Welcome to DineFlow!',
    discount: '20% OFF',
    couponCode: 'WELCOME20',
    description: 'Enjoy a special discount on your first order.',
    theme: 'from-orange-500 to-red-500',
    accent: 'bg-white/20',
  },
  {
    id: 2,
    title: 'Weekend Feast',
    subtitle: 'Make your weekend delicious',
    discount: '15% OFF',
    couponCode: 'WEEKEND15',
    description: 'Enjoy your favourite meals this weekend.',
    theme: 'from-violet-600 to-indigo-700',
    accent: 'bg-white/20',
  },
  {
    id: 3,
    title: 'Family Special',
    subtitle: 'Good food, great moments',
    discount: '25% OFF',
    couponCode: 'FAMILY25',
    description: 'A special demo offer for family orders.',
    theme: 'from-emerald-600 to-teal-700',
    accent: 'bg-white/20',
  },
]
