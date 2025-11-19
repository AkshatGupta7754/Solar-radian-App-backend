<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;

class GenerateUserCustomIds extends Command
{
    protected $signature = 'generate:user-custom-ids';
    protected $description = 'Generate custom IDs for existing users';

    public function handle()
    {
        $this->info('Generating custom IDs for users...');
        
        $users = User::whereNull('custom_id')->get();
        
        foreach ($users as $user) {
            // Manually generate the custom ID based on role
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
                    $prefix = 'SRU';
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
            $user->save();
            
            $this->info("Generated custom ID {$user->custom_id} for user: {$user->name} ({$user->role})");
        }

        $this->info('Custom IDs generated successfully for all users!');
    }
}