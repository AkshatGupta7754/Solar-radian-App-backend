<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use App\Models\Project;
use App\Models\ProjectStage;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_view_assigned_projects()
    {
        $employee = User::factory()->employee()->create();
        $project = Project::factory()->create(['assigned_to' => $employee->id]);

        $response = $this->actingAs($employee)->getJson('/api/projects/my-projects');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'projects')
            ->assertJsonFragment(['id' => $project->id]);
    }

    public function test_customer_can_view_their_projects()
    {
        $customer = User::factory()->customer()->create();
        $project = Project::factory()->create(['customer_id' => $customer->id]);

        $response = $this->actingAs($customer)->getJson('/api/projects');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'projects')
            ->assertJsonFragment(['id' => $project->id]);
    }

    public function test_employee_updates_stage_and_customer_sees_update()
{
    // Temporarily disable notifications
    \Notification::fake();

    $employee = User::factory()->employee()->create();
    $customer = User::factory()->customer()->create();
    
    $project = Project::factory()->create([
        'assigned_to' => $employee->id,
        'customer_id' => $customer->id
    ]);
    
    $stage = ProjectStage::factory()->create([
        'project_id' => $project->id,
        'order' => 1, // Make sure this matches a valid stage order from config
        'name' => '15% Advance Payment' // Match config name
    ]);

    // Employee updates stage
    $response = $this->actingAs($employee)
        ->putJson("/api/projects/{$project->id}/stages/{$stage->id}", [
            'is_completed' => true,
            'notes' => 'Stage completed successfully',
            'amount' => 1000, // Add required amount for stage 1
            'received_by' => 'Test Receiver' // Add required receiver for stage 1
        ]);

    // Debug the response if it fails
    if ($response->status() !== 200) {
        dump($response->json()); // This will show the error details
    }

    $response->assertStatus(200);

    // Customer should see the update
    $response = $this->actingAs($customer)
        ->getJson("/api/projects/{$project->id}/updates");

    $response->assertStatus(200)
        ->assertJsonFragment(['update_text' => "Stage '{$stage->name}' updated and completed"]);
}

    public function test_admin_can_view_all_projects()
{
    $admin = User::factory()->admin()->create();
    Project::factory()->count(3)->create();

    // Debug: Check the admin user's role
    dump('Admin user role: ' . $admin->role);
    dump('Admin user ID: ' . $admin->id);

    // Use the correct admin route - /api/projects/admin/all
    $response = $this->actingAs($admin)->getJson('/api/projects/admin/all');

    // Debug: Check the response
    dump('Response status: ' . $response->status());
    if ($response->status() !== 200) {
        dump('Response content: ', $response->json());
    }

    $response->assertStatus(200)
        ->assertJsonCount(3, 'projects');
}

    public function test_unauthorized_user_cannot_access_projects()
    {
        $user = User::factory()->create(['role' => '']); // Default role
        $project = Project::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/projects');
        $response->assertStatus(403);
    }
}