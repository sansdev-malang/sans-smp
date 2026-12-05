<?php

namespace App\Http\Middleware;

use App\Models\Employee;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmployeeAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()?->employee_id) {
            $employee = Employee::find(Auth::user()->employee_id);
            if ($employee && strtolower(trim((string) $employee->status)) === 'inactive') {
                $msg = 'Akun pegawai Anda berstatus Nonaktif dan tidak dapat digunakan lagi.';
                if (! empty($employee->notes) && preg_match('/\[Mutasi\]\s*([^\r\n]+)/i', $employee->notes, $matches)) {
                    $msg = trim($matches[1]) . ' Silakan login melalui portal unit tujuan.';
                }

                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json(['message' => $msg], 403);
                }

                return redirect()->route('login')->withErrors(['email' => $msg]);
            }
        }

        return $next($request);
    }
}
