<?php

namespace App\Http\Controllers;

use App\Exceptions\EmailAlreadyRegisteredException;
use App\Exceptions\InvalidInvitationTokenException;
use App\Exceptions\InvitationAlreadyAcceptedException;
use App\Exceptions\InvitationExpiredException;
use App\Http\Requests\AcceptInvitationRequest;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class InvitationAcceptController extends Controller
{
    public function show(string $token, InvitationService $service): View
    {
        try {
            $invitation = $service->validateToken($token);
        } catch (InvalidInvitationTokenException) {
            abort(404, __('invitation.not_found'));
        } catch (InvitationExpiredException) {
            return view('invitations.accept-error', ['message' => __('invitation.expired')]);
        } catch (InvitationAlreadyAcceptedException) {
            return view('invitations.accept-error', ['message' => __('invitation.already_accepted')]);
        }

        return view('invitations.accept', compact('invitation', 'token'));
    }

    public function store(AcceptInvitationRequest $request, string $token, InvitationService $service): RedirectResponse
    {
        try {
            $invitation = $service->validateToken($token);
        } catch (InvalidInvitationTokenException) {
            return redirect()->route('login')->with('error', __('invitation.not_found'));
        } catch (InvitationExpiredException) {
            return redirect()->route('login')->with('error', __('invitation.expired'));
        } catch (InvitationAlreadyAcceptedException) {
            return redirect()->route('login')->with('error', __('invitation.already_accepted'));
        }

        $locale = $request->getPreferredLanguage(['en', 'ru']) ?? 'en';
        $data = $request->validated();

        try {
            $user = $service->accept($invitation, $data['name'], $data['password'], $locale);
        } catch (EmailAlreadyRegisteredException) {
            return back()->withErrors(['email' => __('invitation.email_taken')]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', __('invitation.accepted_welcome', ['app' => config('app.name')]));
    }
}
