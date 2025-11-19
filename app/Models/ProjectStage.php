<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectStage extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'order',
        'name',
        'is_completed',
        'notes',
        'amount',
        'received_by',
        'survey_employee',
        'delivery_date',
        'delivery_employee',
        'installation_start_date',
        'installation_end_date',
        'inspection_date',
        'inspection_by',
        'completed_at',
        'completed_by'
    ];

    protected $casts = [
        'is_completed' => 'boolean',
        'delivery_date' => 'date',
        'installation_start_date' => 'date',
        'installation_end_date' => 'date',
        'inspection_date' => 'date',
        'completed_at' => 'datetime',
        'amount' => 'decimal:2'
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function completedBy()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }
}