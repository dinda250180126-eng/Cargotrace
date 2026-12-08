<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LocationController extends Controller
{
    public function index(Request $request)
    {
        $query = Location::query();

        if ($search = trim((string) $request->input('search'))) {
            $like = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $query->where(function ($q) use ($search, $like) {
                $q->where('name', $like, "%{$search}%")
                    ->orWhere('country_code', $like, "%{$search}%");
            });
        }

        return response()->json([
            'status' => 'success',
            'data' => $query->paginate(20),
        ], 200);
    }

    public function store(Request $request)
    {
        if ($request->user()->role === 'customer') {
            return response()->json(['status' => 'error', 'message' => 'Forbidden'], 403);
        }

        try {
            $validated = $request->validate([
                'name' => 'required|string|unique:locations,name',
                'country_code' => 'required|string|max:10',
                'latitude' => 'nullable|numeric|between:-90,90',
                'longitude' => 'nullable|numeric|between:-180,180',
            ]);

            $validated['country_code'] = strtoupper($validated['country_code']);
            $location = Location::create($validated);

            return response()->json([
                'status' => 'success',
                'message' => 'Location created successfully',
                'data' => $location,
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        }
    }
}
