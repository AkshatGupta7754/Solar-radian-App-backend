<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'customer_id',
        'assigned_to',
        'total_value',
        'advance_payment',
        'main_payment',
        'final_payment',
        'utility_provider',
        'progress',
        'estimated_completion',
        'custom_id' // Add this
    ];

    protected $appends = ['overall_progress', 'current_stage'];

    // Add the boot method for custom ID generation
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($project) {
            if (empty($project->custom_id)) {
                $prefix = 'SRP';
                
                // Get the highest custom_id with this prefix
                $lastProject = Project::where('custom_id', 'like', $prefix . '%')
                    ->orderBy('custom_id', 'desc')
                    ->first();
                
                if ($lastProject && $lastProject->custom_id) {
                    $lastNumber = (int) substr($lastProject->custom_id, 3);
                    $nextNumber = $lastNumber + 1;
                } else {
                    $nextNumber = 1;
                }
                
                $project->custom_id = $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
            }
        });
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function stages()
    {
        return $this->hasMany(ProjectStage::class)->orderBy('order');
    }

    public function updates()
    {
        return $this->hasMany(ProjectUpdate::class)->latest();
    }

    public function getOverallProgressAttribute()
    {
        $totalStages = $this->stages->count();
        $completedStages = $this->stages->where('is_completed', true)->count();
        
        return $totalStages > 0 ? round(($completedStages / $totalStages) * 100) : 0;
    }

    public function getCurrentStageAttribute()
    {
        return $this->stages->where('is_completed', false)->first() ?? $this->stages->last();
    }

    // Add this method to automatically update progress
    public function updateProgress()
    {
        $completedStages = $this->stages()->where('is_completed', true)->count();
        $totalStages = $this->stages()->count();
        
        $this->progress = $totalStages > 0 ? round(($completedStages / $totalStages) * 100) : 0;
        $this->save();
        
        return $this->progress;
    }
}