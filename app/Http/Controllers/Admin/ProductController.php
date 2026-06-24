<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\PurchaseItem;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    private function getCompanyId(Request $request)
    {
        return $request->user()->company_id;
    }

    public function index(Request $request)
    {
        $products = Product::where('company_id', $this->getCompanyId($request))
            ->orderBy('name')
            ->get();
        return response()->json($products);
    }

    public function store(Request $request)
    {
        $companyId = $this->getCompanyId($request);

        $validated = $request->validate([
            'type'             => 'required|in:product,service',
            'name'             => 'required|string|max:255',
            'sku'              => [
                'nullable', 'string', 'max:100',
                Rule::unique('products')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'hsn_sac_code'     => 'nullable|string|max:50',
            'category'         => 'nullable|string|max:100',
            'selling_price'    => 'nullable|numeric|min:0',
            'purchase_price'   => 'nullable|numeric|min:0',
            'unit'             => 'nullable|string|max:50',
            'gst_rate'         => 'nullable|numeric|min:0|max:100',
            'low_stock_alert'  => 'nullable|integer|min:0',
            'description'      => 'nullable|string',
            'image'            => 'nullable|string|max:255',

            // Initial purchase data (optional)
            'initial_quantity' => 'nullable|integer|min:1',
            'initial_cost'     => 'required_with:initial_quantity|numeric|min:0',
            'vendor_id'        => 'nullable|exists:vendors,id',
            'purchase_date'    => 'nullable|date',
        ]);

        $validated['company_id'] = $companyId;
        $validated['opening_stock'] = 0; // will be set by purchase
        $validated['selling_price'] = $validated['selling_price'] ?? 0;
        $validated['purchase_price'] = $validated['purchase_price'] ?? 0;
        $validated['gst_rate'] = $validated['gst_rate'] ?? 0;

        DB::beginTransaction();
        try {
            $product = Product::create($validated);

            if ($request->filled('initial_quantity')) {
                $quantity = $request->initial_quantity;
                $cost = $request->initial_cost;
                $purchaseDate = $request->purchase_date ?? now()->toDateString();

                PurchaseItem::create([
                    'company_id'        => $companyId,
                    'product_id'        => $product->id,
                    'vendor_id'         => $request->vendor_id,
                    'quantity'          => $quantity,
                    'remaining_quantity'=> $quantity,
                    'cost_price'        => $cost,
                    'purchase_date'     => $purchaseDate,
                ]);

                $product->opening_stock = $quantity;
                $product->purchase_price = $cost;
                $product->save();
            }

            DB::commit();

            // Return simple success message (like VendorController)
            return response()->json([
                'message' => 'Product created successfully',
                'product_id' => $product->id
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Product creation failed', 'error' => $e->getMessage()], 500);
        }
    }

    public function show(Request $request, $id)
    {
        $product = Product::where('company_id', $this->getCompanyId($request))
            ->with('purchaseItems')
            ->findOrFail($id);
        return response()->json($product);
    }

    public function update(Request $request, $id)
    {
        $companyId = $this->getCompanyId($request);
        $product = Product::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'type'             => 'sometimes|in:product,service',
            'name'             => 'sometimes|string|max:255',
            'sku'              => [
                'nullable', 'string', 'max:100',
                Rule::unique('products')->where(fn($q) => $q->where('company_id', $companyId))->ignore($product->id),
            ],
            'hsn_sac_code'     => 'nullable|string|max:50',
            'category'         => 'nullable|string|max:100',
            'selling_price'    => 'nullable|numeric|min:0',
            'purchase_price'   => 'nullable|numeric|min:0',
            'unit'             => 'nullable|string|max:50',
            'gst_rate'         => 'nullable|numeric|min:0|max:100',
            'low_stock_alert'  => 'nullable|integer|min:0',
            'description'      => 'nullable|string',
            'image'            => 'nullable|string|max:255',
        ]);

        $product->update($validated);
        return response()->json($product);
    }

    public function destroy(Request $request, $id)
    {
        $product = Product::where('company_id', $this->getCompanyId($request))
            ->findOrFail($id);

        if ($product->purchaseItems()->exists()) {
            return response()->json([
                'message' => 'Cannot delete product because it has purchase history (stock exists).'
            ], 422);
        }

        $product->delete();
        return response()->json(['message' => 'Product/Service deleted']);
    }

    public function checkUnique(Request $request)
    {
        $request->validate([
            'field'      => 'required|in:name,sku,hsn_sac_code',
            'value'      => 'required|string',
            'product_id' => 'nullable|integer|exists:products,id',
        ]);

        $companyId = $this->getCompanyId($request);
        $query = Product::where('company_id', $companyId)
                        ->where($request->field, $request->value);

        if ($request->filled('product_id')) {
            $query->where('id', '!=', $request->product_id);
        }

        $exists = $query->exists();

        return response()->json([
            'field'     => $request->field,
            'value'     => $request->value,
            'available' => !$exists,
        ]);
    }
}