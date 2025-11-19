<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class ProjectUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    protected $project;
    protected $update;

    public function __construct($project, $update)
    {
        $this->project = $project;
        $this->update = $update;
    }

    public function via($notifiable)
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Project Update: ' . $this->project->name)
            ->greeting('Hello!')
            ->line('We wanted to inform you about the latest update on your solar project:')
            ->line('')
            ->line('**Project:** ' . $this->project->name)
            ->line('**Update:** ' . $this->update)
            ->line('')
            ->line('You can check the detailed progress by logging into your Solar Radian account.')
            ->line('')
            ->line('Thank you for choosing Solar Radian for your solar energy needs!')
            ->salutation('Best Regards, Solar Radian Team');
    }

    public function toArray($notifiable)
    {
        return [
            'project_id' => $this->project->id,
            'project_name' => $this->project->name,
            'update' => $this->update,
            'message' => 'Your project has been updated',
        ];
    }
}