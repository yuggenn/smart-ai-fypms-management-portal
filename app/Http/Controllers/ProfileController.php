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
    // ... (edit, update, and destroy methods remain the same) ...

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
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

    // ==========================================
    // POST-REGISTRATION ONBOARDING LOGIC
    // ==========================================

    public function onboarding()
    {
        $user = auth()->user();

        // Only show onboarding to students who haven't set their student_id
        if ($user->role !== 'student' || $user->student_id !== null) {
            return redirect()->route('dashboard');
        }

        // 🌟 EXTRACT ID FROM EMAIL: e.g., 0138585@student.uow.edu.my -> 0138585
        $extractedId = explode('@', $user->email)[0];

        return view('profile.onboarding', compact('extractedId'));
    }

    public function saveOnboarding(Request $request)
    {
        // 🌟 VALIDATE ALL FIELDS INCLUDING PROGRAM
        $request->validate([
            'student_id' => 'required|string|max:50',
            'semester' => 'required|string',
            'admission_year' => 'required|string',
            'program' => 'required|string', // Validating the new degree program field
        ]);

        // 🌟 SAVE TO DATABASE
        $request->user()->update([
            'student_id' => $request->student_id,
            'program' => $request->program, // Saving the program choice
            'fyp_status' => 'FYP 1',
            'semester' => $request->semester,
            'admission_year' => $request->admission_year,
            'account_status' => 'pending',
        ]);

        return redirect()->route('waiting.approval');
    }
}