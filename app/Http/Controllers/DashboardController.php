<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Notification;
use App\Models\ScenarioConfig;
use App\Models\Shipment;
use App\Models\ShipmentException;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // Base query scoped by role
        $shipmentsQuery = Shipment::query();
        if ($user->isCustomer()) {
            $shipmentsQuery->where('customer_id', $user->id);
        }

        $totalShipments = (clone $shipmentsQuery)->count();
        $inTransitCount = (clone $shipmentsQuery)->where('status', 'IN_TRANSIT')->count();
        $deliveredCount = (clone $shipmentsQuery)->where('status', 'DELIVERED')->count();
        $delayedCount   = (clone $shipmentsQuery)->where('is_delayed', true)->count();

        // Delay Rate %
        $delayRate = $totalShipments > 0 ? round(($delayedCount / $totalShipments) * 100, 1) : 0;

        // Exceptions Query
        $exceptionsQuery = ShipmentException::whereHas('shipment');
        if ($user->isCustomer()) {
            $exceptionsQuery->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }

        $openExceptionsCount = (clone $exceptionsQuery)->whereIn('status', ['OPEN', 'INVESTIGATING'])->count();

        // Exception Rate %
        $shipmentsWithExceptions = (clone $shipmentsQuery)->has('exceptions')->count();
        $exceptionRate = $totalShipments > 0 ? round(($shipmentsWithExceptions / $totalShipments) * 100, 1) : 0;

        // Shipments by Status (for Chart.js)
        $statuses = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];
        $statusCounts = [];
        foreach ($statuses as $st) {
            $statusCounts[$st] = (clone $shipmentsQuery)->where('status', $st)->count();
        }

        // Shipments by Carrier (for Chart.js)
        $carriers = Carrier::orderBy('code')->get();
        $carrierLabels = [];
        $carrierCounts = [];
        foreach ($carriers as $carrier) {
            $carrierLabels[] = $carrier->code;
            $carrierCounts[] = (clone $shipmentsQuery)->where('carrier_id', $carrier->id)->count();
        }

        // -----------------------------------------------------------------
        // Group Scenario KPIs (Slide 23 PPT)
        // -----------------------------------------------------------------
        $scenarios = ScenarioConfig::where('is_active', true)->get();
        $scenarioKpis = [];

        foreach ($scenarios as $sc) {
            $scShipmentsQuery = (clone $shipmentsQuery)->where('scenario_config_id', $sc->id);
            $scTotal = (clone $scShipmentsQuery)->count();

            if ($sc->code === 'GROUP_A') {
                // Group A KPI: On-time Delivery Rate (%)
                $delivered = (clone $scShipmentsQuery)->where('status', 'DELIVERED')->whereNotNull('actual_arrival');
                $deliveredTotal = (clone $delivered)->count();
                $deliveredOnTime = $delivered->whereColumn('actual_arrival', '<=', 'expected_arrival')->count();
                $kpiValue = $deliveredTotal > 0 ? round(($deliveredOnTime / $deliveredTotal) * 100, 1) . '%' : 'N/A';
            } elseif ($sc->code === 'GROUP_B') {
                // Group B KPI: Average Delay Duration (hours)
                $avgMinutes = (clone $scShipmentsQuery)->where('is_delayed', true)->avg('delay_duration_minutes');
                $kpiValue = $avgMinutes !== null ? round($avgMinutes / 60, 1) . ' hours' : 'N/A';
            } elseif ($sc->code === 'GROUP_C') {
                // Group C KPI: Exception Resolution Time (hours)
                $resolvedExceptions = (clone $exceptionsQuery)->whereIn('shipment_id', (clone $scShipmentsQuery)->select('shipments.id')->withoutEagerLoads())
                    ->where('status', 'RESOLVED')
                    ->whereNotNull('resolved_at')
                    ->get();

                if ($resolvedExceptions->isNotEmpty()) {
                    $totalHours = 0;
                    foreach ($resolvedExceptions as $ex) {
                        $diff = Carbon::parse($ex->detected_at)->diffInHours(Carbon::parse($ex->resolved_at));
                        $totalHours += max(0, $diff);
                    }
                    $kpiValue = round($totalHours / $resolvedExceptions->count(), 1) . ' hours';
                } else {
                    $kpiValue = 'N/A (No resolved exceptions)';
                }
            } else {
                $kpiValue = 'Active';
            }

            $scenarioKpis[] = [
                'code'                   => $sc->code,
                'name'                   => $sc->name,
                'route'                  => $sc->route_description,
                'delay_threshold_hours'  => $sc->delay_threshold_hours,
                'primary_exception_type' => $sc->primary_exception_type,
                'kpi_metric_name'        => $sc->kpi_metric_name,
                'kpi_value'              => $kpiValue,
                'shipment_count'         => $scTotal,
                'sla_breach_count'       => (clone $scShipmentsQuery)->where('delay_duration_minutes', '>', $sc->delay_threshold_hours * 60)->count(),
            ];
        }

        // Recent 5 Shipments
        $recentShipments = (clone $shipmentsQuery)
            ->with(['carrier', 'originLocation', 'destinationLocation', 'customer'])
            ->latest()
            ->take(6)
            ->get();

        // Unread Notifications Count
        $unreadNotifications = Notification::where('user_id', $user->id)
            ->where('is_read', false)
            ->count();

        return view('dashboard', compact(
            'totalShipments',
            'inTransitCount',
            'deliveredCount',
            'delayedCount',
            'delayRate',
            'openExceptionsCount',
            'exceptionRate',
            'statusCounts',
            'carrierLabels',
            'carrierCounts',
            'scenarioKpis',
            'recentShipments',
            'unreadNotifications'
        ));
    }
}
