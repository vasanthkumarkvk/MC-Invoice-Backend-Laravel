<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InvoicePrefix;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InvoicePrefixController extends Controller
{
    private function getCompanyId(Request $request)
    {
        return $request->user()->company_id;
    }

    // List all prefixes for the company
    public function index(Request $request)
    {
        $prefixes = InvoicePrefix::where('company_id', $this->getCompanyId($request))
            ->orderBy('is_default', 'desc')
            ->orderBy('prefix')
            ->get();
        return response()->json($prefixes);
    }

    // Add a new custom prefix (max 3 total)
    public function store(Request $request)
    {
        $companyId = $this->getCompanyId($request);

        $count = InvoicePrefix::where('company_id', $companyId)->count();
        if ($count >= 3) {
            return response()->json(['message' => 'Maximum 3 prefixes allowed per company'], 422);
        }

        $validated = $request->validate([
            'prefix' => [
                'required',
                'string',
                'max:10',
                'regex:/^[A-Za-z0-9]+$/',
                Rule::unique('invoice_prefixes')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
        ]);

        $prefix = InvoicePrefix::create([
            'company_id' => $companyId,
            'prefix' => strtoupper($validated['prefix']),
            'is_default' => false,
        ]);

        return response()->json(['message' => 'Prefix added', 'prefix' => $prefix], 201);
    }

    // Update a custom prefix (cannot edit default)
    public function update(Request $request, $id)
    {
        $companyId = $this->getCompanyId($request);
        $prefix = InvoicePrefix::where('company_id', $companyId)->findOrFail($id);

        if ($prefix->is_default) {
            return response()->json(['message' => 'Cannot edit the default prefix'], 422);
        }

        $validated = $request->validate([
            'prefix' => [
                'required',
                'string',
                'max:10',
                'regex:/^[A-Za-z0-9]+$/',
                Rule::unique('invoice_prefixes')->where(fn($q) => $q->where('company_id', $companyId))->ignore($prefix->id),
            ],
        ]);

        $prefix->update(['prefix' => strtoupper($validated['prefix'])]);
        return response()->json(['message' => 'Prefix updated', 'prefix' => $prefix]);
    }

    // Delete a custom prefix (cannot delete default)
    public function destroy(Request $request, $id)
    {
        $companyId = $this->getCompanyId($request);
        $prefix = InvoicePrefix::where('company_id', $companyId)->findOrFail($id);

        if ($prefix->is_default) {
            return response()->json(['message' => 'Cannot delete the default prefix'], 422);
        }

        $prefix->delete();
        return response()->json(['message' => 'Prefix deleted']);
    }
}