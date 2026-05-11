<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class Lesson extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id',
        'title',
        'description',
        'video_url',
        'duration_seconds',
        'order',
        'is_free_preview',
    ];

    protected $casts = [
        'is_free_preview'  => 'boolean',
        'duration_seconds' => 'integer',
        'order'            => 'integer',
    ];

    // ---------- Relationships ----------

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function materials()
    {
        return $this->hasMany(Material::class);
    }

    public function views()
    {
        return $this->hasMany(LessonView::class);
    }

    // ---------- Signed URL for protected videos استعنت ب ai ----------


    public function getSignedVideoUrl(): string
    {
        $url = $this->video_url;

        // لو مخزّن locally (مش http/https) نوقّع عليه
        if (! str_starts_with($url, 'http')) {
            return URL::temporarySignedRoute(
                'lesson.video',
                now()->addHour(),
                ['lesson' => $this->id]
            );
        }

        return $url;
    }
}
