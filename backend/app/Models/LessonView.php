<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonView extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'student_id',
        'lesson_id',
        'watched_seconds',
        'completed',
        'last_watched_at',
    ];

    protected $casts = [
        'completed'       => 'boolean',
        'watched_seconds' => 'integer',
        'last_watched_at' => 'datetime',
    ];

    public function student() { return $this->belongsTo(User::class, 'student_id'); }
    public function lesson()  { return $this->belongsTo(Lesson::class); }
}
