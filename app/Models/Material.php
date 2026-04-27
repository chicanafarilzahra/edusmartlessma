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
        $parts = parse_url($url);
        $host = $parts['host'] ?? '';
        $path = $parts['path'] ?? '';

        if (str_contains($host, 'youtu.be')) {
            $videoId = ltrim($path, '/');
        } else {
            parse_str($parts['query'] ?? '', $query);
            $videoId = $query['v'] ?? '';
        }

        if (!$videoId) {
            return null;
        }

        return 'https://www.youtube.com/embed/' . $videoId;
    }
}
