import type { Dish } from '../features/storefront/data/dishData'

export interface CartItem {
  dish: Dish
  quantity: number
}

export interface CartState {
  items: CartItem[]

  addItem: (dish: Dish) => void
  removeItem: (dishId: number) => void
  updateQuantity: (dishId: number, quantity: number) => void
  clearCart: () => void
}