<?php

namespace App\Services;

use App\Exceptions\EmailAlreadyRegisteredException;
use App\Exceptions\InvalidInvitationTokenException;
use App\Exceptions\InvitationAlreadyAcceptedException;
use App\Exceptions\InvitationExpiredException;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class InvitationService
{
    public function create(User $creator, string $email, string $roleName): Invitation
    {
        if (User::where('email', $email)->exists()) {
            throw new EmailAlreadyRegisteredException($email);
        }

        Role::findByName($roleName);

        $invitation = Invitation::create([
            'email' => $email,
            'role' => $roleName,
            'token' => Str::random(64),
            'created_by_id' => $creator->id,
            'expires_at' => now()->addDays(config('invitations.ttl_days')),
        ]);

        activity()
            ->causedBy($creator)
            ->performedOn($invitation)
            ->event('created')
            ->withProperties(['email' => $email, 'role' => $roleName])
            ->log('Invitation created');

        return $invitation;
    }

    public function validateToken(string $token): Invitation
    {
        $invitation = Invitation::where('token', $token)->first();

        if ($invitation === null) {
            throw new InvalidInvitationTokenException($token);
        }

        if ($invitation->isExpired()) {
            throw new InvitationExpiredException($invitation);
        }

        if ($invitation->isAccepted()) {
            throw new InvitationAlreadyAcceptedException($invitation);
        }

        return $invitation;
    }

    public function accept(Invitation $invitation, string $name, string $password, string $locale): User
    {
        if ($invitation->isAccepted()) {
            throw new InvitationAlreadyAcceptedException($invitation);
        }

        if ($invitation->isExpired()) {
            throw new InvitationExpiredException($invitation);
        }

        if (User::where('email', $invitation->email)->exists()) {
            throw new EmailAlreadyRegisteredException($invitation->email);
        }

        return DB::transaction(function () use ($invitation, $name, $password, $locale) {
            $user = User::create([
                'name' => $name,
                'email' => $invitation->email,
                'password' => $password,
                'locale' => $locale,
                'is_active' => true,
            ]);

            $user->syncRoles([$invitation->role]);
            $user->forceFill(['email_verified_at' => now()])->save();

            $invitation->update(['accepted_at' => now()]);

            activity()
                ->causedBy($user)
                ->performedOn($invitation)
                ->event('accepted')
                ->log('Invitation accepted');

            return $user;
        });
    }
}
