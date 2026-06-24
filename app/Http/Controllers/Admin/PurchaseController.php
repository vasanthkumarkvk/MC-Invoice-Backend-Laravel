<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PurchaseItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    private function getCompanyId(Request $request)
    {
        return $request->user()->company_id;
    }

    // List all purchase batches (with product and vendor)
    public function index(Request $request)
    {
        $purchases = PurchaseItem::where('company_id', $this->getCompanyId($request))
            ->with(['product:id,name,sku', 'vendor:id,name'])
            ->orderBy('purchase_date', 'desc')
            ->get();
        return response()->json($purchases);
    }

    // Add new purchase batch (stock in)
    public function store(Request $request)
    {
        $companyId = $this->getCompanyId($request);

        $validated = $request->validate([
            'product_id'    => 'required|exists:products,id',
            'quantity'      => 'required|integer|min:1',
            'cost_price'    => 'required|numeric|min:0',
            'purchase_date' => 'nullable|date',
            'vendor_id'     => 'nullable|exists:vendors,id',
        ]);

        $product = Product::where('company_id', $companyId)->findOrFail($validated['product_id']);

        DB::beginTransaction();
        try {
            $purchase = PurchaseItem::create([
                'company_id'        => $companyId,
                'product_id'        => $validated['product_id'],
                'vendor_id'         => $validated['vendor_id'] ?? null,
                'quantity'          => $validated['quantity'],
                'remaining_quantity'=> $validated['quantity'],
                'cost_price'        => $validated['cost_price'],
                'purchase_date'     => $validated['purchase_date'] ?? now()->toDateString(),
            ]);

            // Update product stock and latest cost
            $product->opening_stock += $validated['quantity'];
            $product->purchase_price = $validated['cost_price'];
            $product->save();

            DB::commit();
            return response()->json([
                'message' => 'Stock added successfully',
                'purchase_id' => $purchase->id
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to add stock', 'error' => $e->getMessage()], 500);
        }
    }

    // Show a single purchase batch
    public function show(Request $request, $id)
    {
        $purchase = PurchaseItem::where('company_id', $this->getCompanyId($request))
            ->with(['product', 'vendor'])
            ->findOrFail($id);
        return response()->json($purchase);
    }

    // Update purchase batch (only if fully unused – remaining == quantity)
    public function update(Request $request, $id)
    {
        $companyId = $this->getCompanyId($request);
        $purchase = PurchaseItem::where('company_id', $companyId)->findOrFail($id);

        // Check if any stock consumed
        if ($purchase->remaining_quantity != $purchase->quantity) {
            return response()->json([
                'message' => 'Cannot edit this batch because some stock has already been sold.'
            ], 422);
        }

        $validated = $request->validate([
            'quantity'      => 'sometimes|integer|min:1',
            'cost_price'    => 'sometimes|numeric|min:0',
            'purchase_date' => 'nullable|date',
            'vendor_id'     => 'nullable|exists:vendors,id',
        ]);

        DB::beginTransaction();
        try {
            $oldQuantity = $purchase->quantity;
            $oldCost = $purchase->cost_price;

            // Update batch
            $purchase->update($validated);

            // Adjust product stock
            $product = Product::where('company_id', $companyId)->findOrFail($purchase->product_id);
            // Subtract old quantity, add new quantity
            $product->opening_stock = $product->opening_stock - $oldQuantity + ($validated['quantity'] ?? $oldQuantity);
            // Update latest cost if changed
            if (isset($validated['cost_price'])) {
                $product->purchase_price = $validated['cost_price'];
            }
            $product->save();

            // If quantity changed, adjust remaining_quantity accordingly
            if (isset($validated['quantity'])) {
                $purchase->remaining_quantity = $validated['quantity'];
                $purchase->save();
            }

            DB::commit();
            return response()->json(['message' => 'Purchase batch updated successfully', 'purchase' => $purchase]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Update failed', 'error' => $e->getMessage()], 500);
        }
    }

    // Delete purchase batch (only if fully unused)
    public function destroy(Request $request, $id)
    {
        $companyId = $this->getCompanyId($request);
        $purchase = PurchaseItem::where('company_id', $companyId)->findOrFail($id);

        if ($purchase->remaining_quantity != $purchase->quantity) {
            return response()->json([
                'message' => 'Cannot delete this batch because some stock has already been sold (partial consumption).'
            ], 422);
        }

        DB::beginTransaction();
        try {
            $product = Product::where('company_id', $companyId)->findOrFail($purchase->product_id);
            $product->opening_stock -= $purchase->quantity;
            $product->save();

            $purchase->delete();

            DB::commit();
            return response()->json(['message' => 'Purchase batch deleted successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Deletion failed', 'error' => $e->getMessage()], 500);
        }
    }
}