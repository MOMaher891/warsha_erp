<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'email.required'    => 'يرجى إدخال البريد الإلكتروني أو اسم المستخدم.',
            'password.required' => 'يرجى إدخال كلمة المرور.',
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();
            $user = Auth::user();

            if (!$user->is_active) {
                Auth::logout();
                return back()->withErrors(['email' => 'هذا الحساب تم تعطيله، يرجى مراجعة إدارة النظام.']);
            }

            audit_log('login', 'auth', $user, "تسجيل دخول المستخدم {$user->name}");

            if ($user->must_change_password) {
                return redirect()->route('password.change');
            }

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'email' => 'بيانات الدخول غير صحيحة، يرجى التحقق وإعادة المحاولة.',
        ])->onlyInput('email');
    }

    public function showProfile()
    {
        $user = Auth::user();
        return view('auth.profile', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $rules = [
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:20'],
        ];

        $messages = [
            'name.required'                     => 'يرجى إدخال اسم المستخدم.',
            'email.required'                    => 'يرجى إدخال البريد الإلكتروني.',
            'email.unique'                      => 'هذا البريد الإلكتروني مستخدم بالفعل.',
            'current_password.required_with'    => 'يرجى إدخال كلمة المرور الحالية لتغيير كلمة المرور.',
            'current_password.current_password' => 'كلمة المرور الحالية غير صحيحة.',
            'password.min'                      => 'يجب ألا تقل كلمة المرور الجديدة عن 6 أحرف.',
            'password.confirmed'                => 'تأكيد كلمة المرور غير متطابق.',
        ];

        if ($request->filled('password')) {
            $rules['current_password'] = ['required_with:password', 'current_password'];
            $rules['password']         = ['required', 'min:6', 'confirmed'];
        }

        $validated = $request->validate($rules, $messages);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'] ?? null;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
            $user->must_change_password = false;
        }

        $user->save();

        audit_log('update_profile', 'auth', $user, "تحديث بيانات الملف الشخصي وكلمة المرور للمستخدم {$user->name}");

        return back()->with('success', 'تم تحديث بياناتك الشخصية وكلمة المرور بنجاح.');
    }

    public function showChangePassword()
    {
        return view('auth.change_password');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password'      => ['required', 'current_password'],
            'password'              => ['required', 'min:6', 'confirmed'],
        ], [
            'current_password.required'         => 'يرجى إدخال كلمة المرور الحالية.',
            'current_password.current_password' => 'كلمة المرور الحالية غير صحيحة.',
            'password.required'                 => 'يرجى إدخال كلمة المرور الجديدة.',
            'password.min'                      => 'يجب ألا تقل كلمة المرور عن 6 أحرف.',
            'password.confirmed'                => 'تأكيد كلمة المرور غير متطابق.',
        ]);

        $user = Auth::user();
        $user->password = Hash::make($request->password);
        $user->must_change_password = false;
        $user->save();

        audit_log('change_password', 'auth', $user, "تغيير كلمة المرور للمستخدم {$user->name}");

        return redirect()->route('dashboard')->with('success', 'تم تغيير كلمة المرور بنجاح.');
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            audit_log('logout', 'auth', $user, "تسجيل خروج المستخدم {$user->name}");
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'تم تسجيل الخروج بنجاح.');
    }

    public function updateThemePreference(Request $request)
    {
        $mode = $request->input('theme_mode', 'light');
        if (Auth::check()) {
            $user = Auth::user();
            $user->theme_mode = $mode;
            $user->save();
        }
        return response()->json(['success' => true]);
    }
}
