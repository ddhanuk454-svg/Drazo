<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class CustomerCart
{
    public function mergeGuestCart(int $userId, array $guestCart): void
    {
        foreach ($guestCart as $productId => $quantity) {
            $productId = filter_var((string) $productId, FILTER_VALIDATE_INT);
            $quantity = filter_var(is_scalar($quantity) ? (string) $quantity : '', FILTER_VALIDATE_INT);
            if ($productId === false || $productId < 1 || $quantity === false || $quantity < 1) {
                continue;
            }

            $cart = DB::table('carts')->where('user_id', $userId)->first();
            if (! $cart) {
                $cartId = DB::table('carts')->insertGetId([
                    'user_id' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $cartId = $cart->id;
            }

            $item = DB::table('cart_items')
                ->where('cart_id', $cartId)
                ->where('product_id', $productId)
                ->first();
            if ($item) {
                DB::table('cart_items')->where('id', $item->id)->update([
                    'quantity' => (int) $item->quantity + $quantity,
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('cart_items')->insert([
                    'cart_id' => $cartId,
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
