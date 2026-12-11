import burgerImage from '../../../assets/images/dishes/cheese-burger.jpg'
import pizzaImage from '../../../assets/images/dishes/margherita-pizza.jpg'
import pastaImage from '../../../assets/images/dishes/creamy-pasta.jpg'
import biryaniImage from '../../../assets/images/dishes/chicken-biryani.jpg'

export interface Dish {
  id: number
  name: string
  description: string
  price: number
  rating: number
  image: string
  tag: string
  category: string
}

export const featuredDishes: Dish[] = [
  {
    id: 1,
    name: 'Classic Cheese Burger',
    description: 'Juicy burger with cheese and fresh vegetables.',
    price: 199,
    rating: 4.8,
    image: burgerImage,
    tag: 'Bestseller',
    category: 'Burgers',
  },
  {
    id: 2,
    name: 'Margherita Pizza',
    description: 'Classic pizza with mozzarella and fresh basil.',
    price: 249,
    rating: 4.7,
    image: pizzaImage,
    tag: 'Popular',
    category: 'Pizza',
  },
  {
    id: 3,
    name: 'Creamy Italian Pasta',
    description: 'Delicious pasta with a rich creamy sauce.',
    price: 229,
    rating: 4.6,
    image: pastaImage,
    tag: 'Chef Special',
    category: 'Pasta',
  },
  {
    id: 4,
    name: 'Chicken Biryani',
    description: 'Aromatic rice with traditional biryani spices.',
    price: 279,
    rating: 4.9,
    image: biryaniImage,
    tag: 'Top Rated',
    category: 'Indian',
  },
]