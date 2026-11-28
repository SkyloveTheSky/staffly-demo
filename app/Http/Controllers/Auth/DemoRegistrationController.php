<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\DemoRegistrationRequested;
use App\Models\Admin;
use App\Models\DemoRegistrationRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DemoRegistrationController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Register', [
            'status' => session('registration_status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in(['admin', 'employee'])],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $email = Str::lower($validated['email']);
        $this->expireOldRequests();

        if ($this->emailIsInUse($email) || DemoRegistrationRequest::query()
            ->where('email', $email)
            ->where('status', 'pending')
            ->exists()) {
            throw ValidationException::withMessages([
                'email' => __('auth.demo_email_exists'),
            ]);
        }

        $token = Str::random(64);
        $registration = DemoRegistrationRequest::query()->create([
            'role' => $validated['role'],
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $email,
            'pending_email' => $email,
            'phone' => $validated['phone'],
            'password_hash' => Hash::make($validated['password']),
            'approval_token_hash' => Hash::make($token),
            'status' => 'pending',
            'expires_at' => now()->addHours(48),
        ]);

        $reviewUrl = URL::temporarySignedRoute(
            'demo.registration.review',
            $registration->expires_at,
            ['registration' => $registration->id, 'token' => $token],
        );

        Mail::to(config('demo.registration_recipient'))
            ->send(new DemoRegistrationRequested($registration, $reviewUrl));

        return redirect()->route('register')
            ->with('registration_status', __('auth.demo_registration_pending'));
    }

    public function review(DemoRegistrationRequest $registration, string $token)
    {
        if (! $this->hasValidToken($registration, $token)) {
            abort(404);
        }

        if ($registration->status === 'pending' && $registration->expires_at->isPast()) {
            $this->finishRequest($registration, 'expired');
        }

        return response()->view('demo.registration-review', [
            'registration' => $registration->fresh(),
            'canDecide' => $registration->fresh()->status === 'pending',
        ]);
    }

    public function decide(Request $request, DemoRegistrationRequest $registration, string $token)
    {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
        ]);

        $outcome = DB::transaction(function () use ($registration, $token, $validated): string {
            $requestRecord = DemoRegistrationRequest::query()
                ->lockForUpdate()
                ->findOrFail($registration->id);

            if (! $this->hasValidToken($requestRecord, $token)) {
                abort(404);
            }

            if ($requestRecord->status !== 'pending') {
                return $requestRecord->status;
            }

            if ($requestRecord->expires_at->isPast()) {
                $this->finishRequest($requestRecord, 'expired');

                return 'expired';
            }

            if ($validated['decision'] === 'reject') {
                $this->finishRequest($requestRecord, 'rejected');

                return 'rejected';
            }

            if ($this->emailIsInUse($requestRecord->email)) {
                $this->finishRequest($requestRecord, 'rejected');

                return 'email_exists';
            }

            $passwordHash = $requestRecord->password_hash;
            if ($passwordHash === null) {
                abort(404);
            }

            if ($requestRecord->role === 'admin') {
                $admin = new Admin([
                    'name_admin' => $requestRecord->last_name,
                    'first_name_admin' => $requestRecord->first_name,
                    'email_admin' => $requestRecord->email,
                    'number_phone_admin' => $requestRecord->phone,
                    'post_admin' => 'Administrateur démo',
                ]);
                $admin->setPasswordAdminHash($passwordHash);
                $admin->save();
            } else {
                User::query()->create([
                    'first_name' => $requestRecord->first_name,
                    'last_name' => $requestRecord->last_name,
                    'email' => $requestRecord->email,
                    'phone' => $requestRecord->phone,
                    'position' => 'À compléter',
                    'salary_base' => 0,
                    'password' => $passwordHash,
                ]);
            }

            $this->finishRequest($requestRecord, 'approved');

            return 'approved';
        });

        return response()->view('demo.registration-review', [
            'registration' => $registration->fresh(),
            'canDecide' => false,
            'outcome' => $outcome,
        ]);
    }

    private function emailIsInUse(string $email): bool
    {
        return User::query()->where('email', $email)->exists()
            || Admin::query()->where('email_admin', $email)->exists();
    }

    private function expireOldRequests(): void
    {
        DemoRegistrationRequest::query()
            ->where('status', 'pending')
            ->where('expires_at', '<=', now())
            ->update([
                'status' => 'expired',
                'pending_email' => null,
                'password_hash' => null,
                'approval_token_hash' => null,
                'decided_at' => now(),
            ]);
    }

    private function finishRequest(DemoRegistrationRequest $registration, string $status): void
    {
        $registration->forceFill([
            'status' => $status,
            'pending_email' => null,
            'password_hash' => null,
            'approval_token_hash' => null,
            'decided_at' => now(),
        ])->save();
    }

    private function hasValidToken(DemoRegistrationRequest $registration, string $token): bool
    {
        return $registration->approval_token_hash !== null
            && Hash::check($token, $registration->approval_token_hash);
    }
}
