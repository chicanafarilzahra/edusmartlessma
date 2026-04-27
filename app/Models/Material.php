<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Material extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'subject_id',
        'title',
        'video_url',
        'ppt_file',
        'description',
        'type',
        'semester',
        'mapel',
        'kelas',
        'file_path',
        'youtube_link',
    ];

    protected $appends = [
        'youtube_embed_url',
    ];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function studySchedules(): HasMany
    {
        return $this->hasMany(StudySchedule::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function getYoutubeEmbedUrlAttribute(): ?string
    {
        $sourceUrl = $this->video_url ?: $this->youtube_link;

        if (!$sourceUrl) {
            return null;
        }

        $url = trim($sourceUrl);
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $host = preg_replace('/^www\./', '', $host);
        $path = trim((string) ($parts['path'] ?? ''), '/');
        $segments = $path === '' ? [] : explode('/', $path);
        $videoId = '';

        if ($host === 'youtu.be') {
            $videoId = (string) ($segments[0] ?? '');
        } elseif (in_array($host, ['youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com'], true)) {
            parse_str($parts['query'] ?? '', $query);
            $videoId = (string) ($query['v'] ?? '');
            if ($videoId === '' && count($segments) >= 2 && in_array($segments[0], ['embed', 'shorts', 'live'], true)) {
                $videoId = (string) $segments[1];
            }
        }

        if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId)) {
            return null;
        }

        return 'https://www.youtube.com/embed/' . $videoId;
    }
}
