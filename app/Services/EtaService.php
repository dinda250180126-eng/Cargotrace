<?php

namespace App\Services;

use App\Models\Shipment;
use Carbon\Carbon;

class EtaService
{
    /**
     * Calculate delay status, hours, and severity from expected vs estimated arrival.
     */
    public function calculateDelay(Shipment $shipment): array
    {
        if (! $shipment->expected_arrival || ! $shipment->estimated_arrival) {
            return [
                'status' => 'UNKNOWN',
                'delay_hours' => 0,
                'severity' => 'NONE',
                'message' => 'Data estimasi kedatangan (estimated_arrival) belum diisi.',
            ];
        }

        $expected = Carbon::parse($shipment->expected_arrival);
        $estimated = Carbon::parse($shipment->estimated_arrival);

        if ($estimated->greaterThan($expected)) {
            $delayHours = (int) max(1, ceil($expected->floatDiffInHours($estimated)));
            $severity = $this->determineSeverity($delayHours);

            return [
                'status' => 'DELAYED',
                'delay_hours' => $delayHours,
                'severity' => $severity,
                'message' => "Pengiriman terlambat selama {$delayHours} jam ({$severity}).",
            ];
        }

        return [
            'status' => 'ON_TIME',
            'delay_hours' => 0,
            'severity' => 'NONE',
            'message' => 'Pengiriman berjalan sesuai jadwal.',
        ];
    }

    /**
     * Determine delay severity: 1-6h LOW, 7-24h MEDIUM, >24h HIGH.
     */
    private function determineSeverity(int $hours): string
    {
        if ($hours <= 6) {
            return 'LOW';
        }
        if ($hours <= 24) {
            return 'MEDIUM';
        }

        return 'HIGH';
    }
}
