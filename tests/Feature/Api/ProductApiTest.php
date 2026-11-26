<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_get_products_list(): void
    {
        $category = Category::create(['name' => 'Elektronik', 'slug' => 'elektronik']);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Headphone Bass',
            'slug' => 'headphone-bass',
            'sku' => 'HP-001',
            'price' => 150000,
            'stock' => 10,
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/v1/products');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'slug', 'sku', 'price', 'stock', 'is_active', 'category']
                ]
            ]);
    }

    public function test_can_filter_and_sort_products(): void
    {
        $category = Category::create(['name' => 'Elektronik', 'slug' => 'elektronik']);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Mouse Gaming',
            'slug' => 'mouse-gaming',
            'sku' => 'MG-001',
            'price' => 100000,
            'stock' => 5,
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/v1/products?ready=1&sort=price_asc');

        $response->assertStatus(200)
            ->assertJsonPath('data.0.name', 'Mouse Gaming');
    }
}