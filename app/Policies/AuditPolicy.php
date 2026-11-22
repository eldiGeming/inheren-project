<?php

namespace App\Policies;

use App\Models\Audit;
use App\Models\AuditUser;

/**
 * Admins can see and manage every audit; auditors only the audits they own.
 */
class AuditPolicy
{
    public function viewAny(AuditUser $user): bool
    {
        return true;
    }

    public function view(AuditUser $user, Audit $audit): bool
    {
        return $user->isAdmin() || $audit->user_id === $user->id;
    }

    public function create(AuditUser $user): bool
    {
        return true;
    }

    public function update(AuditUser $user, Audit $audit): bool
    {
        return $this->view($user, $audit);
    }

    public function delete(AuditUser $user, Audit $audit): bool
    {
        return $this->view($user, $audit);
    }

    /**
     * Deleting a CAR from the admin CAR register (it also marks the finding as "Sesuai").
     */
    public function deleteCorrectiveAction(AuditUser $user, Audit $audit): bool
    {
        return $user->isAdmin();
    }
}
