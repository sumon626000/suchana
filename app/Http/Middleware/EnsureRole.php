<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $isAdminArea = $request->is('admin') || $request->is('admin/*');
        $guard = $isAdminArea ? 'admin' : 'web';
        $user = Auth::guard($guard)->user();

        if (! $user) {
            return $isAdminArea
                ? redirect()->route('admin.login')
                : redirect()->route('login');
        }

        if (! $user->is_active) {
            Auth::guard($guard)->logout();

            return redirect()
                ->route($isAdminArea ? 'admin.login' : 'login')
                ->withErrors(['login' => 'Your account is inactive.']);
        }

        if (! in_array($user->role, $roles, true)) {
            if ($request->expectsJson()) {
                abort(403, 'Unauthorized access.');
            }

            if ($isAdminArea) {
                Auth::guard('admin')->logout();

                return redirect()->route('admin.login')->withErrors([
                    'login' => 'শুধুমাত্র অ্যাডমিন অ্যাকাউন্ট দিয়ে অ্যাডমিন প্যানেলে প্রবেশ করা যায়।',
                ]);
            }

            // Web area: never send people into /admin from a user-page mismatch.
            if ($user->role === 'admin') {
                Auth::guard('web')->logout();

                return redirect()->route('admin.login')->with(
                    'error',
                    'অ্যাডমিন অ্যাকাউন্ট শুধু অ্যাডমিন লগইন পেজ দিয়ে ব্যবহার করুন।'
                );
            }

            if ($user->role === 'trainer') {
                return redirect()->route('trainer.dashboard')->with(
                    'error',
                    'এই পেজটি আপনার রোলের জন্য নয়।'
                );
            }

            return redirect()->route('home')->with(
                'error',
                $user->role === 'student'
                    ? 'এই পেজটি শুধু প্রশিক্ষকদের জন্য।'
                    : 'আবেদন ফর্মটি শুধু শিক্ষার্থী অ্যাকাউন্টের জন্য। শিক্ষার্থী দিয়ে লগইন করুন।'
            );
        }

        return $next($request);
    }
}
