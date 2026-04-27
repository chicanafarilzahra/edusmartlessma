<?php

namespace App\Http\Controllers;

use App\Models\StudySchedule;
use Illuminate\Contracts\View\View;

class ScheduleController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

        $schedules = StudySchedule::query()
            ->with('material')
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('day');

        $weeklySchedules = collect($days)->map(function (string $day) use ($schedules) {
            $item = $schedules->get($day);
            if ($item) {
                return [
                    'day' => $day,
                    'status' => $item->status,
                    'material_title' => $item->material?->title ?? 'Materi tidak ditemukan',
                    'material_id' => $item->material_id,
                    'can_start' => $item->status !== 'belum_tersedia' && $item->material_id,
                ];
            }

            return [
                'day' => $day,
                'status' => 'belum_tersedia',
                'material_title' => 'Belum tersedia',
                'material_id' => null,
                'can_start' => false,
            ];
        })->values();

        return view('schedule.index', [
            'weeklySchedules' => $weeklySchedules,
        ]);
    }
}

