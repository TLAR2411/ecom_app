<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Attendance extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'branch_id',
        'user_id',
        'employee_id',
        'time_in',
        'time_out',
        'attendance_date',
        'attendance_time',
        'status',
        'type',
        'remarks',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'time_in' => 'datetime:H:i:s',
        'time_out' => 'datetime:H:i:s',
        'attendance_time' => 'datetime:H:i:s',
    ];

    // Auto-fill current date and time if not provided
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($attendance) {
            if (empty($attendance->attendance_date)) {
                $attendance->attendance_date = Carbon::today();
            }

            if (empty($attendance->attendance_time)) {
                $attendance->attendance_time = Carbon::now()->format('H:i:s');
            }
        });
    }

    // Relationships
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
