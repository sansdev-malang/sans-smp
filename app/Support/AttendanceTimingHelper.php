<?php

namespace App\Support;

use Carbon\Carbon;

class AttendanceTimingHelper
{
    public static function isShiftExempt(array $emp, array $detail = []): bool
    {
        $shiftName = strtolower((string) ($detail['shift_name'] ?? ''));
        $empPosition = strtolower((string) ($emp['position'] ?? $emp['subject_position'] ?? ''));

        return (str_contains($shiftName, 'shift') && ! str_contains($shiftName, 'reguler'))
            || str_contains($empPosition, 'keamanan')
            || str_contains($empPosition, 'satpam')
            || str_contains($empPosition, 'security')
            || str_contains($empPosition, 'mart')
            || str_contains($empPosition, 'toko')
            || str_contains($empPosition, 'salehmart');
    }

    public static function enrichDetail(string $dateStr, array $detail, array $emp = []): array
    {
        if (isset($detail['check_in_color'], $detail['check_out_color'], $detail['is_early_checkout'])) {
            return $detail;
        }

        $status = (string) ($detail['status'] ?? '');
        $leaveType = strtolower((string) ($detail['leave_type'] ?? ''));
        $isForgiven = ! empty($detail['is_reward'])
            || $status === 'Reward Libur'
            || str_contains($leaveType, 'dinas')
            || str_contains($leaveType, 'kedinasan')
            || str_contains(strtolower($status), 'dinas');

        $checkIn = isset($detail['check_in']) ? trim((string) $detail['check_in']) : null;
        $checkOut = isset($detail['check_out']) ? trim((string) $detail['check_out']) : null;
        $shiftStart = isset($detail['shift_start']) ? trim((string) $detail['shift_start']) : null;
        $shiftEnd = isset($detail['shift_end']) ? trim((string) $detail['shift_end']) : null;

        $inTime = ($checkIn && preg_match('/^\d{2}:\d{2}/', $checkIn)) ? substr($checkIn, 0, 5) : null;
        $outTime = ($checkOut && preg_match('/^\d{2}:\d{2}/', $checkOut)) ? substr($checkOut, 0, 5) : null;
        $startTime = ($shiftStart && preg_match('/^\d{2}:\d{2}/', $shiftStart)) ? substr($shiftStart, 0, 5) : null;
        $endTime = ($shiftEnd && preg_match('/^\d{2}:\d{2}/', $shiftEnd)) ? substr($shiftEnd, 0, 5) : null;

        $isPicket = ! empty($detail['is_picket']);
        $isLate = ! empty($detail['is_late']);
        $isRedLate = ! empty($detail['is_red_late']);
        $lateMinutes = (int) ($detail['late_minutes'] ?? 0);
        $earlyMinutes = (int) ($detail['early_minutes'] ?? 0);

        if ($inTime && ! $isForgiven && $startTime) {
            $expectedIn = Carbon::parse($dateStr . ' ' . $startTime . ':00', 'Asia/Jakarta')->second(0);
            $actualIn = Carbon::parse($dateStr . ' ' . $inTime . ':00', 'Asia/Jakarta')->second(0);

            if ($actualIn->gt($expectedIn)) {
                $isLate = true;
                $lateMinutes = max($lateMinutes, (int) $expectedIn->diffInMinutes($actualIn));
                $redLateThreshold = ($isPicket
                    ? $expectedIn->copy()->addMinutes(25)
                    : Carbon::parse($dateStr . ' 07:25:00', 'Asia/Jakarta'))->second(0);

                if (! self::isShiftExempt($emp, $detail) && $actualIn->gt($redLateThreshold)) {
                    $isRedLate = true;
                }
            } else {
                $isLate = false;
                $isRedLate = false;
                $lateMinutes = 0;
                $earlyMinutes = max($earlyMinutes, (int) $actualIn->diffInMinutes($expectedIn));
            }
        } elseif ($isForgiven) {
            $isLate = false;
            $isRedLate = false;
            $lateMinutes = 0;
        }

        $isEarlyCheckout = ! empty($detail['is_early_checkout']);
        $earlyCheckoutMinutes = (int) ($detail['early_checkout_minutes'] ?? 0);

        if ($outTime && ! $isForgiven && $endTime && (! array_key_exists('is_early_checkout', $detail) || ($isEarlyCheckout && $earlyCheckoutMinutes === 0))) {
            $expectedOut = Carbon::parse($dateStr . ' ' . $endTime . ':00', 'Asia/Jakarta')->second(0);
            $actualOut = Carbon::parse($dateStr . ' ' . $outTime . ':00', 'Asia/Jakarta')->second(0);

            if ($startTime && $startTime > $endTime) {
                $expectedOut->addDay();
                if ($outTime < $startTime) {
                    $actualOut->addDay();
                }
            }

            if ($actualOut->lt($expectedOut)) {
                $isEarlyCheckout = true;
                $earlyCheckoutMinutes = (int) $actualOut->diffInMinutes($expectedOut);
            }
        }

        $detail['is_late'] = $isLate;
        $detail['is_red_late'] = $isRedLate;
        $detail['late_minutes'] = $lateMinutes;
        $detail['early_minutes'] = $earlyMinutes;
        $detail['is_early_checkout'] = $isEarlyCheckout;
        $detail['early_checkout_minutes'] = $earlyCheckoutMinutes;
        $detail['check_in_color'] = ! $inTime
            ? 'slate'
            : ($isRedLate ? 'rose' : ($isLate ? 'orange' : 'emerald'));
        $detail['check_out_color'] = $isEarlyCheckout ? 'rose' : 'slate';

        return $detail;
    }
}
