<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CarrierController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => 'success',
            'data' => Carrier::latest('id')->paginate(20),
        ], 200);
    }

    public function store(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['status' => 'error', 'message' => 'Forbidden'], 403);
        }

        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255|unique:carriers,name',
                'code' => 'required|string|max:10|unique:carriers,code',
            ]);

            $carrier = Carrier::create($validated);

            return response()->json([
                'status' => 'success',
                'message' => 'Carrier created successfully',
                'data' => $carrier,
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
