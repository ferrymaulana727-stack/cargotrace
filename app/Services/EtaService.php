<?php

namespace App\Services;

use App\Models\Shipment;

class EtaService
{
    // Thresholds in minutes
    private const THRESHOLD_LOW    = 360;   // 6 hours
    private const THRESHOLD_MEDIUM = 1440;  // 24 hours

    /**
     * Calculate delay info for a shipment.
     *
     * Compares estimated_arrival (if available) or expected_arrival
     * against expected_arrival to determine delay status and severity.
     *
     * @return array{is_delayed: bool, delay_minutes: int, severity: string|null, reason: string|null}
     */
    public function calculateDelay(Shipment $shipment): array
    {
        $expected  = $shipment->expected_arrival;
        $estimated = $shipment->actual_arrival ?? $shipment->estimated_arrival ?? $expected;

        // No reference point – cannot determine delay
        if ($expected === null) {
            return [
                'is_delayed'      => false,
                'delay_minutes'   => 0,
                'severity'        => null,
                'reason'          => 'No expected arrival date set.',
            ];
        }

        // If the shipment already arrived on time, no delay
        if ($shipment->actual_arrival && $shipment->actual_arrival->lte($expected)) {
            return [
                'is_delayed'    => false,
                'delay_minutes' => 0,
                'severity'      => null,
                'reason'        => 'Shipment delivered on time.',
            ];
        }

        // Calculate difference in minutes: positive if estimated is after expected
        $delayMinutes = (int) round(($estimated->getTimestamp() - $expected->getTimestamp()) / 60);

        if ($delayMinutes <= 0) {
            return [
                'is_delayed'    => false,
                'delay_minutes' => 0,
                'severity'      => null,
                'reason'        => 'No delay detected. On schedule.',
            ];
        }

        // Check scenario config threshold if available
        $scenarioThresholdHours = $shipment->scenarioConfig?->delay_threshold_hours ?? 12;

        $severity = match (true) {
            $delayMinutes <= self::THRESHOLD_LOW    => 'LOW',
            $delayMinutes <= self::THRESHOLD_MEDIUM => 'MEDIUM',
            default                                 => 'HIGH',
        };

        $hours = round($delayMinutes / 60, 1);
        $basis = $shipment->actual_arrival ? 'Actual arrival' : 'Estimated arrival';
        $reason = "{$basis} is {$hours}h later than expected (Scenario threshold: {$scenarioThresholdHours}h).";

        return [
            'is_delayed'    => true,
            'delay_minutes' => $delayMinutes,
            'severity'      => $severity,
            'reason'        => $reason,
        ];
    }

    /**
     * Calculate delay and persist the results to the shipment record.
     */
    public function updateShipmentDelayStatus(Shipment $shipment): void
    {
        $delay = $this->calculateDelay($shipment);

        $shipment->update([
            'is_delayed'              => $delay['is_delayed'],
            'delay_duration_minutes'  => $delay['delay_minutes'],
            'delay_severity'          => $delay['severity'],
            'delay_reason'            => $delay['reason'],
        ]);
    }
}
