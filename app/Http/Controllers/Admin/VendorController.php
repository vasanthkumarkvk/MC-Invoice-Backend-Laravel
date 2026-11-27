<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Http; 

class VendorController extends Controller
{
    private function getCompanyId(Request $request)
    {
        return $request->user()->company_id;
    }

    public function index(Request $request)
    {
        $vendors = Vendor::where('company_id', $this->getCompanyId($request))
            ->orderBy('name')
            ->get();
        return response()->json($vendors);
    }

    public function store(Request $request)
    {
        $companyId = $this->getCompanyId($request);

        $validated = $request->validate([
            'type'             => 'nullable|in:own,third_party',
            'name'             => 'required|string|max:255',
            'mobile'           => [
                'nullable', 'string', 'max:20',
                Rule::unique('vendors')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'email'            => [
                'nullable', 'email', 'max:255',
                Rule::unique('vendors')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'gstin'            => [
                'nullable', 'string', 'max:15',
                Rule::unique('vendors')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'address'          => 'nullable|string',
            'bank_name'        => 'nullable|string|max:255',
            'account_number'   => 'nullable|string|max:50',
            'ifsc_code'        => 'nullable|string|max:20',
            'branch'           => 'nullable|string|max:100',
            'upi_id'           => 'nullable|string|max:100',
        ]);

        $validated['type'] = $validated['type'] ?? 'third_party';
        $validated['company_id'] = $companyId;

        $vendor = Vendor::create($validated);

        return response()->json([
            'message' => 'Vendor created successfully',
            'vendor_id' => $vendor->id
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $vendor = Vendor::where('company_id', $this->getCompanyId($request))
            ->findOrFail($id);
        return response()->json($vendor);
    }

    public function update(Request $request, $id)
    {
        $companyId = $this->getCompanyId($request);
        $vendor = Vendor::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'type'             => 'nullable|in:own,third_party',
            'name'             => 'sometimes|string|max:255',
            'mobile'           => [
                'nullable', 'string', 'max:20',
                Rule::unique('vendors')->where(fn($q) => $q->where('company_id', $companyId))->ignore($vendor->id),
            ],
            'email'            => [
                'nullable', 'email', 'max:255',
                Rule::unique('vendors')->where(fn($q) => $q->where('company_id', $companyId))->ignore($vendor->id),
            ],
            'gstin'            => [
                'nullable', 'string', 'max:15',
                Rule::unique('vendors')->where(fn($q) => $q->where('company_id', $companyId))->ignore($vendor->id),
            ],
            'address'          => 'nullable|string',
            'bank_name'        => 'nullable|string|max:255',
            'account_number'   => 'nullable|string|max:50',
            'ifsc_code'        => 'nullable|string|max:20',
            'branch'           => 'nullable|string|max:100',
            'upi_id'           => 'nullable|string|max:100',
        ]);

        $vendor->update($validated);
        return response()->json($vendor);
    }

    public function destroy(Request $request, $id)
    {
        $vendor = Vendor::where('company_id', $this->getCompanyId($request))
            ->findOrFail($id);

        if ($vendor->purchaseItems()->exists()) {
            return response()->json(['message' => 'Cannot delete vendor because it has purchase history.'], 422);
        }

        $vendor->delete();
        return response()->json(['message' => 'Vendor deleted']);
    }

    public function checkUnique(Request $request)
    {
        $request->validate([
            'field'      => 'required|in:mobile,email,gstin',
            'value'      => 'required|string',
            'vendor_id'  => 'nullable|integer|exists:vendors,id',
        ]);

        $companyId = $this->getCompanyId($request);
        $query = Vendor::where('company_id', $companyId)
                        ->where($request->field, $request->value);

        if ($request->filled('vendor_id')) {
            $query->where('id', '!=', $request->vendor_id);
        }

        $exists = $query->exists();

        return response()->json([
            'field'     => $request->field,
            'value'     => $request->value,
            'available' => !$exists,
        ]);
    }

    // 🚨 PUDHU GST VERIFY FUNCTION (gstinapi.in)
    public function verifyGstin(Request $request)
    {
        $request->validate([
            'gstin' => 'required|string|size:15'
        ]);

        $gstin = $request->gstin;
        $apiKey = env('GSTIN_API_KEY'); // .env file la podunga

        try {
            $response = Http::withHeaders([
                'x-api-key' => $apiKey,
                'Accept' => 'application/json'
            ])->get("https://www.gstinapi.in/v1/gstin/{$gstin}");

            if ($response->successful()) {
                $data = $response->json();
                
                // Unnecessary data ellam remove panni, thevaana details mattum anuppurom
                return response()->json([
                    'status' => true,
                    'data' => [
                        'legal_name' => $data['data']['legal_name'] ?? null,
                        'trade_name' => $data['data']['trade_name'] ?? null,
                        'address' => $data['data']['address'] ?? null,
                        'status' => $data['data']['status'] ?? null,
                        'gstin' => $data['data']['gstin'] ?? null,
                    ]
                ]);
            }

            return response()->json([
                'status' => false, 
                'message' => 'Invalid GSTIN or API Error',
                'api_error' => $response->json()
            ], 400);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false, 
                'message' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }
}