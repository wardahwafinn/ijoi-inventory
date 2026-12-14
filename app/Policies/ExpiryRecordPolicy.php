<?php

namespace App\Policies;

use App\Models\ExpiryRecord;
use App\Models\User;

/**
 * Integrity: only the manager may change or delete expiry records.
 * Any logged-in user (manager or staff) may view and add batches.
 *
 * Laravel finds this policy automatically (App\Models\ExpiryRecord -> App\Policies\ExpiryRecordPolicy).
 */
class ExpiryRecordPolicy
{
    public function update(User $user, ExpiryRecord $record): bool
    {
        return $user->isManager();
    }

    public function delete(User $user, ExpiryRecord $record): bool
    {
        return $user->isManager();
    }

    /** Accountability: the manager reviews who changed what, and when. */
    public function viewAuditLog(User $user): bool
    {
        return $user->isManager();
    }
}
