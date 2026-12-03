<?php

use Illuminate\Support\Str;

$offers = [
    ['name' => 'Premium Rice (50kg Bag)', 'vendor' => 'Pharostec Ltd', 'price' => 40000, 'original' => 50000, 'discount' => 20, 'minimum' => 20, 'trending' => true, 'image' => 'https://images.unsplash.com/photo-1586201375761-83865001e31c?auto=format&fit=crop&w=700&q=80'],
    ['name' => 'Classic Sunglasses', 'vendor' => 'GreenFlow Wellness', 'price' => 8500, 'original' => 19000, 'discount' => 55, 'minimum' => 20, 'trending' => true, 'image' => 'https://images.unsplash.com/photo-1511499767150-a48a237f0083?auto=format&fit=crop&w=700&q=80'],
    ['name' => 'Premium Organic Coffee Beans', 'vendor' => 'Bean & Leaf Co.', 'price' => 12000, 'original' => 27000, 'discount' => 56, 'minimum' => 20, 'trending' => true, 'image' => 'https://images.unsplash.com/photo-1559056199-641a0ac8b55e?auto=format&fit=crop&w=700&q=80'],
    ['name' => 'Smart Fitness Watch', 'vendor' => 'FitLife Gear', 'price' => 25000, 'original' => 58000, 'discount' => 57, 'minimum' => 15, 'trending' => true, 'image' => 'https://images.unsplash.com/photo-1546868871-7041f2a55e12?auto=format&fit=crop&w=700&q=80'],
    ['name' => 'Wireless Headphones', 'vendor' => 'AudioTech Pro', 'price' => 32000, 'original' => 71000, 'discount' => 55, 'minimum' => 10, 'trending' => true, 'image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=700&q=80'],
    ['name' => 'Mechanical Keyboard', 'vendor' => 'AudioTech Pro', 'price' => 28000, 'original' => 67000, 'discount' => 58, 'minimum' => 10, 'trending' => true, 'image' => 'https://images.unsplash.com/photo-1587829741301-dc798b83add3?auto=format&fit=crop&w=700&q=80'],
    ['name' => 'Portable Bluetooth Speaker', 'vendor' => 'AudioTech Pro', 'price' => 18000, 'original' => 45000, 'discount' => 60, 'minimum' => 25, 'trending' => false, 'image' => 'https://images.unsplash.com/photo-1608043152269-423dbba4e7e1?auto=format&fit=crop&w=700&q=80'],
    ['name' => 'Adjustable Desk Lamp', 'vendor' => 'BrightHome', 'price' => 11000, 'original' => 24500, 'discount' => 55, 'minimum' => 20, 'trending' => false, 'image' => 'https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=700&q=80'],
];
$categories = ['Food', 'Lifestyle', 'Food & Beverage', 'Fitness', 'Electronics', 'Electronics', 'Electronics', 'Home'];
foreach ($offers as $index => &$offer) {
    $offer['slug'] = Str::slug($offer['name']);
    $offer['category'] = $categories[$index];
    $offer['funded_units'] = [12, 8, 14, 9, 6, 4, 17, 11][$index];
    $offer['stock'] = 800;
}
unset($offer);

return $offers;
