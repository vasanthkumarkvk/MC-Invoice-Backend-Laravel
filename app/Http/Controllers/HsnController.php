<?php

namespace App\Http\Controllers;

use App\Models\HsnMaster;
use Illuminate\Http\Request;

class HsnController extends Controller
{
    /**
     * Search HSN by code (partial or full)
     * GET /api/hsn/search?q=5
     */
    public function search(Request $request)
    {
        $query = $request->input('q');

        if (!$query) {
            return response()->json([
                'status' => false,
                'message' => 'Please provide a search query (q parameter)'
            ], 400);
        }

        // First, try exact match on hsn_code
        $exactMatch = HsnMaster::where('hsn_code', $query)->first();

        if ($exactMatch) {
            return response()->json([
                'status' => true,
                'type' => 'exact',
                'data' => $exactMatch
            ]);
        }

        // If no exact match, do partial search (contains)
        $partialMatches = HsnMaster::where('hsn_code', 'LIKE', "%{$query}%")
            ->limit(50) // limit to avoid huge response
            ->get();

        if ($partialMatches->count() > 0) {
            return response()->json([
                'status' => true,
                'type' => 'partial',
                'count' => $partialMatches->count(),
                'data' => $partialMatches
            ]);
        }

        return response()->json([
            'status' => false,
            'message' => 'No HSN codes found matching your query'
        ], 404);
    }
}