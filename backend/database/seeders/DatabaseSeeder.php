<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SettingSeeder::class);

        if (app()->environment(['local', 'testing']) && ($password = env('DEMO_PASSWORD'))) {
            $admin = User::create([
                'name' => 'pisethSe',
                'email' => 'admin@groceries-mart.test',
                'phone' => '012345678',
                'password' => Hash::make($password),
                'role' => 'admin',
                'status' => 'active',
                'email_verified_at' => now(),
            ]);

            $customerUser = User::create([
                'name' => 'Sokha',
                'email' => 'customer@groceries-mart.test',
                'phone' => '098765432',
                'password' => Hash::make($password),
                'role' => 'customer',
                'status' => 'active',
                'email_verified_at' => now(),
            ]);

            Customer::create([
                'user_id' => $customerUser->id,
                'address' => '#123, Street 456, Sangkat TTP',
                'city' => 'Phnom Penh',
                'note' => 'Near the market',
            ]);

            User::create([
                'name' => 'Dara',
                'email' => 'delivery@groceries-mart.test',
                'phone' => '011223344',
                'password' => Hash::make($password),
                'role' => 'delivery',
                'status' => 'active',
                'email_verified_at' => now(),
            ]);

            User::create([
                'name' => 'Rithy',
                'email' => 'rithy@groceries-mart.test',
                'phone' => '015566778',
                'password' => Hash::make($password),
                'role' => 'delivery',
                'status' => 'active',
                'email_verified_at' => now(),
            ]);
        }

        Coupon::create([
            'code' => 'MARKET10', 'discount_type' => 'percentage',
            'discount_value' => 10, 'min_order_amount' => 15, 'max_discount' => 5,
            'start_date' => today(), 'end_date' => today()->addMonths(3),
        ]);

        $vegetables = Category::create(['category_name' => 'Fresh Vegetables', 'description' => 'Fresh and organic vegetables', 'status' => 'active']);
        $fruits = Category::create(['category_name' => 'Fresh Fruits', 'description' => 'Seasonal fresh fruits', 'status' => 'active']);
        $meat = Category::create(['category_name' => 'Meat & Poultry', 'description' => 'Fresh meat and chicken', 'status' => 'active']);
        $seafood = Category::create(['category_name' => 'Seafood', 'description' => 'Fresh fish and seafood', 'status' => 'active']);
        $dairy = Category::create(['category_name' => 'Dairy & Eggs', 'description' => 'Milk, cheese, eggs', 'status' => 'active']);
        $rice = Category::create(['category_name' => 'Rice & Noodles', 'description' => 'Rice, noodles, pasta', 'status' => 'active']);
        $beverages = Category::create(['category_name' => 'Beverages', 'description' => 'Drinks and juices', 'status' => 'active']);
        $condiments = Category::create(['category_name' => 'Pantry', 'description' => 'Sauces, spices, seasonings', 'status' => 'active']);

        $this->createProduct($fruits->id, 'Strawberries', 'Sweet red berries for breakfast or a snack.', 3.50, '250 g', 'images/products/Strawberries.png', 'Groceries-mart');
        $this->createProduct($vegetables->id, 'Avocados', 'Creamy avocados for salads and toast.', 2.25, '2 pcs', 'images/products/Avocado.png', 'Groceries-mart');
        $this->createProduct($fruits->id, 'Bananas', 'Yellow bananas, sold by the bunch.', 1.50, 'bunch', 'images/products/Banana.png', 'Groceries-mart');
        $this->createProduct($seafood->id, 'Atlantic Salmon', 'Skin-on salmon fillet with a rich, buttery texture.', 8.00, '300 g', 'images/products/Salmon.png', 'Groceries-mart');
        $this->createProduct($vegetables->id, 'Broccoli', 'Firm green florets, ready for steaming or stir-frying.', 1.80, '500 g', 'images/products/Broccoli.png', 'Groceries-mart');
        $this->createProduct($dairy->id, 'Fresh Milk', 'Whole dairy milk. Keep refrigerated.', 2.50, '1 L', 'images/products/milk.webp', 'Groceries-mart');
        $this->createProduct($vegetables->id, 'Tomatoes', 'Ripe tomatoes for sauces and salads.', 2.00, '1 kg', 'images/products/Tomatoes.png', 'Groceries-mart');
        $this->createProduct($fruits->id, 'Blueberries', 'A small punnet of blueberries.', 3.25, '125 g', 'images/products/Blueberries.png', 'Groceries-mart');
        $this->createProduct($dairy->id, 'Brown Eggs', 'One carton of brown eggs.', 2.00, '10 pcs', 'images/products/eggs.webp', 'Groceries-mart');
        $this->createProduct($meat->id, 'Beef Tenderloin', 'Boneless beef tenderloin.', 12.00, '1 kg', 'images/products/Beef.png', 'Groceries-mart');
        $this->createProduct($rice->id, 'Jasmine Rice', 'Fragrant long grain rice.', 7.00, '5 kg', 'images/products/Rice.png', 'Groceries-mart');
        $this->createProduct($beverages->id, 'Orange Juice', 'Chilled citrus juice.', 1.50, '500 ml', 'images/products/juice.webp', 'Groceries-mart');
        $this->createProduct($vegetables->id, 'Green Cabbage', 'Crisp cabbage for slaw and soups.', 1.50, '1 kg', 'images/products/Cabbage.png', 'Groceries-mart');
        $this->createProduct($vegetables->id, 'Spinach', 'Tender spinach leaves, sold by the bunch.', 0.80, 'bunch', 'images/products/Spinach.png', 'Groceries-mart');
        $this->createProduct($vegetables->id, 'Cucumber', 'Crunchy cucumbers for salads.', 1.20, '1 kg', 'images/products/Cucumber.png', 'Groceries-mart');
        $this->createProduct($vegetables->id, 'Carrots', 'A bunch of orange carrots.', 1.80, '1 kg', 'images/products/Carrots.png', 'Groceries-mart');
        $this->createProduct($fruits->id, 'Mangoes', 'Sweet mangoes with deep golden flesh.', 2.50, '1 kg', 'images/products/Mango.png', 'Groceries-mart');
        $this->createProduct($fruits->id, 'Oranges', 'Juicy oranges for fresh juice.', 2.00, '1 kg', 'images/products/Orange.png', 'Groceries-mart');
        $this->createProduct($fruits->id, 'Red Apples', 'Crisp, sweet red apples.', 2.50, '1 kg', 'images/products/apple.webp', 'Groceries-mart');
        $this->createProduct($fruits->id, 'Kiwis', 'Green kiwis with a sweet and tart center.', 2.40, '4 pcs', 'images/products/kiwi.webp', 'Groceries-mart');
        $this->createProduct($fruits->id, 'Lemons', 'Yellow lemons for juicing or zesting.', 1.20, '3 pcs', 'images/products/lemon.webp', 'Groceries-mart');
        $this->createProduct($meat->id, 'Chicken Breast', 'Fresh boneless chicken breast.', 5.00, '1 kg', 'images/products/Chicken_Breast.png', 'Groceries-mart');
        $this->createProduct($meat->id, 'Roast Chicken', 'Whole seasoned roast chicken.', 6.50, '1 pc', 'images/products/Chicken.png', 'Groceries-mart');
        $this->createProduct($seafood->id, 'Shrimp', 'Peeled shrimp for soups and stir-fries.', 8.00, '1 kg', 'images/products/Prawns.png', 'Groceries-mart');
        $this->createProduct($seafood->id, 'Tinned Squid', 'Squid packed in a small tin.', 3.50, 'tin', 'images/products/Squid.png', 'Groceries-mart');
        $this->createProduct($dairy->id, 'Plain Yogurt', 'Plain dairy yogurt. Keep chilled.', 1.50, '400 g', 'images/products/Yogurt.png', 'Groceries-mart');
        $this->createProduct($rice->id, 'Instant Noodles', 'Instant noodles with seasoning.', 1.00, 'pack', 'images/products/Noodles.png', 'Groceries-mart');
        $this->createProduct($rice->id, 'Rice Noodles', 'Dried flat rice noodles.', 2.00, '500 g', 'images/products/Rice_Noodles.png', 'Groceries-mart');
        $this->createProduct($beverages->id, 'Drinking Water', 'Bottled drinking water.', 0.50, '500 ml', 'images/products/water.webp', 'Groceries-mart');
        $this->createProduct($condiments->id, 'Fish Sauce', 'Salty fish sauce for dipping and cooking.', 2.00, 'bottle', 'images/products/Fish_Sauce.png', 'Groceries-mart');
        $this->createProduct($condiments->id, 'Soy Sauce', 'Dark soy sauce for marinades and stir-fries.', 1.80, 'bottle', 'images/products/Soy_Sauce.png', 'Groceries-mart');
        $this->createProduct($condiments->id, 'Salt', 'Fine table salt.', 0.80, 'pack', 'images/products/Salt.png', 'Groceries-mart');
        $this->createProduct($condiments->id, 'Sugar', 'Granulated white sugar.', 1.20, '1 kg', 'images/products/Sugar.png', 'Groceries-mart');
        $this->createProduct($condiments->id, 'Cooking Oil', 'Neutral oil for everyday cooking.', 3.20, '1 L', 'images/products/cooking-oil.webp', 'Groceries-mart');
        $this->createProduct($condiments->id, 'Honey', 'Golden honey for teas and toast.', 4.00, 'jar', 'images/products/honey-jar.webp', 'Groceries-mart');
        $this->createProduct($vegetables->id, 'Red Onions', 'Red onions for pickling and salads.', 1.50, '1 kg', 'images/products/red-onions.webp', 'Groceries-mart');
        $this->createProduct($vegetables->id, 'Green Bell Peppers', 'Mild green peppers.', 2.50, '500 g', 'images/products/green-bell-pepper.webp', 'Groceries-mart');
        $this->createProduct($condiments->id, 'Sliced Bread', 'A sliced loaf for sandwiches.', 2.00, 'loaf', 'images/products/Bread.png', 'Groceries-mart');
    }

    private function createProduct($categoryId, $name, $description, $price, $unit, $image, $brand)
    {
        $product = Product::create([
            'category_id' => $categoryId,
            'product_name' => $name,
            'description' => $description,
            'price' => $price,
            'unit' => $unit,
            'image' => $image,
            'brand' => $brand,
            'status' => 'active',
        ]);

        Inventory::create([
            'product_id' => $product->id,
            'qty_in_stock' => 40,
            'reorder_level' => 10,
            'last_updated' => now(),
        ]);
    }
}
