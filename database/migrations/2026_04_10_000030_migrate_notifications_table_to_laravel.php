<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('notifications') && Schema::hasColumn('notifications', 'user_id')) {
            Schema::rename('notifications', 'legacy_notifications');
        }

        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('legacy_notifications')) {
            $legacyRows = DB::table('legacy_notifications')->get();
            foreach ($legacyRows as $row) {
                DB::table('notifications')->insert([
                    'id' => (string) Str::uuid(),
                    'type' => 'App\\Notifications\\SimpleDatabaseNotification',
                    'notifiable_type' => 'App\\Models\\User',
                    'notifiable_id' => $row->user_id,
                    'data' => json_encode([
                        'title' => $row->title,
                        'message' => $row->message,
                        'action_url' => null,
                        'action_text' => null,
                    ]),
                    'read_at' => $row->is_read ? ($row->updated_at ?? now()) : null,
                    'created_at' => $row->created_at ?? now(),
                    'updated_at' => $row->updated_at ?? now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('legacy_notifications')) {
            Schema::drop('legacy_notifications');
        }

        Schema::dropIfExists('notifications');
    }
};
