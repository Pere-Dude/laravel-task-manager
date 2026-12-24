<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInvitationRequest;
use App\Mail\InvitationMail;
use App\Models\Invitation;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class InvitationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Invitation::class);

        $query = Invitation::with('createdBy')->latest();

        if ($request->query('status') === 'active') {
            $query->valid();
        } elseif ($request->query('status') === 'expired') {
            $query->where('expires_at', '<', now())->whereNull('accepted_at');
        } elseif ($request->query('status') === 'accepted') {
            $query->whereNotNull('accepted_at');
        }

        $invitations = $query->paginate(20)->withQueryString();

        return view('invitations.index', compact('invitations'));
    }

    public function create(): View
    {
        $this->authorize('create', Invitation::class);
        $roles = Role::orderBy('name')->get();

        return view('invitations.create', compact('roles'));
    }

    public function store(StoreInvitationRequest $request, InvitationService $service): RedirectResponse
    {
        $data = $request->validated();
        $inv = $service->create($request->user(), $data['email'], $data['role']);

        Mail::to($inv->email)->queue(new InvitationMail($inv));

        return redirect()->route('admin.invitations.index')
            ->with('success', __('invitation.created_success', ['email' => $inv->email]));
    }

    public function destroy(Invitation $invitation): RedirectResponse
    {
        $this->authorize('delete', $invitation);

        if ($invitation->accepted_at !== null) {
            return back()->withErrors(['accepted_at' => __('invitation.cannot_revoke_accepted')]);
        }

        activity()
            ->causedBy(request()->user())
            ->performedOn($invitation)
            ->event('revoked')
            ->log('Invitation revoked');

        $invitation->delete();

        return back()->with('success', __('invitation.revoked_success'));
    }
}
