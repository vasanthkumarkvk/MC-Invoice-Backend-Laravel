<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    private function getCompanyId(Request $request)
    {
        return $request->user()->company_id;
    }

    // List customers
    public function index(Request $request)
    {
        $customers = Customer::where('company_id', $this->getCompanyId($request))
            ->orderBy('name')
            ->get();
        return response()->json($customers);
    }

    // Store a new customer with uniqueness checks (per company)
    public function store(Request $request)
    {
        $companyId = $this->getCompanyId($request);

        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'mobile'          => [
                'nullable', 'string', 'max:20',
                Rule::unique('customers')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'email'           => [
                'nullable', 'email', 'max:255',
                Rule::unique('customers')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'gstin'           => [
                'nullable', 'string', 'max:15',
                Rule::unique('customers')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'pan'             => [
                'nullable', 'string', 'max:10',
                Rule::unique('customers')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'billing_address' => 'nullable|string',
            'city'            => 'nullable|string|max:100',
            'state'           => 'nullable|string|max:100',
            'pincode'         => 'nullable|string|max:20',
            'opening_balance' => 'nullable|numeric',
            'profile_image'   => 'nullable|string|max:255',
            'price_list'      => 'nullable|string|max:100',
            'debit_limit'     => 'nullable|numeric',
            'tags'            => 'nullable|string',
            'notes'           => 'nullable|string',
            'cc_emails'       => 'nullable|string',
            'default_due_days'=> 'nullable|integer',
            'bank_name'       => 'nullable|string|max:255',
            'account_number'  => 'nullable|string|max:50',
            'ifsc_code'       => 'nullable|string|max:20',
            'branch'          => 'nullable|string|max:100',
            'upi_id'          => 'nullable|string|max:100',
        ]);

        $validated['company_id'] = $companyId;
        $validated['opening_balance'] = $validated['opening_balance'] ?? 0;

        $customer = Customer::create($validated);

        return response()->json($customer, 201);
    }

    // Show single customer
    public function show(Request $request, $id)
    {
        $customer = Customer::where('company_id', $this->getCompanyId($request))
            ->findOrFail($id);
        return response()->json($customer);
    }

    // Update customer (ignores its own record for uniqueness)
    public function update(Request $request, $id)
    {
        $companyId = $this->getCompanyId($request);
        $customer = Customer::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'name'            => 'sometimes|string|max:255',
            'mobile'          => [
                'nullable', 'string', 'max:20',
                Rule::unique('customers')->where(fn($q) => $q->where('company_id', $companyId))->ignore($customer->id),
            ],
            'email'           => [
                'nullable', 'email', 'max:255',
                Rule::unique('customers')->where(fn($q) => $q->where('company_id', $companyId))->ignore($customer->id),
            ],
            'gstin'           => [
                'nullable', 'string', 'max:15',
                Rule::unique('customers')->where(fn($q) => $q->where('company_id', $companyId))->ignore($customer->id),
            ],
            'pan'             => [
                'nullable', 'string', 'max:10',
                Rule::unique('customers')->where(fn($q) => $q->where('company_id', $companyId))->ignore($customer->id),
            ],
            // Same other fields as store...
            'billing_address' => 'nullable|string',
            'city'            => 'nullable|string|max:100',
            'state'           => 'nullable|string|max:100',
            'pincode'         => 'nullable|string|max:20',
            'opening_balance' => 'nullable|numeric',
            'profile_image'   => 'nullable|string|max:255',
            'price_list'      => 'nullable|string|max:100',
            'debit_limit'     => 'nullable|numeric',
            'tags'            => 'nullable|string',
            'notes'           => 'nullable|string',
            'cc_emails'       => 'nullable|string',
            'default_due_days'=> 'nullable|integer',
            'bank_name'       => 'nullable|string|max:255',
            'account_number'  => 'nullable|string|max:50',
            'ifsc_code'       => 'nullable|string|max:20',
            'branch'          => 'nullable|string|max:100',
            'upi_id'          => 'nullable|string|max:100',
        ]);

        $customer->update($validated);
        return response()->json($customer);
    }

    // Delete customer
    public function destroy(Request $request, $id)
    {
        $customer = Customer::where('company_id', $this->getCompanyId($request))
            ->findOrFail($id);
        $customer->delete();
        return response()->json(['message' => 'Customer deleted']);
    }

    // Live check for uniqueness (mobile, email, gstin, pan) – company‑scoped
    public function checkUnique(Request $request)
    {
        $request->validate([
            'field'       => 'required|in:mobile,email,gstin,pan',
            'value'       => 'required|string',
            'customer_id' => 'nullable|integer|exists:customers,id'
        ]);

        $companyId = $this->getCompanyId($request);
        $query = Customer::where('company_id', $companyId)
                         ->where($request->field, $request->value);

        if ($request->filled('customer_id')) {
            $query->where('id', '!=', $request->customer_id);
        }

        $exists = $query->exists();

        return response()->json([
            'field'     => $request->field,
            'value'     => $request->value,
            'available' => !$exists,
        ]);
    }
}