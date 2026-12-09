<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\ScenarioConfig;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdministrationController extends Controller
{
    public function index(): View
    {
        return view('administration.index', [
            'users' => User::orderBy('email')->paginate(15),
            'scenarios' => ScenarioConfig::orderBy('code')->get(),
            'carriers' => Carrier::orderBy('code')->get(),
            'locations' => Location::orderBy('code')->get(),
        ]);
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 403);

        $data = $request->validate(['role' => 'required|in:admin,operator,customer']);
        DB::transaction(function () use ($request, $user, $data): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            if ($user->role !== $data['role']) {
                if ($user->shipments()->exists() && $data['role'] !== 'customer') {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'role' => 'Pindahkan kepemilikan shipment sebelum mengubah role customer ini.',
                    ]);
                }
                $before = ['role' => $user->role];
                $user->update($data);
                $user->tokens()->delete();
                AuditService::log($request->user(), 'UPDATE', User::class, $user->id, $before, $data);
            }
        });

        return back()->with('success', 'Role pengguna telah diperbarui.');
    }

    public function updateScenario(Request $request, ScenarioConfig $scenario): RedirectResponse
    {
        return $this->save($request, $scenario, $request->validate([
            'route_description' => 'required|string|max:255',
            'delay_threshold_hours' => 'required|integer|between:1,720',
            'primary_exception_type' => 'required|in:CUSTOMS_HOLD,WEATHER_DELAY,PORT_CONGESTION,DAMAGED,MISROUTED,DOCUMENTATION_ISSUE',
        ]));
    }

    public function updateCarrier(Request $request, Carrier $carrier): RedirectResponse
    {
        return $this->save($request, $carrier, $request->validate([
            'name' => 'required|string|max:255',
            'is_active' => 'required|boolean',
        ]));
    }

    public function updateLocation(Request $request, Location $location): RedirectResponse
    {
        return $this->save($request, $location, $request->validate([
            'name' => 'required|string|max:255',
            'is_active' => 'required|boolean',
        ]));
    }

    private function save(Request $request, Model $model, array $data): RedirectResponse
    {
        DB::transaction(function () use ($request, $model, $data): void {
            $record = $model->newQuery()->lockForUpdate()->findOrFail($model->getKey());
            $before = $record->only(array_keys($data));
            $record->update($data);
            AuditService::log($request->user(), 'UPDATE', $record::class, $record->getKey(), $before, $data);
        });

        return back()->with('success', 'Data berhasil diperbarui.');
    }
}
