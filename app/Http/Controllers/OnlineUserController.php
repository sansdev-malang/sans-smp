<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OnlineUserController extends Controller
{
    private function ensureSuperAdmin(): void
    {
        $user = auth()->user();
        $isSuper = $user && ($user->hasRole('super_admin') || $user->role === 'superadmin');
        abort_unless($isSuper, 403, 'Hanya Super Admin yang berhak memantau pengguna online.');
    }

    public function index(Request $request)
    {
        $this->ensureSuperAdmin();

        $allowedWindows = [
            5 => '5 Mnt',
            15 => '15 Mnt',
            30 => '30 Mnt',
            60 => '1 Jam',
            1440 => '24 Jam',
        ];

        $minutes = (int) $request->query('minutes', 5);
        if (! array_key_exists($minutes, $allowedWindows)) {
            $minutes = 5;
        }

        $search = trim((string) $request->query('search', ''));
        $isAjax = $request->wantsJson() || $request->boolean('ajax');

        $payload = $this->fetchUnitOnlineSessions(
            $minutes,
            $isAjax ? $search : null,
            session()->getId()
        );

        if ($isAjax) {
            return response()->json([
                'success' => true,
                'minutes' => $minutes,
                'search' => $search,
                'data' => $payload,
            ]);
        }

        return mobile_view('online-users.index', [
            'sessions' => $payload['sessions'],
            'stats' => $payload['stats'],
            'unitLabel' => strtoupper((string) config('app.school_unit', 'SMP')),
            'minutes' => $minutes,
            'allowedWindows' => $allowedWindows,
            'search' => $search,
        ]);
    }

    public function forceLogout(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'session_id' => 'nullable|string|max:120',
            'user_id' => 'nullable|integer',
        ]);

        $currentSessionId = session()->getId();
        $sessionId = trim((string) ($validated['session_id'] ?? ''));
        $userId = isset($validated['user_id']) ? (int) $validated['user_id'] : 0;

        if ($sessionId !== '' && hash_equals($currentSessionId, $sessionId)) {
            return redirect()->back()->with('error', 'Tidak dapat memutus sesi aktif yang sedang Anda gunakan saat ini.');
        }

        if ($sessionId !== '') {
            $deleted = DB::table('sessions')->where('id', $sessionId)->delete();
        } elseif ($userId > 0) {
            $deleted = DB::table('sessions')
                ->where('user_id', $userId)
                ->where('id', '!=', $currentSessionId)
                ->delete();
        } else {
            return redirect()->back()->with('error', 'Parameter sesi tidak valid.');
        }

        $msg = $deleted > 0
            ? "Berhasil mengeluarkan {$deleted} sesi aktif."
            : 'Sesi sudah berakhir atau tidak ditemukan.';

        return redirect()
            ->route('online-users.index', array_filter([
                'minutes' => $request->input('minutes'),
                'search' => $request->input('search'),
            ], fn ($v) => $v !== null && $v !== ''))
            ->with('success', $msg);
    }

    public function fetchUnitOnlineSessions(int $minutes = 5, ?string $search = null, ?string $currentSessionId = null): array
    {
        $minutes = max(1, min(1440, $minutes));
        $now = Carbon::now('Asia/Jakarta');
        $nowTs = $now->timestamp;
        $cutoffTs = $nowTs - ($minutes * 60);

        $rows = DB::table('sessions as s')
            ->join('users as u', 'u.id', '=', 's.user_id')
            ->leftJoin('employees as e', 'e.id', '=', 'u.employee_id')
            ->whereNotNull('s.user_id')
            ->where('s.last_activity', '>=', $cutoffTs)
            ->orderByDesc('s.last_activity')
            ->select([
                's.id as session_id',
                's.user_id',
                'u.name',
                'u.email',
                'u.role',
                'u.employee_id',
                'e.id as emp_id',
                'e.status as emp_status',
                'e.notes as emp_notes',
                's.ip_address',
                's.user_agent',
                's.last_activity',
            ])
            ->get();

        $sessions = [];
        $sessionPerUser = [];
        $ipsPerUser = [];

        foreach ($rows as $row) {
            $uid = (int) $row->user_id;
            $sessionPerUser[$uid] = ($sessionPerUser[$uid] ?? 0) + 1;
            $ipVal = trim((string) ($row->ip_address ?? ''));
            if ($ipVal !== '' && $ipVal !== '-') {
                $ipsPerUser[$uid][$ipVal] = true;
            }
        }

        foreach ($rows as $row) {
            $uid = (int) $row->user_id;
            $lastTs = (int) $row->last_activity;
            $secondsAgo = max(0, $nowTs - $lastTs);
            $ua = (string) ($row->user_agent ?? '');
            $parsedUa = self::parseUserAgent($ua);
            $sessionId = (string) $row->session_id;
            $role = (string) ($row->role ?? '');
            $hasLink = ! empty($row->employee_id);
            $empExists = $hasLink && ($row->emp_id !== null);
            $empStatus = $row->emp_status ? (string) $row->emp_status : null;
            $empNotes = $row->emp_notes ? (string) $row->emp_notes : null;
            $ipCount = count($ipsPerUser[$uid] ?? []);

            $flags = self::detectSessionAnomalies([
                'role' => $role,
                'has_employee_link' => $hasLink,
                'employee_exists' => $empExists,
                'employee_status' => $empStatus,
                'employee_notes' => $empNotes,
                'user_agent' => $ua,
            ], $ipCount);

            $sessions[] = [
                'session_id' => $sessionId,
                'user_id' => $uid,
                'name' => (string) $row->name,
                'email' => (string) $row->email,
                'role' => $role,
                'role_label' => self::formatRoleLabel($role),
                'ip_address' => (string) ($row->ip_address ?? '-'),
                'user_agent' => $ua,
                'device_type' => $parsedUa['device_type'],
                'device_label' => $parsedUa['device_label'],
                'os' => $parsedUa['os'],
                'browser' => $parsedUa['browser'],
                'device_summary' => $parsedUa['summary'],
                'last_activity' => $lastTs,
                'last_activity_wib' => $lastTs > 0
                    ? Carbon::createFromTimestamp($lastTs, 'Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB'
                    : '-',
                'seconds_ago' => $secondsAgo,
                'last_seen_human' => self::formatSecondsAgo($secondsAgo),
                'is_live_online' => $secondsAgo <= 300,
                'is_current_session' => $currentSessionId !== null && $sessionId !== '' && hash_equals($currentSessionId, $sessionId),
                'user_session_count' => $sessionPerUser[$uid] ?? 1,
                'user_ip_count' => $ipCount,
                'anomaly_flags' => $flags,
                'is_suspicious' => count($flags) > 0,
            ];
        }

        $filtered = collect($sessions);
        if ($search !== null && trim($search) !== '') {
            $q = mb_strtolower(trim($search));
            $filtered = $filtered->filter(function ($s) use ($q) {
                return str_contains(mb_strtolower($s['name']), $q)
                    || str_contains(mb_strtolower($s['email']), $q)
                    || str_contains(mb_strtolower($s['role_label']), $q)
                    || str_contains(mb_strtolower($s['ip_address']), $q)
                    || str_contains(mb_strtolower($s['device_summary']), $q);
            });
        }

        $sorted = $filtered->values();

        return [
            'sessions' => $sorted->all(),
            'stats' => [
                'total_sessions' => $sorted->count(),
                'unique_users' => $sorted->pluck('user_id')->unique()->count(),
                'desktop_count' => $sorted->where('device_type', 'desktop')->count(),
                'mobile_count' => $sorted->whereIn('device_type', ['mobile', 'tablet'])->count(),
                'suspicious_count' => $sorted->where('is_suspicious', true)->count(),
                'checked_at' => $now->format('H:i:s') . ' WIB',
            ],
        ];
    }

    public static function parseUserAgent(string $ua): array
    {
        if (trim($ua) === '') {
            return [
                'device_type' => 'unknown',
                'device_label' => 'Tidak Diketahui',
                'os' => '-',
                'browser' => '-',
                'summary' => 'Perangkat Tidak Diketahui',
            ];
        }

        $isTablet = preg_match('/iPad|Tablet|PlayBook|Silk/i', $ua) === 1
            || (preg_match('/Android/i', $ua) === 1 && preg_match('/Mobile/i', $ua) !== 1);
        $isMobile = ! $isTablet && preg_match('/Mobile|iPhone|iPod|Android.*Mobile|Windows Phone|BlackBerry/i', $ua) === 1;

        if ($isTablet) {
            $deviceType = 'tablet';
            $deviceLabel = 'Tablet';
        } elseif ($isMobile) {
            $deviceType = 'mobile';
            $deviceLabel = 'HP / Mobile';
        } elseif (preg_match('/Windows|Macintosh|Mac OS X|Linux|X11|CrOS/i', $ua) === 1) {
            $deviceType = 'desktop';
            $deviceLabel = 'Desktop / Laptop';
        } else {
            $deviceType = 'unknown';
            $deviceLabel = 'Perangkat Lain';
        }

        $os = match (true) {
            preg_match('/iPhone/i', $ua) === 1 => 'iOS (iPhone)',
            preg_match('/iPad/i', $ua) === 1 => 'iPadOS',
            preg_match('/Android\s*([0-9\.]+)?/i', $ua, $m) === 1 => ! empty($m[1]) ? 'Android ' . $m[1] : 'Android',
            preg_match('/Windows NT 10\.0/i', $ua) === 1 => 'Windows 10/11',
            preg_match('/Windows NT 6\./i', $ua) === 1 => 'Windows',
            preg_match('/Mac OS X/i', $ua) === 1 => 'macOS',
            preg_match('/CrOS/i', $ua) === 1 => 'ChromeOS',
            preg_match('/Linux/i', $ua) === 1 => 'Linux',
            default => 'OS Lain',
        };

        $browser = match (true) {
            preg_match('/Edg(?:A|iOS)?\/([0-9\.]+)/i', $ua, $m) === 1 => 'Edge ' . explode('.', $m[1])[0],
            preg_match('/OPR\/([0-9\.]+)/i', $ua, $m) === 1 => 'Opera ' . explode('.', $m[1])[0],
            preg_match('/SamsungBrowser\/([0-9\.]+)/i', $ua, $m) === 1 => 'Samsung Browser ' . explode('.', $m[1])[0],
            preg_match('/Firefox\/([0-9\.]+)/i', $ua, $m) === 1 => 'Firefox ' . explode('.', $m[1])[0],
            preg_match('/CriOS\/([0-9\.]+)/i', $ua, $m) === 1 => 'Chrome iOS ' . explode('.', $m[1])[0],
            preg_match('/Chrome\/([0-9\.]+)/i', $ua, $m) === 1 => 'Chrome ' . explode('.', $m[1])[0],
            preg_match('/Safari\/([0-9\.]+)/i', $ua) === 1 && preg_match('/Version\/([0-9\.]+)/i', $ua, $vm) === 1 => 'Safari ' . explode('.', $vm[1])[0],
            preg_match('/Safari/i', $ua) === 1 => 'Safari',
            preg_match('/okhttp|Dalvik|CFNetwork/i', $ua) === 1 => 'App / Client',
            default => 'Browser Lain',
        };

        return [
            'device_type' => $deviceType,
            'device_label' => $deviceLabel,
            'os' => $os,
            'browser' => $browser,
            'summary' => "{$deviceLabel} • {$os} • {$browser}",
        ];
    }

    public static function formatRoleLabel(string $role): string
    {
        return match (strtolower(trim($role))) {
            'super_admin', 'superadmin' => 'Super Admin',
            'admin_paud' => 'Admin PAUD',
            'admin_sd' => 'Admin SD',
            'admin_smp' => 'Admin SMP',
            'kepala_sekolah' => 'Kepala Sekolah',
            'waka' => 'Waka',
            'pimpinan' => 'Pimpinan',
            'manajemen' => 'Manajemen',
            'employee' => 'Pegawai / Guru',
            'guru' => 'Guru',
            'wali_kelas' => 'Wali Kelas',
            '' => 'User',
            default => ucwords(str_replace('_', ' ', $role)),
        };
    }

    public static function formatSecondsAgo(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds <= 10 ? 'Baru saja' : "{$seconds} dtk lalu";
        }
        $minutes = intdiv($seconds, 60);
        if ($minutes < 60) {
            return "{$minutes} mnt lalu";
        }
        $hours = intdiv($minutes, 60);
        $remMin = $minutes % 60;

        return $remMin > 0 ? "{$hours}j {$remMin}m lalu" : "{$hours} jam lalu";
    }

    public static function detectSessionAnomalies(array $sess, int $ipCount = 1): array
    {
        $flags = [];
        $role = strtolower(trim((string) ($sess['role'] ?? '')));
        $systemAdminRoles = ['super_admin', 'superadmin', 'admin_paud', 'admin_sd', 'admin_smp'];
        $knownRoles = array_merge($systemAdminRoles, ['kepala_sekolah', 'waka', 'pimpinan', 'manajemen', 'employee', 'guru', 'wali_kelas']);

        if ($role === '' || ! in_array($role, $knownRoles, true)) {
            $flags[] = [
                'code' => 'unknown_role',
                'label' => 'Role Tidak Dikenal',
                'level' => 'high',
            ];
        }

        $hasLink = ! empty($sess['has_employee_link']);
        $empExists = ! empty($sess['employee_exists']);
        $empStatus = strtolower(trim((string) ($sess['employee_status'] ?? '')));
        $empNotes = trim((string) ($sess['employee_notes'] ?? ''));

        if ($hasLink) {
            if (! $empExists
                || in_array($empStatus, ['inactive', 'nonaktif', '0', 'false'], true)
                || str_starts_with($empNotes, '[Mutasi] Dipindahkan')) {
                $flags[] = [
                    'code' => 'inactive_employee',
                    'label' => 'Pegawai Nonaktif / Mutasi',
                    'level' => 'high',
                ];
            }
        } elseif (! in_array($role, $systemAdminRoles, true)) {
            $flags[] = [
                'code' => 'unlinked_account',
                'label' => 'Tanpa Profil Pegawai',
                'level' => 'high',
            ];
        }

        $ua = trim((string) ($sess['user_agent'] ?? ''));
        if ($ua === '' || preg_match('/\b(curl|wget|python-requests|python-urllib|aiohttp|postmanruntime|insomnia|headlesschrome|phantomjs|selenium|playwright|puppeteer|scrapy|bot|spider|crawler)\b/i', $ua) === 1) {
            $flags[] = [
                'code' => 'bot_user_agent',
                'label' => 'Bot / Klien Tidak Wajar',
                'level' => 'high',
            ];
        }

        if ($ipCount > 1) {
            $flags[] = [
                'code' => 'multi_ip',
                'label' => "Multi-IP ({$ipCount} IP)",
                'level' => 'medium',
            ];
        }

        return $flags;
    }
}
