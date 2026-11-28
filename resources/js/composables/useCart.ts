import { computed, ref } from 'vue';
import type { Product } from '@/types';

export interface CartItem {
    product: Product;
    quantity: number;
}

/**
 * Reactive shopping cart used by the point of sale.
 */
export function useCart() {
    const items = ref<CartItem[]>([]);

    const total = computed(() =>
        items.value.reduce(
            (sum, item) => sum + item.quantity * Number(item.product.price),
            0,
        ),
    );

    const itemCount = computed(() =>
        items.value.reduce((sum, item) => sum + item.quantity, 0),
    );

    const addItem = (product: Product, quantity = 1) => {
        const existing = items.value.find(
            (item) => item.product.id === product.id,
        );

        if (existing) {
            existing.quantity += quantity;
        } else {
            items.value.push({ product, quantity });
        }
    };

    const updateQuantity = (productId: number, quantity: number) => {
        const item = items.value.find((i) => i.product.id === productId);
        if (!item) return;

        if (quantity <= 0) {
            removeItem(productId);
            return;
        }

        item.quantity = quantity;
    };

    const removeItem = (productId: number) => {
        items.value = items.value.filter(
            (item) => item.product.id !== productId,
        );
    };

    const clear = () => {
        items.value = [];
    };

    const quantityOf = (productId: number) =>
        items.value.find((item) => item.product.id === productId)?.quantity ??
        0;

    return {
        items,
        total,
        itemCount,
        addItem,
        updateQuantity,
        removeItem,
        quantityOf,
        clear,
    };
}
