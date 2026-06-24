<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\PurchaseItem;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller
{
    private function getCompanyId(Request $request)
    {
        return $request->user()->company_id;
    }

    private function generateInvoiceNumber($companyId, $prefix)
    {
        $last = Invoice::where('company_id', $companyId)->orderBy('id', 'desc')->first();
        $nextId = $last ? $last->id + 1 : 1;
        return $prefix . '-' . str_pad($nextId, 6, '0', STR_PAD_LEFT);
    }

    private function generatePaymentNumber($companyId)
    {
        $last = Payment::where('company_id', $companyId)->orderBy('id', 'desc')->first();
        $nextId = $last ? $last->id + 1 : 1;
        return 'PAY-' . str_pad($nextId, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Consume stock using FIFO, returns average cost and consumed batches.
     * Only for products (type = 'product').
     */
    private function consumeFifoStock($productId, $quantity)
    {
        $batches = PurchaseItem::where('product_id', $productId)
            ->where('remaining_quantity', '>', 0)
            ->orderBy('purchase_date', 'asc')
            ->get();
        if ($batches->isEmpty()) {
            throw new \Exception("No stock available for product ID {$productId}");
        }
        $consumed = [];
        $remainingToTake = $quantity;
        $totalCost = 0;
        foreach ($batches as $batch) {
            if ($remainingToTake <= 0) break;
            $take = min($batch->remaining_quantity, $remainingToTake);
            $consumed[$batch->id] = $take;
            $totalCost += $take * $batch->cost_price;
            $batch->remaining_quantity -= $take;
            $batch->save();
            $remainingToTake -= $take;
        }
        if ($remainingToTake > 0) {
            throw new \Exception("Insufficient stock for product ID {$productId}");
        }
        return [
            'average_cost' => $totalCost / $quantity,
            'consumed_batches' => $consumed
        ];
    }

    /**
     * Restore stock for an invoice item (used when quantity decreased or item deleted).
     * Works only for products (type = 'product').
     * Restores to the exact purchase batches (newest first) and updates product.opening_stock.
     */
    private function restoreStockForInvoiceItem($invoiceItem, $quantityToRestore = null)
    {
        // Only for product items (not services)
        if (!$invoiceItem->product_id) return;
        $product = Product::find($invoiceItem->product_id);
        if (!$product || $product->type !== 'product') return;

        $quantity = $quantityToRestore ?? $invoiceItem->quantity;

        // Get pivot records ordered by newest first (reverse of consumption)
        $pivots = DB::table('invoice_item_purchase_item')
            ->where('invoice_item_id', $invoiceItem->id)
            ->orderBy('id', 'desc')
            ->get();

        // Fallback if no pivot records (should not happen for products)
        if ($pivots->isEmpty()) {
            $product->opening_stock += $quantity;
            $product->save();
            return;
        }

        $remainingToRestore = $quantity;
        foreach ($pivots as $pivot) {
            if ($remainingToRestore <= 0) break;
            $restoreQty = min($pivot->quantity, $remainingToRestore);
            // Restore purchase batch
            PurchaseItem::where('id', $pivot->purchase_item_id)->increment('remaining_quantity', $restoreQty);
            // Restore product opening stock
            $product->opening_stock += $restoreQty;
            // Update or delete pivot row
            if ($restoreQty == $pivot->quantity) {
                DB::table('invoice_item_purchase_item')->where('id', $pivot->id)->delete();
            } else {
                DB::table('invoice_item_purchase_item')
                    ->where('id', $pivot->id)
                    ->decrement('quantity', $restoreQty);
            }
            $remainingToRestore -= $restoreQty;
        }
        $product->save();

        // If any quantity still not restored (should not happen)
        if ($remainingToRestore > 0) {
            $product->opening_stock += $remainingToRestore;
            $product->save();
        }
    }

    // -------------------------------------------------------------------------
    // API Methods
    // -------------------------------------------------------------------------

    public function index(Request $request)
    {
        $invoices = Invoice::where('company_id', $this->getCompanyId($request))
            ->with(['customer:id,name,mobile', 'items.product', 'creator:id,name,role', 'payments'])
            ->orderBy('id', 'desc')
            ->get();
        return response()->json($invoices);
    }

    public function store(Request $request)
    {
        $companyId = $this->getCompanyId($request);

        $validated = $request->validate([
            'prefix' => [
                'required',
                'string',
                'max:10',
                Rule::exists('invoice_prefixes', 'prefix')->where('company_id', $companyId)
            ],
            'customer_id'        => 'required|exists:customers,id',
            'invoice_date'       => 'required|date',
            'due_date'           => 'nullable|date|after_or_equal:invoice_date',
            'status'             => 'sometimes|in:draft,sent,paid,overdue,cancelled',
            'type'               => 'sometimes|in:regular,credit_note,debit_note',
            'subtotal'           => 'required|numeric|min:0',
            'gst_amount'         => 'required|numeric|min:0',
            'discount_amount'    => 'nullable|numeric|min:0',
            'adjustment_amount'  => 'nullable|numeric',
            'round_off'          => 'boolean',
            'tds_applicable'     => 'boolean',
            'tds_rate'           => 'nullable|numeric|min:0|max:100',
            'tcs_applicable'     => 'boolean',
            'tcs_rate'           => 'nullable|numeric|min:0|max:100',
            'rcm_applicable'     => 'boolean',
            'notes'              => 'nullable|string',
            'terms_conditions'   => 'nullable|string',
            'attachment'         => 'nullable|string|max:255',
            'items'              => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.price'      => 'required|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.gst_rate'   => 'nullable|numeric|min:0|max:100',
            'initial_payment'    => 'nullable|array',
            'initial_payment.amount' => 'required_with:initial_payment|numeric|min:0.01',
            'initial_payment.payment_method' => 'nullable|string|max:50',
            'initial_payment.reference_no' => 'nullable|string|max:100',
            'initial_payment.notes' => 'nullable|string',
        ]);

        $subtotal = $validated['subtotal'];
        $gst = $validated['gst_amount'];
        $discount = $validated['discount_amount'] ?? 0;
        $adjustment = $validated['adjustment_amount'] ?? 0;
        $total = $subtotal + $gst - $discount + $adjustment;
        if ($validated['round_off'] ?? false) $total = round($total);

        $tdsAmount = 0;
        if (($validated['tds_applicable'] ?? false) && isset($validated['tds_rate'])) {
            $tdsAmount = round($total * $validated['tds_rate'] / 100, 2);
            $total -= $tdsAmount;
        }
        $tcsAmount = 0;
        if (($validated['tcs_applicable'] ?? false) && isset($validated['tcs_rate'])) {
            $tcsAmount = round($total * $validated['tcs_rate'] / 100, 2);
            $total += $tcsAmount;
        }

        DB::beginTransaction();
        try {
            $invoice = Invoice::create([
                'company_id'       => $companyId,
                'user_id'          => $request->user()->id,
                'customer_id'      => $validated['customer_id'],
                'invoice_number'   => $this->generateInvoiceNumber($companyId, $validated['prefix']),
                'invoice_date'     => $validated['invoice_date'],
                'due_date'         => $validated['due_date'] ?? null,
                'status'           => $validated['status'] ?? 'draft',
                'type'             => $validated['type'] ?? 'regular',
                'subtotal'         => $subtotal,
                'gst_amount'       => $gst,
                'discount_amount'  => $discount,
                'adjustment_amount'=> $adjustment,
                'total_amount'     => $total,
                'round_off'        => $validated['round_off'] ?? false,
                'tds_applicable'   => $validated['tds_applicable'] ?? false,
                'tds_rate'         => $validated['tds_rate'] ?? null,
                'tds_amount'       => $tdsAmount,
                'tcs_applicable'   => $validated['tcs_applicable'] ?? false,
                'tcs_rate'         => $validated['tcs_rate'] ?? null,
                'tcs_amount'       => $tcsAmount,
                'rcm_applicable'   => $validated['rcm_applicable'] ?? false,
                'notes'            => $validated['notes'] ?? null,
                'terms_conditions' => $validated['terms_conditions'] ?? null,
                'attachment'       => $validated['attachment'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                $product = Product::find($item['product_id']);
                if (!$product) {
                    throw new \Exception("Product not found for ID {$item['product_id']}");
                }

                $discountPercent = $item['discount_percent'] ?? 0;
                $gstRate = $item['gst_rate'] ?? 0;
                $amount = $item['quantity'] * $item['price'] * (1 - $discountPercent / 100);

                // Default for services
                $costPrice = 0;

                if ($product->type === 'product') {
                    // Stock product: consume FIFO
                    $consumption = $this->consumeFifoStock($item['product_id'], $item['quantity']);
                    $costPrice = $consumption['average_cost'];
                    $product->opening_stock -= $item['quantity'];
                    $product->save();

                    $invoiceItem = InvoiceItem::create([
                        'invoice_id'      => $invoice->id,
                        'product_id'      => $item['product_id'],
                        'product_name'    => $product->name,
                        'hsn_sac_code'    => $product->hsn_sac_code,
                        'quantity'        => $item['quantity'],
                        'unit'            => $product->unit,
                        'price'           => $item['price'],
                        'cost_price'      => $costPrice,
                        'discount_percent'=> $discountPercent,
                        'gst_rate'        => $gstRate,
                        'amount'          => $amount,
                    ]);

                    // Store pivot records for stock products
                    foreach ($consumption['consumed_batches'] as $purchaseItemId => $qty) {
                        DB::table('invoice_item_purchase_item')->insert([
                            'invoice_item_id' => $invoiceItem->id,
                            'purchase_item_id' => $purchaseItemId,
                            'quantity' => $qty,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                } else {
                    // Service item: no stock logic
                    $invoiceItem = InvoiceItem::create([
                        'invoice_id'      => $invoice->id,
                        'product_id'      => $item['product_id'],
                        'product_name'    => $product->name,
                        'hsn_sac_code'    => $product->hsn_sac_code,
                        'quantity'        => $item['quantity'],
                        'unit'            => $product->unit,
                        'price'           => $item['price'],
                        'cost_price'      => 0,
                        'discount_percent'=> $discountPercent,
                        'gst_rate'        => $gstRate,
                        'amount'          => $amount,
                    ]);
                    // No pivot entries for services
                }
            }

            if ($request->has('initial_payment') && !empty($request->initial_payment['amount'])) {
                $paymentAmount = $request->initial_payment['amount'];
                $paymentType = ($paymentAmount >= $total) ? 'full' : 'partial';
                Payment::create([
                    'company_id'     => $companyId,
                    'invoice_id'     => $invoice->id,
                    'customer_id'    => $validated['customer_id'],
                    'user_id'        => $request->user()->id,
                    'payment_number' => $this->generatePaymentNumber($companyId),
                    'payment_date'   => now()->toDateString(),
                    'amount'         => $paymentAmount,
                    'type'           => $paymentType,
                    'payment_method' => $request->initial_payment['payment_method'] ?? null,
                    'reference_no'   => $request->initial_payment['reference_no'] ?? null,
                    'notes'          => $request->initial_payment['notes'] ?? null,
                ]);
                if ($paymentType === 'full') {
                    $invoice->status = 'paid';
                    $invoice->save();
                }
            }

            DB::commit();
            return response()->json([
                'message' => 'Invoice created successfully',
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Invoice creation failed', 'error' => $e->getMessage()], 500);
        }
    }

    public function show(Request $request, $id)
    {
        $invoice = Invoice::where('company_id', $this->getCompanyId($request))
            ->with(['customer', 'items.product', 'creator:id,name,role', 'payments'])
            ->findOrFail($id);
        return response()->json($invoice);
    }

    public function update(Request $request, $id)
    {
        $companyId = $this->getCompanyId($request);
        $invoice = Invoice::where('company_id', $companyId)->findOrFail($id);
        if ($invoice->status !== 'draft') {
            return response()->json(['message' => 'Only draft invoices can be edited'], 422);
        }

        if ($request->has('items')) {
            $validated = $request->validate([
                'items' => 'required|array',
                'items.*.id' => 'sometimes|exists:invoice_items,id',
                'items.*.product_id' => 'required|exists:products,id',
                'items.*.quantity' => 'required|integer|min:1',
                'items.*.price' => 'required|numeric|min:0',
                'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
                'items.*.gst_rate' => 'nullable|numeric|min:0|max:100',
            ]);

            DB::beginTransaction();
            try {
                $existingItems = $invoice->items()->get()->keyBy('id');
                $newItemIds = collect($validated['items'])->pluck('id')->filter();

                // 1. Delete removed items and restore their stock (only for products)
                foreach ($existingItems as $existingItem) {
                    if (!$newItemIds->contains($existingItem->id)) {
                        $product = $existingItem->product;
                        if ($product && $product->type === 'product') {
                            $this->restoreStockForInvoiceItem($existingItem);
                        }
                        $existingItem->delete();
                    }
                }

                // 2. Process each item from request
                foreach ($validated['items'] as $itemData) {
                    $product = Product::find($itemData['product_id']);
                    if (!$product) {
                        throw new \Exception("Product not found for ID {$itemData['product_id']}");
                    }

                    $quantity = $itemData['quantity'];
                    $price = $itemData['price'];
                    $discountPercent = $itemData['discount_percent'] ?? 0;
                    $gstRate = $itemData['gst_rate'] ?? 0;
                    $amount = $quantity * $price * (1 - $discountPercent / 100);

                    if (isset($itemData['id']) && $existingItems->has($itemData['id'])) {
                        // Update existing item
                        $oldItem = $existingItems[$itemData['id']];

                        // For stock products, handle stock changes
                        if ($product->type === 'product') {
                            // If product changed or quantity changed, adjust stock
                            if ($oldItem->product_id != $product->id) {
                                // Product changed: restore old product's stock
                                $oldProduct = $oldItem->product;
                                if ($oldProduct && $oldProduct->type === 'product') {
                                    $this->restoreStockForInvoiceItem($oldItem);
                                }
                                // Consume new product's stock
                                $consumption = $this->consumeFifoStock($product->id, $quantity);
                                $costPrice = $consumption['average_cost'];
                                $product->opening_stock -= $quantity;
                                $product->save();
                                // Replace pivot records
                                DB::table('invoice_item_purchase_item')->where('invoice_item_id', $oldItem->id)->delete();
                                foreach ($consumption['consumed_batches'] as $purchaseItemId => $qty) {
                                    DB::table('invoice_item_purchase_item')->insert([
                                        'invoice_item_id' => $oldItem->id,
                                        'purchase_item_id' => $purchaseItemId,
                                        'quantity' => $qty,
                                        'created_at' => now(),
                                        'updated_at' => now(),
                                    ]);
                                }
                            } else {
                                // Same product: handle quantity change
                                $quantityDiff = $quantity - $oldItem->quantity;
                                if ($quantityDiff != 0) {
                                    if ($quantityDiff > 0) {
                                        // Need more stock
                                        $consumption = $this->consumeFifoStock($product->id, $quantityDiff);
                                        $product->opening_stock -= $quantityDiff;
                                        $product->save();
                                        // Append new pivot records
                                        foreach ($consumption['consumed_batches'] as $purchaseItemId => $qty) {
                                            DB::table('invoice_item_purchase_item')->insert([
                                                'invoice_item_id' => $oldItem->id,
                                                'purchase_item_id' => $purchaseItemId,
                                                'quantity' => $qty,
                                                'created_at' => now(),
                                                'updated_at' => now(),
                                            ]);
                                        }
                                    } else {
                                        // Return stock (decrease quantity)
                                        $this->restoreStockForInvoiceItem($oldItem, abs($quantityDiff));
                                    }
                                    $costPrice = $oldItem->cost_price; // keep original average cost
                                } else {
                                    $costPrice = $oldItem->cost_price;
                                }
                            }
                        } else {
                            // Service: no stock changes
                            $costPrice = 0;
                        }

                        // Update the item record
                        $oldItem->update([
                            'product_id' => $product->id,
                            'product_name' => $product->name,
                            'hsn_sac_code' => $product->hsn_sac_code,
                            'quantity' => $quantity,
                            'unit' => $product->unit,
                            'price' => $price,
                            'cost_price' => $costPrice,
                            'discount_percent' => $discountPercent,
                            'gst_rate' => $gstRate,
                            'amount' => $amount,
                        ]);
                    } else {
                        // New item: create with appropriate stock handling
                        $costPrice = 0;
                        if ($product->type === 'product') {
                            $consumption = $this->consumeFifoStock($product->id, $quantity);
                            $costPrice = $consumption['average_cost'];
                            $product->opening_stock -= $quantity;
                            $product->save();
                            $newItem = $invoice->items()->create([
                                'product_id' => $product->id,
                                'product_name' => $product->name,
                                'hsn_sac_code' => $product->hsn_sac_code,
                                'quantity' => $quantity,
                                'unit' => $product->unit,
                                'price' => $price,
                                'cost_price' => $costPrice,
                                'discount_percent' => $discountPercent,
                                'gst_rate' => $gstRate,
                                'amount' => $amount,
                            ]);
                            foreach ($consumption['consumed_batches'] as $purchaseItemId => $qty) {
                                DB::table('invoice_item_purchase_item')->insert([
                                    'invoice_item_id' => $newItem->id,
                                    'purchase_item_id' => $purchaseItemId,
                                    'quantity' => $qty,
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                            }
                        } else {
                            // Service item
                            $newItem = $invoice->items()->create([
                                'product_id' => $product->id,
                                'product_name' => $product->name,
                                'hsn_sac_code' => $product->hsn_sac_code,
                                'quantity' => $quantity,
                                'unit' => $product->unit,
                                'price' => $price,
                                'cost_price' => 0,
                                'discount_percent' => $discountPercent,
                                'gst_rate' => $gstRate,
                                'amount' => $amount,
                            ]);
                        }
                    }
                }

                // Recalculate totals
                $newSubtotal = $invoice->items()->sum(DB::raw('quantity * price * (1 - discount_percent/100)'));
                $newGst = $invoice->items()->sum(DB::raw('(quantity * price * (1 - discount_percent/100)) * (gst_rate/100)'));
                $newTotal = $newSubtotal + $newGst;

                $invoice->subtotal = $newSubtotal;
                $invoice->gst_amount = $newGst;
                $invoice->total_amount = $newTotal;
                $invoice->save();

                DB::commit();
                return response()->json($invoice->load('items.product', 'customer', 'creator', 'payments'));
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['message' => 'Update failed', 'error' => $e->getMessage()], 500);
            }
        }

        // If no items, only update header fields
        $validated = $request->validate([
            'customer_id'        => 'sometimes|exists:customers,id',
            'invoice_date'       => 'sometimes|date',
            'due_date'           => 'nullable|date|after_or_equal:invoice_date',
            'status'             => 'sometimes|in:draft,sent,paid,overdue,cancelled',
            'type'               => 'sometimes|in:regular,credit_note,debit_note',
            'subtotal'           => 'sometimes|numeric|min:0',
            'gst_amount'         => 'sometimes|numeric|min:0',
            'discount_amount'    => 'nullable|numeric|min:0',
            'adjustment_amount'  => 'nullable|numeric',
            'round_off'          => 'boolean',
            'tds_applicable'     => 'boolean',
            'tds_rate'           => 'nullable|numeric|min:0|max:100',
            'tcs_applicable'     => 'boolean',
            'tcs_rate'           => 'nullable|numeric|min:0|max:100',
            'rcm_applicable'     => 'boolean',
            'notes'              => 'nullable|string',
            'terms_conditions'   => 'nullable|string',
            'attachment'         => 'nullable|string|max:255',
        ]);
        $invoice->update($validated);
        return response()->json($invoice->load('items.product', 'customer', 'creator', 'payments'));
    }

    public function destroy(Request $request, $id)
    {
        $invoice = Invoice::where('company_id', $this->getCompanyId($request))
            ->where('status', 'draft')
            ->findOrFail($id);

        DB::beginTransaction();
        try {
            foreach ($invoice->items as $item) {
                $product = $item->product;
                if ($product && $product->type === 'product') {
                    $this->restoreStockForInvoiceItem($item);
                }
                $item->delete();
            }
            $invoice->delete();
            DB::commit();
            return response()->json(['message' => 'Invoice deleted and stock restored (batch‑level)']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Deletion failed', 'error' => $e->getMessage()], 500);
        }
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate(['status' => 'required|in:sent,paid,overdue,cancelled']);
        $invoice = Invoice::where('company_id', $this->getCompanyId($request))->findOrFail($id);
        $invoice->status = $request->status;
        $invoice->save();
        return response()->json(['message' => "Invoice status updated to {$request->status}"]);
    }

    public function checkInvoiceNumber(Request $request)
    {
        $request->validate([
            'prefix' => 'required|string|max:10',
        ]);

        $companyId = $this->getCompanyId($request);
        $lastInvoice = Invoice::where('company_id', $companyId)
            ->where('invoice_number', 'like', $request->prefix . '-%')
            ->orderBy('id', 'desc')
            ->first();

        if ($lastInvoice) {
            $lastNumber = intval(substr($lastInvoice->invoice_number, strlen($request->prefix) + 1));
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        $suggested = $request->prefix . '-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);

        return response()->json([
            'suggested_number' => $suggested,
            'prefix' => $request->prefix,
        ]);
    }
}