<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    /**
     * Direct login as the primary admin of the given school.
     */
    public function loginSchool(Request $request, School $school): RedirectResponse
    {
        $admin = $school->users()
            ->where('role', 'admin')
            ->orderBy('id')
            ->first();

        if (!$admin) {
            return back()->with('error', "Sekolah {$school->name} belum memiliki akun admin. Silakan tambahkan admin terlebih dahulu.");
        }

        return $this->performImpersonation($request, $school, $admin);
    }

    /**
     * Direct login as a specific admin user of the given school.
     */
    public function loginAdmin(Request $request, School $school, User $admin): RedirectResponse
    {
        if ((int) $admin->school_id !== (int) $school->id || $admin->role !== 'admin') {
            abort(404);
        }

        return $this->performImpersonation($request, $school, $admin);
    }

    /**
     * Restore the original super_admin session after direct login.
     */
    public function leave(Request $request): RedirectResponse
    {
        $impersonatorId = $request->session()->pull('impersonator_id');
        $request->session()->forget('impersonated_school_name');

        if (!$impersonatorId) {
            return redirect()->route('dashboard');
        }

        $superAdmin = User::where('id', $impersonatorId)
            ->where('role', 'super_admin')
            ->first();

        if (!$superAdmin) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Sesi Super Admin tidak ditemukan.',
            ]);
        }

        Auth::login($superAdmin);
        $request->session()->regenerate();

        return redirect()
            ->route('super-admin.schools.index')
            ->with('success', 'Kembali ke akun Super Admin.');
    }

    /**
     * Switch the authenticated session to the target school admin while preserving super_admin ID.
     */
    private function performImpersonation(Request $request, School $school, User $admin): RedirectResponse
    {
        $superAdmin = $request->user();
        if (!$superAdmin || !$superAdmin->isSuperAdmin()) {
            abort(403);
        }

        $request->session()->put([
            'impersonator_id' => $superAdmin->id,
            'impersonated_school_name' => $school->name,
        ]);

        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()
            ->route('dashboard')
            ->with('success', "Login langsung sebagai admin {$school->name} ({$admin->full_name}).");
    }
}
