<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PurchaseItem;
use App\Models\InvoicePrefix;



class QuotationController extends Controller
{
    private function getCompanyId(Request $request)
    {
        return $request->user()->company_id;
    }

    private function generateQuotationNumber($companyId)
    {
        $last = Quotation::where('company_id', $companyId)->orderBy('id', 'desc')->first();
        $nextId = $last ? $last->id + 1 : 1;
        return 'QT-' . str_pad($nextId, 6, '0', STR_PAD_LEFT);
    }

    // List all quotations
    public function index(Request $request)
    {
        $quotations = Quotation::where('company_id', $this->getCompanyId($request))
            ->with(['customer:id,name,mobile', 'creator:id,name,role'])
            ->orderBy('id', 'desc')
            ->get();
        return response()->json($quotations);
    }

    // Create new quotation
    public function store(Request $request)
    {
        $companyId = $this->getCompanyId($request);

        $validated = $request->validate([
            'customer_id'       => 'required|exists:customers,id',
            'quotation_date'    => 'required|date',
            'validity_date'     => 'nullable|date|after_or_equal:quotation_date',
            'reference'         => 'nullable|string|max:255',
            'status'            => 'sometimes|in:draft,sent,accepted,rejected,expired,converted',
            'subtotal'          => 'required|numeric|min:0',
            'gst_amount'        => 'required|numeric|min:0',
            'discount_amount'   => 'nullable|numeric|min:0',
            'adjustment_amount' => 'nullable|numeric',
            'round_off'         => 'boolean',
            'notes'             => 'nullable|string',
            'terms'             => 'nullable|string',
            'items'             => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.product_name' => 'required|string|max:255',
            'items.*.hsn_sac_code' => 'nullable|string|max:50',
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.unit'       => 'nullable|string|max:50',
            'items.*.price'      => 'required|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.gst_rate'   => 'nullable|numeric|min:0|max:100',
        ]);

        // Calculate totals
        $subtotal = $validated['subtotal'];
        $gst = $validated['gst_amount'];
        $discount = $validated['discount_amount'] ?? 0;
        $adjustment = $validated['adjustment_amount'] ?? 0;
        $total = $subtotal + $gst - $discount + $adjustment;

        if ($validated['round_off'] ?? false) {
            $total = round($total);
        }

        DB::beginTransaction();
        try {
            $quotation = Quotation::create([
                'company_id'       => $companyId,
                'user_id'          => $request->user()->id,
                'customer_id'      => $validated['customer_id'],
                'quotation_number' => $this->generateQuotationNumber($companyId),
                'quotation_date'   => $validated['quotation_date'],
                'validity_date'    => $validated['validity_date'] ?? null,
                'reference'        => $validated['reference'] ?? null,
                'status'           => $validated['status'] ?? 'draft',
                'subtotal'         => $subtotal,
                'gst_amount'       => $gst,
                'discount_amount'  => $discount,
                'adjustment_amount'=> $adjustment,
                'total_amount'     => $total,
                'round_off'        => $validated['round_off'] ?? false,
                'notes'            => $validated['notes'] ?? null,
                'terms'            => $validated['terms'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                $amount = $item['quantity'] * $item['price'] * (1 - ($item['discount_percent'] ?? 0) / 100);

                QuotationItem::create([
                    'quotation_id'    => $quotation->id,
                    'product_id'      => $item['product_id'] ?? null,
                    'product_name'    => $item['product_name'],
                    'hsn_sac_code'    => $item['hsn_sac_code'] ?? null,
                    'quantity'        => $item['quantity'],
                    'unit'            => $item['unit'] ?? null,
                    'price'           => $item['price'],
                    'discount_percent'=> $item['discount_percent'] ?? 0,
                    'gst_rate'        => $item['gst_rate'] ?? 0,
                    'amount'          => $amount,
                ]);
            }

            DB::commit();
            return response()->json($quotation->load('items', 'customer', 'creator'), 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Quotation creation failed', 'error' => $e->getMessage()], 500);
        }
    }

    // Show single quotation
    public function show(Request $request, $id)
    {
        $quotation = Quotation::where('company_id', $this->getCompanyId($request))
            ->with(['customer', 'items', 'creator:id,name,role'])
            ->findOrFail($id);
        return response()->json($quotation);
    }

    // Update quotation (only draft)
    public function update(Request $request, $id)
    {
        $companyId = $this->getCompanyId($request);
        $quotation = Quotation::where('company_id', $companyId)->findOrFail($id);

        if ($quotation->status !== 'draft') {
            return response()->json(['message' => 'Only draft quotations can be edited'], 422);
        }

        $validated = $request->validate([
            'customer_id'       => 'sometimes|exists:customers,id',
            'quotation_date'    => 'sometimes|date',
            'validity_date'     => 'nullable|date|after_or_equal:quotation_date',
            'reference'         => 'nullable|string|max:255',
            'status'            => 'sometimes|in:draft,sent,accepted,rejected,expired,converted',
            'subtotal'          => 'sometimes|numeric|min:0',
            'gst_amount'        => 'sometimes|numeric|min:0',
            'discount_amount'   => 'nullable|numeric|min:0',
            'adjustment_amount' => 'nullable|numeric',
            'round_off'         => 'boolean',
            'notes'             => 'nullable|string',
            'terms'             => 'nullable|string',
            'items'             => 'sometimes|array',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.product_name' => 'required_with:items|string|max:255',
            'items.*.hsn_sac_code' => 'nullable|string|max:50',
            'items.*.quantity'   => 'required_with:items|integer|min:1',
            'items.*.unit'       => 'nullable|string|max:50',
            'items.*.price'      => 'required_with:items|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.gst_rate'   => 'nullable|numeric|min:0|max:100',
        ]);

        DB::beginTransaction();
        try {
            $quotation->update($validated);

            if (isset($validated['items'])) {
                $quotation->items()->delete();
                foreach ($validated['items'] as $item) {
                    $amount = $item['quantity'] * $item['price'] * (1 - ($item['discount_percent'] ?? 0) / 100);
                    $quotation->items()->create([
                        'product_id'      => $item['product_id'] ?? null,
                        'product_name'    => $item['product_name'],
                        'hsn_sac_code'    => $item['hsn_sac_code'] ?? null,
                        'quantity'        => $item['quantity'],
                        'unit'            => $item['unit'] ?? null,
                        'price'           => $item['price'],
                        'discount_percent'=> $item['discount_percent'] ?? 0,
                        'gst_rate'        => $item['gst_rate'] ?? 0,
                        'amount'          => $amount,
                    ]);
                }
            }

            DB::commit();
            return response()->json($quotation->load('items', 'customer', 'creator'));
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Update failed', 'error' => $e->getMessage()], 500);
        }
    }

public function getProformas(Request $request)
{
    $companyId = $this->getCompanyId($request);

  $proformas = Quotation::where('company_id', $companyId)
    ->where('is_proforma', true)
    ->whereIn('status', ['draft', 'sent', 'accepted']) // add this line if needed
    ->with(['customer', 'creator'])
    ->orderBy('id', 'desc')
    ->get();

    return response()->json($proformas);
}
    // Convert existing quotation to proforma (just set is_proforma = 1)
public function convertToProforma(Request $request, $id)
{
    $companyId = $this->getCompanyId($request);
    
    $quotation = Quotation::where('company_id', $companyId)
        ->whereIn('status', ['draft', 'sent', 'accepted']) // only valid statuses to convert
        ->findOrFail($id);
    
    // If already proforma, skip or return error
    if ($quotation->is_proforma) {
        return response()->json(['message' => 'Quotation is already a proforma'], 422);
    }
    
    $quotation->is_proforma = true;
    $quotation->save();
    
    return response()->json([
        'message' => 'Quotation converted to proforma successfully',
    ]);
}

// Get all proforma quotations



    // Delete quotation (only draft)
    public function destroy(Request $request, $id)
    {
        $quotation = Quotation::where('company_id', $this->getCompanyId($request))
            ->where('status', 'draft')
            ->findOrFail($id);
        $quotation->items()->delete();
        $quotation->delete();
        return response()->json(['message' => 'Quotation deleted']);
    }

    // Change quotation status
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:sent,accepted,rejected,expired,converted'
        ]);

        $quotation = Quotation::where('company_id', $this->getCompanyId($request))
            ->findOrFail($id);
        $quotation->status = $request->status;
        $quotation->save();

        return response()->json(['message' => "Quotation status updated to {$request->status}"]);
    }

    // Convert quotation to invoice



public function convertToInvoice(Request $request, $id)
{
    $companyId = $this->getCompanyId($request);

    // Load quotation with items
    $quotation = Quotation::with('items')
        ->where('company_id', $companyId)
        ->where('status', 'accepted')
        ->findOrFail($id);

    // --- 1. Check stock only for physical products (type = 'product') ---
    foreach ($quotation->items as $item) {
        if ($item->product_id) {
            $product = Product::find($item->product_id);
            if (!$product) {
                return response()->json([
                    'message' => "Product '{$item->product_name}' not found"
                ], 422);
            }

            // Skip stock check if it's a service
            if ($product->type === 'service') {
                continue;
            }

            // Get available stock from purchase_items (FIFO)
            $availableStock = PurchaseItem::where('product_id', $item->product_id)
                ->where('remaining_quantity', '>', 0)
                ->sum('remaining_quantity');

            if ($availableStock < $item->quantity) {
                return response()->json([
                    'message' => "Insufficient stock for '{$item->product_name}'. Available: {$availableStock}, Required: {$item->quantity}. Please purchase more stock first."
                ], 422);
            }
        }
    }

    // --- 2. Get invoice prefix ---
    $prefix = $request->input('prefix');
    if (!$prefix) {
        $defaultPrefix = InvoicePrefix::where('company_id', $companyId)->first();
        if (!$defaultPrefix) {
            return response()->json(['message' => 'No invoice prefix configured for this company'], 422);
        }
        $prefix = $defaultPrefix->prefix;
    } else {
        $valid = InvoicePrefix::where('company_id', $companyId)->where('prefix', $prefix)->exists();
        if (!$valid) {
            return response()->json(['message' => 'Invalid invoice prefix'], 422);
        }
    }

    DB::beginTransaction();
    try {
        // --- 3. Create invoice ---
        $subtotal = $quotation->subtotal;
        $gst = $quotation->gst_amount;
        $discount = $quotation->discount_amount ?? 0;
        $adjustment = $quotation->adjustment_amount ?? 0;
        $total = $subtotal + $gst - $discount + $adjustment;
        if ($quotation->round_off) $total = round($total);

        $lastInvoice = Invoice::where('company_id', $companyId)->orderBy('id', 'desc')->first();
        $nextId = $lastInvoice ? $lastInvoice->id + 1 : 1;
        $invoiceNumber = $prefix . '-' . str_pad($nextId, 6, '0', STR_PAD_LEFT);

        $invoice = Invoice::create([
            'company_id'       => $companyId,
            'user_id'          => $request->user()->id,
            'customer_id'      => $quotation->customer_id,
            'invoice_number'   => $invoiceNumber,
            'invoice_date'     => now()->toDateString(),
            'due_date'         => $quotation->validity_date ?? now()->addDays(15),
            'status'           => 'draft',
            'type'             => 'regular',
            'subtotal'         => $subtotal,
            'gst_amount'       => $gst,
            'discount_amount'  => $discount,
            'adjustment_amount'=> $adjustment,
            'total_amount'     => $total,
            'round_off'        => $quotation->round_off,
            'notes'            => $quotation->notes,
            'terms_conditions' => $quotation->terms,
        ]);

        // --- 4. Copy items and reduce stock ONLY for physical products ---
        foreach ($quotation->items as $quoteItem) {
            if ($quoteItem->product_id) {
                $product = Product::find($quoteItem->product_id);
                $isService = ($product && $product->type === 'service');

                if (!$isService) {
                    // Consume stock using FIFO
                    $costPrice = $this->consumeFifoStock($quoteItem->product_id, $quoteItem->quantity);
                    $product->opening_stock -= $quoteItem->quantity;
                    $product->save();
                } else {
                    $costPrice = 0; // services have no cost price
                }

                $productName = $product->name;
                $hsn = $product->hsn_sac_code;
                $unit = $product->unit;
            } else {
                $costPrice = 0;
                $productName = $quoteItem->product_name;
                $hsn = $quoteItem->hsn_sac_code;
                $unit = $quoteItem->unit;
            }

            $amount = $quoteItem->quantity * $quoteItem->price * (1 - ($quoteItem->discount_percent ?? 0) / 100);

            InvoiceItem::create([
                'invoice_id'      => $invoice->id,
                'product_id'      => $quoteItem->product_id,
                'product_name'    => $productName,
                'hsn_sac_code'    => $hsn,
                'quantity'        => $quoteItem->quantity,
                'unit'            => $unit,
                'price'           => $quoteItem->price,
                'cost_price'      => $costPrice,
                'discount_percent'=> $quoteItem->discount_percent ?? 0,
                'gst_rate'        => $quoteItem->gst_rate ?? 0,
                'amount'          => $amount,
            ]);
        }

        // --- 5. Mark quotation as converted ---
        $quotation->status = 'converted';
        $quotation->save();

        DB::commit();

        return response()->json([
            'message' => 'Quotation converted to invoice successfully',
            'invoice_id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number
        ], 201);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'message' => 'Conversion failed',
            'error' => $e->getMessage()
        ], 500);
    }
}

// Add this helper method inside QuotationController (copy from InvoiceController)
private function consumeFifoStock($productId, $quantity)
{
    $batches = PurchaseItem::where('product_id', $productId)
        ->where('remaining_quantity', '>', 0)
        ->orderBy('purchase_date', 'asc')
        ->get();
    if ($batches->isEmpty()) {
        throw new \Exception("No stock available for product ID {$productId}");
    }
    $totalCost = 0;
    $remainingToTake = $quantity;
    foreach ($batches as $batch) {
        if ($remainingToTake <= 0) break;
        $take = min($batch->remaining_quantity, $remainingToTake);
        $totalCost += $take * $batch->cost_price;
        $batch->remaining_quantity -= $take;
        $batch->save();
        $remainingToTake -= $take;
    }
    if ($remainingToTake > 0) {
        throw new \Exception("Insufficient stock for product ID {$productId}");
    }
    return $totalCost / $quantity;
}

    // Check quotation number uniqueness
    public function checkQuotationNumber(Request $request)
    {
        $request->validate(['quotation_number' => 'required|string']);

        $exists = Quotation::where('company_id', $this->getCompanyId($request))
            ->where('quotation_number', $request->quotation_number)
            ->exists();

        return response()->json([
            'quotation_number' => $request->quotation_number,
            'available' => !$exists,
        ]);
    }
}