<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\CarrierController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\UserController;
use App\Models\Shipment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Mengarahkan halaman utama (/) langsung ke halaman login bawaan Laravel (Auth)
Route::get('/', function () {
    return redirect()->route('login');
});

// Halaman Lacak Resi Publik (tanpa harus login) & pengalih bahasa ID/EN
Route::get('/track', [ShipmentController::class, 'publicTrack'])->name('track.public');
Route::get('/lang/{locale}', function (string $locale) {
    if (in_array($locale, ['id', 'en'], true)) {
        session(['locale' => $locale]);
    }

    return redirect()->back();
})->name('lang.switch');

// RUTE DASHBOARD SUDAH DIPERBARUI UNTUK MENGIRIM DATA STATISTIK & GRAFIK
Route::get('/dashboard', function () {
    $query = Shipment::query();
    if (Auth::user()->role === 'customer') {
        $query->where('customer_id', Auth::id());
    }

    $totalShipments = (clone $query)->count();
    $recentShipments = (clone $query)->with(['origin', 'destination'])->latest()->take(5)->get();
    $statusBreakdown = (clone $query)->select('status', DB::raw('count(*) as count'))
        ->groupBy('status')
        ->pluck('count', 'status');

    return view('dashboard', compact('recentShipments', 'statusBreakdown', 'totalShipments'));
})->middleware(['auth', 'verified'])->name('dashboard');

// Semua rute di dalam grup ini WAJIB login terlebih dahulu
Route::middleware('auth')->group(function () {
    // Profile Routes (Bawaan auth)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/track-shipment', [ShipmentController::class, 'track'])->name('shipments.track');

    // Modul Shipments
    Route::get('/shipments/{shipment}/edit', [ShipmentController::class, 'edit'])->name('shipments.edit');
    Route::put('/shipments/{shipment}', [ShipmentController::class, 'update'])->name('shipments.update');
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/shipments/create', [ShipmentController::class, 'create'])->name('shipments.create');
    Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store');
    Route::post('/shipments/{shipment}/tracking', [ShipmentController::class, 'addTrackingEvent'])->name('shipments.tracking.store');
    Route::post('/shipments/{shipment}/exceptions', [ShipmentController::class, 'storeException'])->name('shipments.exceptions.store');
    Route::patch('/exceptions/{exception}', [ShipmentController::class, 'updateException'])->name('exceptions.update');

    // Rute Detail dan Hapus
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show');
    Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])->name('shipments.destroy');

    // Modul Carriers (Ekspedisi Kargo)
    Route::get('/carriers', [CarrierController::class, 'index'])->name('carriers.index');
    Route::post('/carriers', [CarrierController::class, 'store'])->name('carriers.store');
    Route::put('/carriers/{carrier}', [CarrierController::class, 'update'])->name('carriers.update');
    Route::delete('/carriers/{carrier}', [CarrierController::class, 'destroy'])->name('carriers.destroy');

    // Modul Locations (Lokasi Bandara)
    Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
    Route::get('/locations/create', [LocationController::class, 'create'])->name('locations.create');
    Route::post('/locations', [LocationController::class, 'store'])->name('locations.store');
    Route::put('/locations/{location}', [LocationController::class, 'update'])->name('locations.update');
    Route::delete('/locations/{location}', [LocationController::class, 'destroy'])->name('locations.destroy');

    // Modul Manajemen User (Administrator)
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    // Modul Audit Log (CCTV Admin)
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit_logs.index');
});

require __DIR__.'/auth.php';
