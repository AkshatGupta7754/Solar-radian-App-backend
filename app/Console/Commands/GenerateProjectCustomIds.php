<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Project;

class GenerateProjectCustomIds extends Command
{
    protected $signature = 'generate:project-custom-ids';
    protected $description = 'Generate custom IDs for existing projects';

    public function handle()
    {
        $this->info('Generating custom IDs for projects...');
        
        $projects = Project::whereNull('custom_id')->get();
        
        foreach ($projects as $project) {
            $prefix = 'SRP';
            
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
            $project->save();
            
            $this->info("Generated custom ID {$project->custom_id} for project: {$project->name}");
        }

        $this->info('Custom IDs generated successfully for all projects!');
    }
}