<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'grade',
        'cover_url',
        'price_monthly',
        'is_published',
    ];

    protected $casts = [
        'price_monthly' => 'float',
        'is_published'  => 'boolean',
    ];

    // ---------- Relationships ----------

    public function lessons()
    {
        return $this->hasMany(Lesson::class)->orderBy('order');
    }

    public function materials()
    {
        return $this->hasMany(Material::class);
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function students()
    {
        return $this->belongsToMany(User::class, 'enrollments', 'course_id', 'student_id')
                    ->withPivot('enrolled_at');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    // ---------- Scopes ai استعنت ب ----------

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    public function scopeForGrade($query, $grade)
    {
        return $query->when($grade, fn($q) => $q->where('grade', $grade));
    }
}
