import { create } from 'zustand'
import { persist, createJSONStorage } from 'zustand/middleware'

import type { CartState } from '../types/cart'
import type { Dish } from '../features/storefront/data/dishData'

export const useCartStore = create<CartState>()(
  persist(
    (set) => ({
      items: [],

      // Add a dish or increase its quantity if already present
      addItem: (dish: Dish) => {
        set((state) => {
          const existingItem = state.items.find(
            (item) => item.dish.id === dish.id,
          )

          if (existingItem) {
            return {
              items: state.items.map((item) =>
                item.dish.id === dish.id
                  ? { ...item, quantity: item.quantity + 1 }
                  : item,
              ),
            }
          }

          return {
            items: [...state.items, { dish, quantity: 1 }],
          }
        })
      },

      // Remove a dish completely
      removeItem: (dishId: number) => {
        set((state) => ({
          items: state.items.filter(
            (item) => item.dish.id !== dishId,
          ),
        }))
      },

      // Update quantity; zero or negative removes the item
      updateQuantity: (dishId: number, quantity: number) => {
        set((state) => ({
          items:
            quantity <= 0
              ? state.items.filter(
                  (item) => item.dish.id !== dishId,
                )
              : state.items.map((item) =>
                  item.dish.id === dishId
                    ? { ...item, quantity }
                    : item,
                ),
        }))
      },

      // Empty the cart
      clearCart: () => {
        set({ items: [] })
      },
    }),
    {
      name: 'dineflow-cart',
      storage: createJSONStorage(() => localStorage),
      version: 1,
    },
  ),
)