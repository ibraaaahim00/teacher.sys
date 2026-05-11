<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'student_id',
        'course_id',
        'month',
        'year',
        'amount',
        'status',
        'paid_at',
        'recorded_by',
        'note',
    ];

    protected $casts = [
        'amount'  => 'float',
        'paid_at' => 'datetime',
        'month'   => 'integer',
        'year'    => 'integer',
    ];

    public function student()    { return $this->belongsTo(User::class, 'student_id'); }
    public function course()     { return $this->belongsTo(Course::class); }
    public function recordedBy() { return $this->belongsTo(User::class, 'recorded_by'); }
}
