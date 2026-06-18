<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

class AuthLogContext
{
    public static function request(Request $request): array
    {
        return [
            'email' => self::maskEmail($request->input('email')),
            'ip' => $request->ip(),
            'device_name' => $request->input('device_name'),
            'user_agent' => str((string) $request->userAgent())->limit(120)->value(),
        ];
    }

    public static function user(User $user): array
    {
        $user->loadMissing('profiles');

        return [
            'user_id' => $user->id,
            'email' => self::maskEmail($user->email),
            'profile_count' => $user->profiles->count(),
            'roles' => $user->profiles
                ->pluck('role')
                ->filter()
                ->values()
                ->all(),
            'must_change_password' => (bool) $user->must_change_password,
            'is_platform_admin' => (bool) $user->is_platform_admin,
        ];
    }

    public static function maskEmail(?string $email): ?string
    {
        if (!is_string($email) || $email === '') {
            return $email;
        }

        $parts = explode('@', $email, 2);
        if (count($parts) !== 2 || strlen($parts[0]) <= 1) {
            return $email;
        }

        $local = $parts[0];
        $maskedLocal = $local[0] . str_repeat('*', max(strlen($local) - 2, 1)) . $local[strlen($local) - 1];

        return $maskedLocal . '@' . $parts[1];
    }
}
