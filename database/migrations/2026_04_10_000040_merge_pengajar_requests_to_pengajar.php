<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pengajar_requests')) {
            return;
        }

        $requests = DB::table('pengajar_requests')->get();
        foreach ($requests as $request) {
            $user = DB::table('users')->where('email', $request->email)->first();
            if (!$user) {
                $userId = DB::table('users')->insertGetId([
                    'name' => $request->name,
                    'email' => $request->email,
                    'password' => Hash::make(Str::random(32)),
                    'role' => 'pengajar',
                    'is_verified' => $request->status === 'approved',
                    'created_at' => $request->created_at ?? now(),
                    'updated_at' => $request->updated_at ?? now(),
                ]);
            } else {
                $userId = $user->id;
            }

            $mapelId = null;
            if (!empty($request->mapel)) {
                $mapelId = DB::table('mata_pelajaran')
                    ->whereRaw('LOWER(nama_mapel) = ?', [strtolower($request->mapel)])
                    ->value('id');
            }

            $statusMap = [
                'pending' => 'pending',
                'approved' => 'accepted',
                'rejected' => 'rejected',
            ];
            $status = $statusMap[$request->status] ?? 'pending';

            $exists = DB::table('pengajar')->where('user_id', $userId)->exists();
            if (!$exists) {
                DB::table('pengajar')->insert([
                    'user_id' => $userId,
                    'no_hp' => $request->no_hp ?? '-',
                    'status' => $status,
                    'mata_pelajaran_id' => $mapelId,
                    'tingkat' => $request->tingkat,
                    'cv_path' => $request->cv_path,
                    'created_at' => $request->created_at ?? now(),
                    'updated_at' => $request->updated_at ?? now(),
                ]);
            }
        }

        Schema::dropIfExists('pengajar_requests');
    }

    public function down(): void
    {
        // No rollback to recreate pengajar_requests, data already merged.
    }
};
