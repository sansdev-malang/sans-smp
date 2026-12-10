<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the mobile profile hub page.
     */
    public function mobileIndex(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (! function_exists('is_mobile_ui') || ! is_mobile_ui()) {
            return Redirect::route('profile.edit');
        }

        $employee = $user->employee_id ? \App\Models\Employee::find($user->employee_id) : null;

        return view('mobile.profile.index', compact('user', 'employee'));
    }

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return mobile_view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
