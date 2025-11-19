<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectStage;
use App\Models\ProjectUpdate;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Notifications\ProjectUpdated;

class ProjectController extends Controller
{
    // List projects based on role
    public function index(Request $request)
    {
        $user = $request->user();

        // Check if this is an admin requesting all projects via the admin route
        $isAdminRequest = $request->is('api/projects/admin/*') && $user->role === 'admin';

        if ($user->role === 'employee') {
            $projects = Project::with(['stages', 'customer', 'assignedUser'])
                ->where('assigned_to', $user->id)
                ->get();
        } elseif ($isAdminRequest) {
            // Admin requesting all projects
            $projects = Project::with(['stages', 'customer', 'assignedUser'])->get();
        } elseif ($user->role === 'admin') {
            // Admin accessing regular route - return all projects
            $projects = Project::with(['stages', 'customer', 'assignedUser'])->get();
        } elseif ($user->role === 'customer') {
            $projects = Project::with(['stages', 'assignedUser'])
                ->where('customer_id', $user->id)
                ->get();
        } else {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Return projects with custom IDs
        return response()->json([
            'projects' => $projects->map(function ($project) {
                return [
                    'id' => $project->id,
                    'custom_id' => $project->custom_id,
                    'name' => $project->name,
                    'description' => $project->description,
                    'progress' => $project->progress,
                    'status' => $project->status,
                    'total_value' => $project->total_value,
                    // ✅ ADDED PAYMENT FIELDS:
                    'advance_payment' => $project->advance_payment,
                    'main_payment' => $project->main_payment,
                    'final_payment' => $project->final_payment,
                    'assigned_user' => $project->assignedUser ? [
                        'id' => $project->assignedUser->id,
                        'custom_id' => $project->assignedUser->custom_id,
                        'name' => $project->assignedUser->name,
                    ] : null,
                    'customer' => $project->customer ? [
                        'id' => $project->customer->id,
                        'custom_id' => $project->customer->custom_id,
                        'name' => $project->customer->name,
                    ] : null,
                    'created_at' => $project->created_at,
                ];
            })
        ]);
    }

    // Return projects assigned to logged-in employee
    public function myProjects(Request $request)
    {
        $user = $request->user();
        if ($user->role !== 'employee') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        
        $projects = Project::with(['stages', 'customer', 'assignedUser'])
            ->where('assigned_to', $user->id)
            ->get();

        return response()->json([
            'projects' => $projects->map(function ($project) {
                return [
                    'id' => $project->id,
                    'custom_id' => $project->custom_id,
                    'name' => $project->name,
                    'description' => $project->description,
                    'progress' => $project->progress,
                    'status' => $project->status,
                    // ✅ ADDED PAYMENT FIELDS:
                    'total_value' => $project->total_value,
                    'advance_payment' => $project->advance_payment,
                    'main_payment' => $project->main_payment,
                    'final_payment' => $project->final_payment,
                    'customer' => $project->customer ? [
                        'id' => $project->customer->id,
                        'custom_id' => $project->customer->custom_id,
                        'name' => $project->customer->name,
                    ] : null,
                    'created_at' => $project->created_at,
                ];
            })
        ]);
    }

    // Return single project detail with authorization checks
    public function show($id, Request $request)
    {
        $project = Project::with(['stages', 'customer', 'assignedUser', 'updates.user'])->findOrFail($id);
        $user = $request->user();

        if ($user->role === 'employee' && $project->assigned_to !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        if ($user->role === 'customer' && $project->customer_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'project' => [
                'id' => $project->id,
                'custom_id' => $project->custom_id,
                'name' => $project->name,
                'description' => $project->description,
                'progress' => $project->progress,
                'status' => $project->status,
                'total_value' => $project->total_value,
                'advance_payment' => $project->advance_payment,
                'main_payment' => $project->main_payment,
                'final_payment' => $project->final_payment,
                'utility_provider' => $project->utility_provider,
                'customer' => $project->customer ? [
                    'id' => $project->customer->id,
                    'custom_id' => $project->customer->custom_id,
                    'name' => $project->customer->name,
                    'email' => $project->customer->email,
                    'phone' => $project->customer->phone,
                ] : null,
                'assigned_user' => $project->assignedUser ? [
                    'id' => $project->assignedUser->id,
                    'custom_id' => $project->assignedUser->custom_id,
                    'name' => $project->assignedUser->name,
                    'email' => $project->assignedUser->email,
                ] : null,
                'stages' => $project->stages,
                'updates' => $project->updates,
                'created_at' => $project->created_at,
                'estimated_completion' => $project->estimated_completion,
            ]
        ]);
    }

    // Get project updates with authorization checks
    public function getProjectUpdates($id, Request $request)
    {
        $project = Project::findOrFail($id);
        $user = $request->user();

        if ($user->role === 'customer' && $project->customer_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        if ($user->role === 'employee' && $project->assigned_to !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $updates = ProjectUpdate::with('user')->where('project_id', $id)->orderByDesc('created_at')->get();

        return response()->json(['updates' => $updates]);
    }

    // Update a project stage, validating inputs and updating project progress and payments
    public function updateStage(Request $request, $projectId, $stageId)
    {
        try {
            $stage = ProjectStage::where('project_id', $projectId)->where('id', $stageId)->firstOrFail();
            $project = $stage->project;

            $data = $request->validate([
                'is_completed' => 'boolean',
                'notes' => 'nullable|string',
                'amount' => 'nullable|numeric',
                'received_by' => 'nullable|string',
                'survey_employee' => 'nullable|string',
                'delivery_date' => 'nullable|date',
                'delivery_employee' => 'nullable|string',
                'installation_start_date' => 'nullable|date',
                'installation_end_date' => 'nullable|date',
                'inspection_date' => 'nullable|date',
                'inspection_by' => 'nullable|string',
                'utility_provider' => 'nullable|string|max:255',
            ]);

            // Stage-specific validations from config
            $this->validateStageData($stage->order, $data);

            // Check if is_completed is being set to true
            if (isset($data['is_completed']) && $data['is_completed']) {
                $data['completed_at'] = now();
                $data['completed_by'] = $request->user()->id;
                if (isset($data['amount'])) {
                    $this->updateProjectPayments($project, $stage->order, $data['amount']);
                }
            }

            // ✅ FIX: Save utility provider to project for stage 3
            if ($stage->order == 3 && !empty($data['utility_provider'])) {
                $project->utility_provider = $data['utility_provider'];
                $project->save();
                
                // Also store in inspection_by field for the stage record
                $data['inspection_by'] = $data['utility_provider'];
            }

            $stage->update($data);
            $this->updateProjectProgress($project);

            $updateText = "Stage '{$stage->name}' updated" . 
                         (isset($data['is_completed']) && $data['is_completed'] ? " and completed" : "");
            
            $projectUpdate = ProjectUpdate::create([
                'project_id' => $projectId,
                'user_id' => $request->user()->id,
                'update_text' => $updateText,
                'update_type' => 'stage_update',
            ]);

            // Send notification to customer
            if ($project->customer) {
                $project->customer->notify(new ProjectUpdated($project, $updateText));
            }

            return response()->json([
                'status' => true, 
                'message' => 'Stage updated successfully',
                'data' => $stage->fresh()
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            \Log::error('Stage update error: ' . $e->getMessage());
            \Log::error($e->getTraceAsString());
            
            return response()->json([
                'message' => 'Failed to update stage',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function validateStageData($stageOrder, $data)
    {
        $stageConfig = config("project_stages.stages.$stageOrder");

        if (!$stageConfig) {
            throw ValidationException::withMessages(['stage' => 'Invalid stage configuration']);
        }

        if (!empty($stageConfig['requires_payment']) && empty($data['amount'])) {
            throw ValidationException::withMessages(['amount' => 'Amount is required for this stage']);
        }
        
        if (!empty($stageConfig['requires_payment']) && empty($data['received_by'])) {
            throw Validationception::withMessages(['received_by' => 'Receiver is required for this stage']);
        }
        
        if (!empty($stageConfig['requires_delivery_date']) && empty($data['delivery_date'])) {
            throw ValidationException::withMessages(['delivery_date' => 'Delivery date is required for this stage']);
        }
        
        if (!empty($stageConfig['requires_employee_assignment']) && empty($data['survey_employee'])) {
            throw ValidationException::withMessages(['survey_employee' => 'Survey employee is required for this stage']);
        }
        
        if (!empty($stageConfig['requires_inspection_date']) && empty($data['inspection_date'])) {
            throw ValidationException::withMessages(['inspection_date' => 'Inspection date is required for this stage']);
        }
        
        if (!empty($stageConfig['requires_inspection_by']) && empty($data['inspection_by'])) {
            throw ValidationException::withMessages(['inspection_by' => 'Inspector name is required for this stage']);
        }
    }

    private function updateProjectPayments($project, $stageOrder, $amount)
    {
        switch ($stageOrder) {
            case 1: $project->advance_payment = $amount; break;
            case 5: $project->main_payment = $amount; break;
            case 9: $project->final_payment = $amount; break;
        }
        $project->save();
    }

    private function updateProjectProgress($project)
    {
        $completed = $project->stages()->where('is_completed', true)->count();
        $total = $project->stages()->count();
        $project->progress = $total ? round(($completed / $total) * 100) : 0;
        $project->save();
    }

    // Admin creates a new project
    public function store(Request $request)
    {
        try {
            if ($request->user()->role !== 'admin') {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            $request->validate([
                'name' => 'required|string',
                'description' => 'nullable|string',
                'employee_custom_id' => 'required|exists:users,custom_id',
                'customer_custom_id' => 'required|exists:users,custom_id',
                'total_value' => 'nullable|numeric',
            ]);

            // Find users by custom_id
            $employee = User::where('custom_id', $request->employee_custom_id)->first();
            $customer = User::where('custom_id', $request->customer_custom_id)->first();

            if (!$employee || !$customer) {
                return response()->json(['message' => 'User not found'], 404);
            }

            $project = Project::create([
                'name' => $request->name,
                'description' => $request->description,
                'assigned_to' => $employee->id,
                'customer_id' => $customer->id,
                'total_value' => $request->total_value ?? 0,
                'progress' => 0,
            ]);

            $this->initializeStages($project);

            return response()->json([
                'message' => 'Project created and assigned successfully', 
                'project' => $project->load('stages'),
                'custom_id' => $project->custom_id
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create project',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Admin assigns an existing project
    public function assignProject(Request $request)
    {
        try {
            if ($request->user()->role !== 'admin') {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            $request->validate([
                'project_custom_id' => 'required|exists:projects,custom_id',
                'employee_custom_id' => 'required|exists:users,custom_id',
                'customer_custom_id' => 'required|exists:users,custom_id',
            ]);

            // Find records by custom_id
            $project = Project::where('custom_id', $request->project_custom_id)->first();
            $employee = User::where('custom_id', $request->employee_custom_id)->first();
            $customer = User::where('custom_id', $request->customer_custom_id)->first();

            if (!$project || !$employee || !$customer) {
                return response()->json(['message' => 'Record not found'], 404);
            }

            $project->assigned_to = $employee->id;
            $project->customer_id = $customer->id;
            $project->save();

            return response()->json([
                'message' => 'Project reassigned successfully', 
                'project' => $project->load(['stages', 'assignedUser', 'customer'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to assign project',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Admin project reports
    public function getProjectReports(Request $request)
    {
        try {
            if ($request->user()->role !== 'admin') {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            $total = Project::count();
            $active = Project::where('progress', '<', 100)->count();
            $completed = Project::where('progress', 100)->count();

            // Use the correct relationship name
            $employees = \App\Models\User::where('role', 'employee')
                ->with(['assignedProjects'])
                ->get();

            $performance = $employees->map(function ($user) {
                $assigned = $user->assignedProjects->count();
                $active = $user->assignedProjects->where('progress', '<', 100)->count();
                $completed = $user->assignedProjects->where('progress', 100)->count();
                
                return [
                    'employee_name' => $user->name,
                    'employee_custom_id' => $user->custom_id,
                    'total_projects' => $assigned,
                    'active_projects' => $active,
                    'completed_projects' => $completed,
                ];
            });

            return response()->json([
                'total_projects' => $total,
                'active_projects' => $active,
                'completed_projects' => $completed,
                'employees_performance' => $performance,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to generate project reports',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // Separate method for admin to view all projects
    public function adminIndex(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $projects = Project::with(['stages', 'customer', 'assignedUser'])->get();
        
        return response()->json([
            'projects' => $projects->map(function ($project) {
                return [
                    'id' => $project->id,
                    'custom_id' => $project->custom_id,
                    'name' => $project->name,
                    'description' => $project->description,
                    'progress' => $project->progress,
                    'status' => $project->status,
                    'total_value' => $project->total_value,
                    // ✅ ADDED PAYMENT FIELDS:
                    'advance_payment' => $project->advance_payment,
                    'main_payment' => $project->main_payment,
                    'final_payment' => $project->final_payment,
                    'customer' => $project->customer ? [
                        'id' => $project->customer->id,
                        'custom_id' => $project->customer->custom_id,
                        'name' => $project->customer->name,
                        'email' => $project->customer->email,
                    ] : null,
                    'assigned_user' => $project->assignedUser ? [
                        'id' => $project->assignedUser->id,
                        'custom_id' => $project->assignedUser->custom_id,
                        'name' => $project->assignedUser->name,
                        'email' => $project->assignedUser->email,
                    ] : null,
                    'created_at' => $project->created_at,
                ];
            })
        ]);
    }

    // Get assignment resources (customers and employees)
    public function getAssignmentResources(Request $request)
    {
        // Check if user is admin
        if ($request->user()->role !== 'admin') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $data = [
            'customers' => DB::table('users')
                ->where('role', 'customer')
                ->select('id', 'custom_id', 'name', 'email')
                ->get(),
            'employees' => DB::table('users')
                ->where('role', 'employee')
                ->select('id', 'custom_id', 'name', 'email')
                ->get(),
            'projects' => DB::table('projects')
                ->select('id', 'custom_id', 'name', 'progress')
                ->get(),
        ];

        return response()->json($data);
    }

    // Get customer-employee assignments
    public function getCustomerEmployeeAssignments(Request $request)
    {
        // Check if user is admin
        if ($request->user()->role !== 'admin') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $assignments = DB::table('projects')
            ->select(
                'projects.id',
                'projects.custom_id as project_custom_id',
                'projects.name as project_name',
                'customers.id as customer_id',
                'customers.custom_id as customer_custom_id',
                'customers.name as customer_name',
                'customers.email as customer_email',
                'users.id as employee_id',
                'users.custom_id as employee_custom_id',
                'users.name as employee_name',
                'users.email as employee_email',
                'projects.status',
                'projects.created_at'
            )
            ->leftJoin('users as customers', 'projects.customer_id', '=', 'customers.id')
            ->leftJoin('users', 'projects.assigned_to', '=', 'users.id')
            ->get();
        
        return response()->json($assignments);
    }

    private function initializeStages(Project $project)
    {
        $stages = config('project_stages.stages');
        
        if (empty($stages)) {
            throw new \Exception('Project stages configuration not found');
        }

        foreach ($stages as $order => $stageConfig) {
            ProjectStage::create([
                'project_id' => $project->id,
                'order' => $order,
                'name' => $stageConfig['name'],
                'is_completed' => false,
            ]);
        }
    }
}