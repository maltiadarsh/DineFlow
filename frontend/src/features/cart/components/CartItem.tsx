
import { Minus, Plus, Trash2 } from 'lucide-react'
import type { CartItem as CartItemType } from '../../../types/cart'
import { useCartStore } from '../../../stores/cartStore'

interface Props {
  item: CartItemType
}

export default function CartItem({ item }: Props) {
  const updateQuantity = useCartStore((state) => state.updateQuantity)
  const removeItem = useCartStore((state) => state.removeItem)

  return (
    <article className="flex flex-col gap-4 rounded-2xl border border-gray-100 bg-white p-4 sm:flex-row sm:items-center">
      <img
        src={item.dish.image}
        alt={item.dish.name}
        className="h-28 w-full rounded-xl object-cover sm:w-32"
      />

      <div className="min-w-0 flex-1">
        <h3 className="font-bold text-gray-900">
          {item.dish.name}
        </h3>

        <p className="mt-1 text-sm text-gray-500">
          {item.dish.description}
        </p>

        <p className="mt-2 font-bold text-orange-500">
          ₹{item.dish.price}
        </p>
      </div>

      <div className="flex items-center justify-between gap-4 sm:flex-col sm:items-end">
        <div className="flex items-center gap-3 rounded-full border border-gray-200 p-1">
          <button
            type="button"
            aria-label="Decrease quantity"
            onClick={() =>
              updateQuantity(item.dish.id, item.quantity - 1)
            }
            className="rounded-full p-2 hover:bg-gray-100"
          >
            <Minus size={16} />
          </button>

          <span className="min-w-5 text-center font-bold">
            {item.quantity}
          </span>

          <button
            type="button"
            aria-label="Increase quantity"
            onClick={() =>
              updateQuantity(item.dish.id, item.quantity + 1)
            }
            className="rounded-full p-2 hover:bg-gray-100"
          >
            <Plus size={16} />
          </button>
        </div>

        <div className="flex items-center gap-3">
          <span className="font-extrabold text-gray-900">
            ₹{item.dish.price * item.quantity}
          </span>

          <button
            type="button"
            aria-label={`Remove ${item.dish.name}`}
            onClick={() => removeItem(item.dish.id)}
            className="rounded-full p-2 text-red-500 hover:bg-red-50"
          >
            <Trash2 size={18} />
          </button>
        </div>
      </div>
    </article>
  )
}
