<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Notifications\ResetPasswordNotification;
use App\Models\Attendance;


class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'google_id', // Add this
        'custom_id'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        // 'password' => 'hashed',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            if (empty($user->custom_id)) {
                $prefix = '';
                switch ($user->role) {
                    case 'super_admin':
                        $prefix = 'SRS';
                        break;
                    case 'admin':
                        $prefix = 'SRA';
                        break;
                    case 'employee':
                        $prefix = 'SRE';
                        break;
                    case 'customer':
                        $prefix = 'SRC';
                        break;
                    default:
                        $prefix = 'SRU'; // Unknown user
                }
                
                // Get the highest custom_id with this prefix
                $lastUser = User::where('custom_id', 'like', $prefix . '%')
                    ->orderBy('custom_id', 'desc')
                    ->first();
                
                if ($lastUser && $lastUser->custom_id) {
                    $lastNumber = (int) substr($lastUser->custom_id, 3);
                    $nextNumber = $lastNumber + 1;
                } else {
                    $nextNumber = 1;
                }
                
                $user->custom_id = $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
            }
        });
    }

    // ======== ADD THIS ATTENDANCE RELATIONSHIP ========
    /**
     * Get the attendance records for the user.
     */

    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'employee_id');
    }

    // ======== END OF ADDED CODE ========

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function sendPasswordResetNotificationCustom($token)
    {
        $url = config('auth.frontend_url') . '/reset-password?token=' . $token . '&email=' . urlencode($this->email);
        $this->notify(new ResetPasswordNotification($url));
    }

    // Add relationships for projects
    public function assignedProjects()
    {
        return $this->hasMany(Project::class, 'assigned_to');
    }

    public function customerProjects()
    {
        return $this->hasMany(Project::class, 'customer_id');
    }
}