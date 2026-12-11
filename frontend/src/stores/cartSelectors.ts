import type { CartItem } from '../types/cart'

export const selectCartItemCount = (items: CartItem[]) =>
  items.reduce((total, item) => total + item.quantity, 0)

export const selectCartSubtotal = (items: CartItem[]) =>
  items.reduce(
    (total, item) => total + item.dish.price * item.quantity,
    0,
  )