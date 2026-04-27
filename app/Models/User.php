<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'nis',
        'school',
        'tingkat',
        'password',
        'role',
        'status',
        'expired_at',
        'is_verified',
        'subscription_status',
        'subscription_expired_at',
        'profile_photo',
        'theme',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'expired_at' => 'date',
            'subscription_expired_at' => 'date',
        ];
    }

    public function hasActiveSubscription(): bool
    {
        if (($this->role ?? null) !== 'siswa') {
            return true;
        }

        $siswaId = $this->siswa?->id;
        if (!$siswaId) {
            return false;
        }

        $latestPaidExpiredAt = Pembayaran::query()
            ->where('siswa_id', $siswaId)
            ->where('status', 'berhasil')
            ->whereNotNull('expired_at')
            ->max('expired_at');

        if (!$latestPaidExpiredAt) {
            return false;
        }

        return now()->startOfDay()->lte(Carbon::parse($latestPaidExpiredAt)->startOfDay());
    }

    public function isSiswaBiodataComplete(): bool
    {
        if (($this->role ?? null) !== 'siswa') {
            return true;
        }

        $requiredUserFields = [
            'name' => $this->name,
            'email' => $this->email,
            'nis' => $this->nis,
            'school' => $this->school,
            'tingkat' => $this->tingkat,
        ];

        foreach ($requiredUserFields as $value) {
            if (!is_string($value) || trim($value) === '' || trim($value) === '-') {
                return false;
            }
        }

        $noHp = trim((string) ($this->siswa?->no_hp ?? ''));
        return $noHp !== '' && $noHp !== '-';
    }

    public function syncSiswaAccountStatus(): void
    {
        if (($this->role ?? null) !== 'siswa') {
            return;
        }

        $isBiodataComplete = $this->isSiswaBiodataComplete();
        $resolvedExpiredAt = $this->expired_at ?: $this->subscription_expired_at;

        if ($isBiodataComplete) {
            // Jika biodata sudah lengkap tapi belum punya masa aktif, aktifkan 1 bulan sejak pengisian biodata.
            if (!$resolvedExpiredAt) {
                $resolvedExpiredAt = Carbon::today()->addMonthNoOverflow();
            } else {
                $resolvedExpiredAt = Carbon::parse($resolvedExpiredAt)->startOfDay();
            }

            // Jika ada pembayaran berhasil yang lebih jauh, utamakan tanggal pembayaran.
            $latestPaidExpiredAt = null;
            $siswaId = $this->siswa?->id;
            if ($siswaId) {
                $latestPaidExpiredAt = Pembayaran::query()
                    ->where('siswa_id', $siswaId)
                    ->where('status', 'berhasil')
                    ->whereNotNull('expired_at')
                    ->max('expired_at');
            }

            if ($latestPaidExpiredAt) {
                $paidExpiredAt = Carbon::parse($latestPaidExpiredAt)->startOfDay();
                if ($paidExpiredAt->gt($resolvedExpiredAt)) {
                    $resolvedExpiredAt = $paidExpiredAt;
                }
            }
        }

        $hasActiveSubscription = $resolvedExpiredAt
            ? now()->startOfDay()->lte(Carbon::parse($resolvedExpiredAt)->startOfDay())
            : false;

        $payload = [
            'status' => $isBiodataComplete ? 'aktif' : 'tidak_aktif',
            'is_verified' => $isBiodataComplete,
            'subscription_status' => $hasActiveSubscription ? 'aktif' : 'nonaktif',
        ];

        if ($isBiodataComplete && $resolvedExpiredAt) {
            $payload['expired_at'] = Carbon::parse($resolvedExpiredAt)->toDateString();
            $payload['subscription_expired_at'] = Carbon::parse($resolvedExpiredAt)->toDateString();
        }

        $this->update($payload);
    }

    public function siswa()
    {
        return $this->hasOne(Siswa::class);
    }

    public function pengajar()
    {
        return $this->hasOne(Pengajar::class);
    }

    public function studySchedules(): HasMany
    {
        return $this->hasMany(StudySchedule::class);
    }
}
