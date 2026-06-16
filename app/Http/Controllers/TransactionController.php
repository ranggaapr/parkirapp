<?php

namespace App\Http\Controllers;

use App\Models\ParkirLocation;
use App\Models\ParkirTransaction;
use App\Models\ParkirVehicleType;
use App\Http\Requests\EnterVehicleRequest;
use App\Http\Requests\ExitVehicleRequest;
use Illuminate\Http\Request;
use Carbon\Carbon;

class TransactionController extends Controller
{
    /**
     * Display the transaction page with active parking list.
     */
    public function index()
    {
        $locations    = ParkirLocation::all();
        $vehicleTypes = ParkirVehicleType::all();

        $activeTransactions = ParkirTransaction::with(['location', 'vehicleType'])
            ->whereNull('keluar')
            ->orderByDesc('masuk')
            ->get();

        $allTransactions = ParkirTransaction::with(['location', 'vehicleType'])
            ->orderByDesc('masuk')
            ->get();

        return view('pages.parking.transaction', compact('locations', 'vehicleTypes', 'activeTransactions', 'allTransactions'));
    }

    public function enter(EnterVehicleRequest $request)
    {
        $validated = $request->validated();

        $location    = ParkirLocation::findOrFail($validated['id_lokasi']);
        $vehicleType = ParkirVehicleType::findOrFail($validated['id_jenis']);

        $vehicleKey = in_array($vehicleType->jenis, ['motor', 'motorcycle']) ? 'motorcycle' : ($vehicleType->jenis === 'car' ? 'car' : 'other');
        $availableColumn = 'available_' . ($vehicleKey === 'other' ? 'other' : $vehicleKey);

        if ($location->{$availableColumn} <= 0) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Kapasitas parkir untuk ' . ucfirst($vehicleType->jenis) . ' di lokasi ini sudah penuh!');
        }

        $ticketNumber = Carbon::now()->format('YmdHis') . $vehicleType->id;

        $jenisLabels = ['motor' => 'Motor', 'motorcycle' => 'Motor', 'car' => 'Mobil', 'other' => 'Lainnya'];
        $pdfData = [
            'ticket_number' => $ticketNumber,
            'no_tiket' => $ticketNumber,
            'tanggal' => Carbon::now()->format('Y-m-d H:i:s'),
            'location_name' => $location->location_name,
            'vehicle_type_label' => $jenisLabels[$vehicleType->jenis] ?? $vehicleType->jenis,
        ];

        try {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pages.parking.ticket_pdf', $pdfData);

            $ticketsDir = storage_path('app/public/tickets');
            if (!file_exists($ticketsDir)) {
                mkdir($ticketsDir, 0777, true);
            }
            $pdf->save($ticketsDir . '/' . $ticketNumber . '.pdf');
        } catch (\Exception $e) {
            logger('PDF generation failed: ' . $e->getMessage());
        }

        ParkirTransaction::create([
            'id_lokasi' => $location->id,
            'no_tiket' => $ticketNumber,
            'no_polisi' => strtoupper($validated['no_polisi']),
            'id_jenis' => $vehicleType->id,
            'masuk' => Carbon::now(),
            'keluar' => null,
            'perjam_pertama' => $vehicleType->perjam_pertama,
            'perjam_berikutnya' => $vehicleType->perjam_berikutnya,
            'max_perhari' => $vehicleType->max_perhari,
            'total_jam' => null,
            'total_bayar' => null,
        ]);

        $location->recalculateAvailability();
        $location->save();

        return redirect()->route('transaction.index')
            ->with('success', "Kendaraan {$validated['no_polisi']} berhasil masuk. No. Tiket: {$ticketNumber}");
    }

    public function exit(ExitVehicleRequest $request)
    {
        $validated = $request->validated();

        $transaction = ParkirTransaction::where('no_tiket', $validated['no_tiket'])
            ->whereNull('keluar')
            ->first();

        if (!$transaction) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Tiket tidak ditemukan atau kendaraan sudah keluar!');
        }

        $exitTime = Carbon::now();
        $entryTime = Carbon::parse($transaction->masuk);

        $totalMinutes = $entryTime->diffInMinutes($exitTime);
        $totalHours = max(1, (int) ceil($totalMinutes / 60));

        $vehicleType = $transaction->vehicleType;
        $firstHour = $vehicleType?->perjam_pertama ?? 0;
        $nextHour = $vehicleType?->perjam_berikutnya ?? 0;
        $maxPerDay = $vehicleType?->max_perhari ?? 0;

        if ($totalHours <= 24) {
            $totalAmount = $firstHour + ($nextHour * ($totalHours - 1));
            if ($totalAmount > $maxPerDay) {
                $totalAmount = $maxPerDay;
            }
        } else {
            // Hitung jumlah hari penuh dan sisa jam
            $fullDays = (int) floor($totalHours / 24);
            $remainingHours = $totalHours - ($fullDays * 24);

            // Hari penuh: charge max_perhari untuk setiap hari
            $totalAmount = $fullDays * $maxPerDay;

            // Sisa jam: hitung dengan formula normal
            if ($remainingHours > 0) {
                $remainingCost = $firstHour + ($nextHour * ($remainingHours - 1));
                $totalAmount += $remainingCost;
            }
        }

        $duration = sprintf('%s jam %s menit', floor($totalMinutes / 60), $totalMinutes % 60);

        $transaction->update([
            'no_polisi' => strtoupper($validated['no_polisi']),
            'keluar' => $exitTime,
            'total_jam' => $totalHours,
            'total_bayar' => (int) $totalAmount,
        ]);

        $location = $transaction->location;
        if ($location) {
            $location->recalculateAvailability();
            $location->save();
        }

        $formattedTotal = 'Rp ' . number_format((int) $totalAmount, 0, ',', '.');

        return redirect()->route('transaction.index')
            ->with('success', "Kendaraan {$transaction->no_polisi} berhasil keluar. Total Bayar: {$formattedTotal} ({$totalHours} jam)")
            ->with('exit_success', true)
            ->with('total_bayar', $formattedTotal);
    }

    public function showTicketPdf(string $ticket)
    {
        $path = storage_path('app/public/tickets/' . $ticket . '.pdf');

        if (!file_exists($path)) {
            abort(404, 'Ticket PDF not found.');
        }

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
        ]);
    }

    public function lookup(Request $request)
    {
        try {
            $request->validate([
                'no_tiket' => 'nullable|string',
                'no_polisi' => 'nullable|string',
            ]);

            \Log::info('Lookup called', $request->only(['no_tiket','no_polisi']));

            $query = ParkirTransaction::with(['location', 'vehicleType'])
                ->whereNull('keluar');

            if ($request->filled('no_tiket')) {
                $query->where('no_tiket', $request->no_tiket);
            } elseif ($request->filled('no_polisi')) {
                $query->where('no_polisi', strtoupper(trim($request->no_polisi)));
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Masukkan nomor tiket atau nomor polisi.'
                ], 400);
            }

            $transaction = $query->first();

            if (!$transaction) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kendaraan tidak ditemukan di area parkir.'
                ], 404);
            }

            $entryTime = Carbon::parse($transaction->masuk);
            $now = Carbon::now();
            $totalMinutes = $entryTime->diffInMinutes($now);
            $totalHours = max(1, (int) ceil($totalMinutes / 60));

            $firstHour = $transaction->vehicleType?->perjam_pertama ?? 0;
            $nextHour = $transaction->vehicleType?->perjam_berikutnya ?? 0;
            $maxPerDay = $transaction->vehicleType?->max_perhari ?? 0;

            if ($totalHours <= 24) {
                $estimate = $firstHour + ($nextHour * ($totalHours - 1));
                if ($estimate > $maxPerDay) {
                    $estimate = $maxPerDay;
                }
            } else {
                // Hitung jumlah hari penuh dan sisa jam
                $fullDays = (int) floor($totalHours / 24);
                $remainingHours = $totalHours - ($fullDays * 24);

                // Hari penuh: charge max_perhari untuk setiap hari
                $estimate = $fullDays * $maxPerDay;

                // Sisa jam: hitung dengan formula normal
                if ($remainingHours > 0) {
                    $remainingCost = $firstHour + ($nextHour * ($remainingHours - 1));
                    $estimate += $remainingCost;
                }
            }

            $jenisLabels = ['motor' => 'Motor', 'motorcycle' => 'Motor', 'car' => 'Mobil', 'other' => 'Lainnya'];

            return response()->json([
                'success' => true,
                'data' => [
                    'no_tiket' => $transaction->no_tiket,
                    'no_polisi' => $transaction->no_polisi,
                    'jenis_label' => $jenisLabels[$transaction->vehicleType->jenis ?? 'other'] ?? '-',
                    'lokasi' => $transaction->location->location_name ?? '-',
                    'masuk' => $entryTime->format('d/m/Y H:i'),
                    'durasi' => $totalHours,
                    'estimasi_biaya' => (int) $estimate,
                ]
            ]);
        } catch (\Exception $e) {
            \Log::error('Lookup error: ' . $e->getMessage(), ['request' => $request->all(), 'trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Server error saat lookup: ' . $e->getMessage()
            ], 500);
        }
    }
}
