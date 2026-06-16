<?php

namespace App\Http\Controllers;

use App\Models\ParkirLocation;
use App\Http\Requests\StoreLocationRequest;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    /**
     * Display a listing of the locations (web view).
     */
    public function index()
    {
        $locations = ParkirLocation::withCount('transactions')->get();
        return view('pages.location.index', compact('locations'));
    }

    /**
     * Show the form for creating a new location.
     */
    public function create()
    {
        return view('pages.location.create');
    }

    /**
     * Store a newly created location.
     */
    public function store(StoreLocationRequest $request)
    {
        $validated = $request->validated();

        $data = [
            'location_name' => $validated['location_name'],
            'max_motorcycle' => $validated['max_motorcycle'],
            'max_car' => $validated['max_car'],
            'max_other' => $validated['max_other'],
            'available_motorcycle' => $validated['max_motorcycle'],
            'available_car' => $validated['max_car'],
            'available_other' => $validated['max_other'],
        ];

        $location = ParkirLocation::create($data);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Lokasi berhasil ditambahkan.', 'data' => $location], 201);
        }

        return redirect()->route('location.index')->with('success', 'New Location was successfully saved!');
    }

    /**
     * Display the specified location (JSON).
     */
    public function show($id)
    {
        $location = ParkirLocation::find($id);

        if (!$location) {
            return response()->json(['success' => false, 'message' => 'Lokasi tidak ditemukan.'], 404);
        }

        return response()->json(['success' => true, 'data' => $location]);
    }

    /**
     * Show the form for editing the specified location.
     */
    public function edit($id)
    {
        $location = ParkirLocation::find($id);

        if (!$location) {
            return redirect()->route('location.index')->with('error', 'Location not found.');
        }

        return view('pages.location.edit', compact('location'));
    }

    /**
     * Update the specified location.
     */
    public function update(StoreLocationRequest $request, $id)
    {
        $location = ParkirLocation::find($id);

        if (!$location) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Lokasi tidak ditemukan.'], 404);
            }
            return redirect()->route('location.index')->with('error', 'Lokasi tidak ditemukan.');
        }

        $validated = $request->validated();

        $location->fill([
            'location_name' => $validated['location_name'],
            'max_motorcycle' => $validated['max_motorcycle'],
            'max_car' => $validated['max_car'],
            'max_other' => $validated['max_other'],
        ]);

        $location->recalculateAvailability();
        $location->save();

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Lokasi berhasil diperbarui.', 'data' => $location]);
        }

        return redirect()->route('location.index')->with('success', 'Location was successfully updated!');
    }

    /**
     * Remove the specified location.
     */
    public function destroy(Request $request, $id)
    {
        $location = ParkirLocation::find($id);

        if (!$location) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Lokasi tidak ditemukan.'], 404);
            }
            return redirect()->route('location.index')->with('error', 'Lokasi tidak ditemukan.');
        }

        $locationName = $location->location_name;
        $location->delete();

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Lokasi berhasil dihapus.']);
        }

        return redirect()->route('location.index')->with('success', 'Location was successfully deleted!');
    }
}
