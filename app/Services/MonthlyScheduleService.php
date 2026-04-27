<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class MonthlyScheduleService
{
    private function resolveDayOfWeek(string $hari): int
    {
        $map = [
            'Senin' => Carbon::MONDAY,
            'Selasa' => Carbon::TUESDAY,
            'Rabu' => Carbon::WEDNESDAY,
            'Kamis' => Carbon::THURSDAY,
            'Jumat' => Carbon::FRIDAY,
            'Sabtu' => Carbon::SATURDAY,
            'Minggu' => Carbon::SUNDAY,
        ];

        return $map[$hari] ?? Carbon::MONDAY;
    }

    public function ensureMonthGenerated(Carbon $month): void
    {
        $start = $month->copy()->startOfMonth()->startOfDay();
        $end = $month->copy()->endOfMonth()->endOfDay();

        $templates = DB::table('jadwal as j')
            ->join('kelas as k', 'j.kelas_id', '=', 'k.id')
            ->join('pengajar as p', 'k.pengajar_id', '=', 'p.id')
            ->where('p.status', 'accepted')
            ->select('j.kelas_id', 'j.hari', 'j.jam_mulai', 'j.jam_selesai', 'k.pengajar_id')
            ->get();

        if ($templates->isEmpty()) {
            return;
        }

        $availabilityRows = DB::table('pengajar_availabilities')
            ->whereIn('pengajar_id', $templates->pluck('pengajar_id')->unique()->all())
            ->where('is_active', true)
            ->get()
            ->groupBy('pengajar_id');

        $rows = [];
        foreach ($templates as $template) {
            $availabilities = $availabilityRows->get($template->pengajar_id, collect());
            if ($availabilities->isNotEmpty()) {
                $isAvailable = $availabilities->first(function ($availability) use ($template) {
                    $sameDay = $availability->hari === $template->hari;
                    $startsBefore = (string) $availability->jam_mulai <= (string) $template->jam_mulai;
                    $endsAfter = (string) $availability->jam_selesai >= (string) $template->jam_selesai;
                    return $sameDay && $startsBefore && $endsAfter;
                });

                if (!$isAvailable) {
                    continue;
                }
            }

            $targetDow = $this->resolveDayOfWeek((string) $template->hari);
            $cursor = $start->copy();
            while ($cursor->dayOfWeek !== $targetDow) {
                $cursor->addDay();
            }

            while ($cursor->lte($end)) {
                $rows[] = [
                    'kelas_id' => $template->kelas_id,
                    'tanggal' => $cursor->toDateString(),
                    'jam_mulai' => $template->jam_mulai,
                    'jam_selesai' => $template->jam_selesai,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $cursor->addWeek();
            }
        }

        if (count($rows) === 0) {
            return;
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('jadwal_bulanan')->insertOrIgnore($chunk);
        }
    }
}
