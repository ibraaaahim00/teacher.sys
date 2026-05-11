<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'course_id',
        'lesson_id',
        'title',
        'file_url',
        'file_size',
        'mime_type',
    ];

    protected $casts = ['file_size' => 'integer'];

    protected $with = [];

    public function course() { return $this->belongsTo(Course::class); }
    public function lesson() { return $this->belongsTo(Lesson::class); }
}
