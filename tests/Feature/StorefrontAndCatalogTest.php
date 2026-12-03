<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\ElectronicsCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StorefrontAndCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ElectronicsCatalogSeeder::class);
    }

    public function test_homepage_renders_seeded_electronics_catalog(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->has('categories', 8)
                ->has('brands', 8)
                ->has('featuredProducts')
                ->has('flashSale.items', 4)
                ->has('vouchers', 3));
    }

    public function test_catalog_supports_search_category_brand_and_price_filters(): void
    {
        $this->get('/products?q=MacBook&category=laptop-ultrabook')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Catalog/Index')
                ->has('products.data', 1)
                ->where('products.data.0.slug', 'macbook-pro-14-m4-pro'));
    }

    public function test_product_detail_renders_variants_specs_reviews_and_questions(): void
    {
        $this->get('/products/macbook-pro-14-m4-pro')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Catalog/Show')
                ->where('product.slug', 'macbook-pro-14-m4-pro')
                ->has('product.variants', 2)
                ->has('product.spec_groups')
                ->has('product.reviews', 1)
                ->has('product.questions', 1));
    }

    public function test_compare_page_displays_side_by_side_spec_matrix(): void
    {
        $laptop1 = Product::where('slug', 'macbook-pro-14-m4-pro')->firstOrFail();
        $laptop2 = Product::where('slug', 'asus-rog-zephyrus-g16-oled')->firstOrFail();

        $this->post(route('compare.toggle', $laptop1))->assertRedirect();
        $this->post(route('compare.toggle', $laptop2))->assertRedirect();

        $this->get(route('compare.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Catalog/Compare')
                ->has('products', 2)
                ->has('specMatrix'));
    }
}
