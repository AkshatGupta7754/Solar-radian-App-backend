<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'employee_id',
        'place_name',
        'latitude',
        'longitude',
        'marked_at',
        'image_path',
        'status',
    ];

    protected $dates = ['marked_at'];

    // ADD THIS RELATIONSHIP
    /**
     * Get the user that owns the attendance record.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }
}