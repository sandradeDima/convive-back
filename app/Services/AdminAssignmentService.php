<?php

namespace App\Services;

use App\Models\User;
use App\Models\Profile;
use App\Models\Condominium;
use App\Enums\ProfileRole;
use App\Enums\ProfileStatus;
use App\Mail\AdminInvitationMail;
use App\Mail\AdminAssignmentNotificationMail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AdminAssignmentService
{
    /**
     * Assign a user as an administrator to a condominium.
     *
     * @param string $email
     * @param int $condominiumId
     * @param string|null $name
     * @return User
     */
    public function assign(string $email, int $condominiumId, ?string $name = null): User
    {
        $condominium = Condominium::findOrFail($condominiumId);
        $user = User::where('email', $email)->first();
        $tempPassword = null;
        $isNewOrPending = false;

        if (!$user) {
            // CASE A: Totally new user
            $isNewOrPending = true;
            $tempPassword = Str::random(8);
            $user = User::create([
                'name' => $name ?? 'Admin Pendiente',
                'email' => $email,
                'password' => Hash::make($tempPassword),
                'must_change_password' => true,
                'is_manager' => true,
            ]);
        } elseif ($user->must_change_password) {
            // CASE B: User exists BUT has never logged in (orphaned password)
            // FIX: Regenerate password so we can send it now
            $isNewOrPending = true;
            $tempPassword = Str::random(8);
            $user->password = Hash::make($tempPassword);
            $user->save();
        }
        // CASE C: Active user (already has password) - do nothing, just assign

        // Assign Role/Profile
        $profile = Profile::withTrashed()->updateOrCreate(
            [
                'user_id' => $user->id,
                'condominium_id' => $condominiumId,
            ],
            [
                'role' => ProfileRole::ADMIN,
                'status' => ProfileStatus::ACTIVE,
            ]
        );

        if ($profile->trashed()) {
            $profile->restore();
        }

        // Send Email
        if ($isNewOrPending && $tempPassword) {
            // Send invitation with NEW temporary password (queued)
            Mail::to($user->email)->queue(new AdminInvitationMail($user, $tempPassword, $condominium));
        } else {
            // Active user -> Simple notification (queued)
            Mail::to($user->email)->queue(new AdminAssignmentNotificationMail($user, $condominium));
        }

        return $user;
    }
}
