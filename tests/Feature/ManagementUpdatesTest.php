<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagementUpdatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_contacts_can_be_edited_and_unused_contacts_can_be_deleted(): void
    {
        $this->actingAs(User::factory()->create());
        $contacts = [
            'customers' => Customer::create(['code' => 'KH01', 'name' => 'Khách hàng cũ']),
            'suppliers' => Supplier::create(['code' => 'NCC01', 'name' => 'Nhà cung cấp cũ']),
        ];

        foreach ($contacts as $resource => $contact) {
            $this->get(route($resource.'.edit', $contact))->assertOk()->assertSee($contact->name);
            $this->patch(route($resource.'.update', $contact), ['name' => 'Tên đã sửa'])
                ->assertRedirect(route($resource.'.index'))->assertSessionHasNoErrors();
            $this->assertSame('Tên đã sửa', $contact->fresh()->name);
            $this->delete(route($resource.'.destroy', $contact))->assertSessionHasNoErrors();
            $this->assertModelMissing($contact);
        }
    }

    public function test_renaming_catalog_entries_updates_products_and_referenced_entries_cannot_be_deleted(): void
    {
        $this->actingAs(User::factory()->create());
        $brand = Brand::create(['name' => 'Thương hiệu cũ']);
        $category = Category::create(['name' => 'Điện thoại']);
        $product = Product::create([
            'code' => 'P01', 'name' => 'Điện thoại 128 GB', 'category' => $category->name, 'brand' => $brand->name,
        ]);

        $this->patch(route('brands.update', $brand), ['name' => 'Thương hiệu mới'])->assertSessionHasNoErrors();
        $this->patch(route('categories.update', $category), ['name' => 'Điện thoại di động'])->assertSessionHasNoErrors();
        $this->assertSame('Thương hiệu mới', $product->fresh()->brand);
        $this->assertSame('Điện thoại di động', $product->fresh()->category);
        $this->assertTrue($product->fresh()->requiresImei());
        $this->delete(route('brands.destroy', $brand))->assertSessionHasErrors('brand');
        $this->delete(route('categories.destroy', $category))->assertSessionHasErrors('category');
    }
}
