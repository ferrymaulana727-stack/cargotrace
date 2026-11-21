<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    /**
     * Admins and operators bypass all policy checks.
     */
    public function before(User $user, string $ability): bool|null
    {
        if ($user->isAdmin() || $user->isOperator()) {
            return true;
        }
        return null; // fall through to individual methods for customers
    }

    /**
     * Determine whether the user can view any shipments.
     */
    public function viewAny(User $user): bool
    {
        // Customers can list (their own are filtered in the service layer)
        return true;
    }

    /**
     * Determine whether the user can view the shipment.
     */
    public function view(User $user, Shipment $shipment): bool
    {
        // Customers can only view their own shipments
        return $user->isCustomer() && $shipment->customer_id === $user->id;
    }

    /**
     * Determine whether the user can create shipments.
     * Only admin/operator (handled by before()); customers cannot.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the shipment.
     * Only admin/operator (handled by before()); customers cannot.
     */
    public function update(User $user, Shipment $shipment): bool
    {
        return false;
    }

    /**
     * Determine whether the user can delete the shipment.
     * Only admin/operator (handled by before()); customers cannot.
     */
    public function delete(User $user, Shipment $shipment): bool
    {
        return false;
    }

    /**
     * Determine whether the user can add tracking events.
     * Only admin/operator (handled by before()); customers cannot.
     */
    public function addTracking(User $user, Shipment $shipment): bool
    {
        return false;
    }

    /**
     * Determine whether the user can manage exceptions.
     * Only admin/operator (handled by before()); customers cannot.
     */
    public function manageException(User $user, Shipment $shipment): bool
    {
        return false;
    }
}
