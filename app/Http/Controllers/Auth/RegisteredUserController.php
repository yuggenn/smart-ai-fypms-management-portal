<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
$request->validate([
    'name' => ['required', 'string', 'max:255'],
    'role' => ['required', 'in:student,lecturer,admin'],
    'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
    'password' => ['required', 'confirmed', Rules\Password::defaults()],
]);

$email = strtolower($request->email);
$role  = $request->role;

$isStudentValid = $role === 'student' && str_ends_with($email, '@student.uow.edu.my');
$isStaffValid   = in_array($role, ['lecturer', 'admin']) && str_ends_with($email, '@uow.edu.my');

if (!($isStudentValid || $isStaffValid)) {
    return back()->withErrors([
        'email' => 'Email domain does not match selected role.'
    ])->withInput();
}

$user = User::create([
    'name' => $request->name,
    'email' => $email,
    'role' => $role,
    'password' => Hash::make($request->password),
]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
