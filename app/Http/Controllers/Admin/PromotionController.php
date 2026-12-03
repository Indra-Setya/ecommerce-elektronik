<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DiscountType;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\FlashSale;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PromotionController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Promotions/Index', [
            'vouchers' => Voucher::latest()->get(),
            'flashSales' => FlashSale::with('items.variant.product:id,name')->latest()->get(),
            'categories' => Category::orderBy('sort_order')->get(),
            'brands' => Brand::orderBy('name')->get(),
        ]);
    }

    public function storeVoucher(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:vouchers,code'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'discount_type' => ['required', Rule::enum(DiscountType::class)],
            'discount_value' => ['required', 'integer', 'min:1'],
            'max_discount_amount' => ['nullable', 'integer', 'min:1000'],
            'min_purchase_amount' => ['required', 'integer', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'days_valid' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        Voucher::create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => $validated['name'],
            'description' => $validated['description'],
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'max_discount_amount' => $validated['max_discount_amount'],
            'min_purchase_amount' => $validated['min_purchase_amount'],
            'usage_limit' => $validated['usage_limit'],
            'per_user_limit' => 3,
            'starts_at' => now(),
            'ends_at' => now()->addDays((int) $validated['days_valid']),
            'is_active' => true,
        ]);

        return back()->with('success', "Voucher {$validated['code']} berhasil diterbitkan.");
    }

    public function toggleVoucher(Voucher $voucher): RedirectResponse
    {
        $voucher->update(['is_active' => ! $voucher->is_active]);

        return back()->with('info', "Status voucher {$voucher->code} diperbarui.");
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'icon' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:300'],
        ]);

        Category::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.strtolower(Str::random(3)),
            'icon' => $validated['icon'],
            'description' => $validated['description'],
            'sort_order' => Category::count() + 1,
            'is_active' => true,
        ]);

        return back()->with('success', "Kategori {$validated['name']} berhasil dibuat.");
    }

    public function storeBrand(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:80'],
            'warranty_support_info' => ['nullable', 'string', 'max:255'],
        ]);

        Brand::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.strtolower(Str::random(3)),
            'country' => $validated['country'],
            'warranty_support_info' => $validated['warranty_support_info'],
            'is_official' => true,
            'is_active' => true,
        ]);

        return back()->with('success', "Merek {$validated['name']} berhasil ditambahkan.");
    }
}
