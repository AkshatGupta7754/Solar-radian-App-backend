<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class AttendanceController extends Controller
{
    /**
     * Store attendance (Employee only).
     */
    public function store(Request $request)
    {
        Log::info('Storing attendance for user ' . Auth::id());

        if (Auth::user()->role !== 'employee') {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'place_name'  => 'required|string|max:255',
            'latitude'    => 'nullable|numeric',
            'longitude'   => 'nullable|numeric',
            'marked_at'   => 'required|date',
            'photo'       => 'required|image|mimes:jpeg,png,jpg|max:2048'
        ]);

        // Log if photo file is present and details
        Log::info('Photo file received:', [
            'photo' => $request->file('photo') ? $request->file('photo')->getClientOriginalName() : 'No file'
        ]);

        $filename = Auth::id() . '_' . time() . '.' . $request->photo->extension();
        $path = $request->photo->storeAs('attendance_photos', $filename, 'public');

        Log::info('Stored file path:', ['path' => $path]);

        $attendance = Attendance::create([
            'employee_id' => Auth::id(),
            'place_name'  => $request->place_name,
            'latitude'    => $request->latitude,
            'longitude'   => $request->longitude,
            'marked_at'   => $request->marked_at,
            'status'      => 'pending',
            'image_path'  => $path,
        ]);

        $attendance->refresh();

        Log::info('Attendance saved:', $attendance->toArray());

        return response()->json([
            'status'  => true,
            'message' => 'Attendance marked successfully. Awaiting admin approval.',
            'data'    => [
                'id'         => $attendance->id,
                'place_name' => $attendance->place_name,
                'latitude'   => $attendance->latitude,
                'longitude'  => $attendance->longitude,
                'marked_at'  => $attendance->marked_at,
                'status'     => $attendance->status,
                'image_url'  => $attendance->image_path ? asset('storage/' . $attendance->image_path) : null,
            ]
        ]);
    }

    /**
     * Show all attendance records (Admin only).
     */
    public function index()
    {
        if (Auth::user()->role !== 'admin') {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }

        try {
            $attendances = Attendance::with(['user' => function($query) {
                $query->select('id', 'name', 'email');
            }])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($attendance) {
                return [
                    'id'            => $attendance->id,
                    'employee_id'   => $attendance->employee_id,
                    'employee_name' => $attendance->user->name ?? 'Unknown User',
                    'employee_email' => $attendance->user->email ?? null,
                    'place_name'    => $attendance->place_name,
                    'latitude'      => $attendance->latitude,
                    'longitude'     => $attendance->longitude,
                    'marked_at'     => $attendance->marked_at,
                    'status'        => $attendance->status,
                    'image_url'     => $attendance->image_path
                        ? asset('storage/' . $attendance->image_path)
                        : null,
                    'created_at'    => $attendance->created_at,
                    'updated_at'    => $attendance->updated_at,
                ];
            });

            return response()->json($attendances);

        } catch (\Exception $e) {
            Log::error('Error fetching attendance: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Error fetching attendance records',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
 * Get employee attendance summary (Admin only)
 */
public function employeeSummary(Request $request)
{
    \Log::info('Employee summary method called - checking auth');
    
    if (Auth::user()->role !== 'admin') {
        \Log::warning('Unauthorized access attempt to employeeSummary by user: ' . Auth::id());
        return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
    }

    \Log::info('User is admin, proceeding with employee summary');

    try {
        $request->validate([
            'month' => 'sometimes|integer|between:1,12',
            'year' => 'sometimes|integer',
        ]);

        $month = $request->input('month', now()->month);
        $year = $request->input('year', now()->year);

        \Log::info("Fetching employee summary for month: $month, year: $year");

        // Get all employees with their attendance counts
        $employees = User::whereIn('role', ['employee', 'admin'])
            ->withCount([
                'attendances as total_attendance' => function ($query) use ($month, $year) {
                    $query->whereMonth('marked_at', $month)
                          ->whereYear('marked_at', $year);
                },
                'attendances as approved_attendance' => function ($query) use ($month, $year) {
                    $query->where('status', 'approved')
                          ->whereMonth('marked_at', $month)
                          ->whereYear('marked_at', $year);
                },
                'attendances as pending_attendance' => function ($query) use ($month, $year) {
                    $query->where('status', 'pending')
                          ->whereMonth('marked_at', $month)
                          ->whereYear('marked_at', $year);
                },
                'attendances as rejected_attendance' => function ($query) use ($month, $year) {
                    $query->where('status', 'rejected')
                          ->whereMonth('marked_at', $month)
                          ->whereYear('marked_at', $year);
                }
            ])
            ->with(['attendances' => function ($query) use ($month, $year) {
                $query->whereMonth('marked_at', $month)
                      ->whereYear('marked_at', $year)
                      ->orderBy('marked_at', 'desc');
            }])
            ->get()
            ->map(function ($user) {
                $latestAttendance = $user->attendances->first();
                
                return [
                    'employee_id' => $user->id,
                    'employee_name' => $user->name,
                    'employee_email' => $user->email,
                    'total_attendance' => $user->total_attendance,
                    'approved_attendance' => $user->approved_attendance,
                    'pending_attendance' => $user->pending_attendance,
                    'rejected_attendance' => $user->rejected_attendance,
                    'attendance_rate' => $user->total_attendance > 0 
                        ? round(($user->approved_attendance / $user->total_attendance) * 100, 2)
                        : 0,
                    'last_attendance_date' => $latestAttendance->marked_at ?? null,
                    'last_attendance_status' => $latestAttendance->status ?? null,
                ];
            });

        \Log::info('Employee summary fetched successfully', ['count' => $employees->count()]);

        return response()->json([
            'status' => true,
            'data' => $employees,
            'month' => $month,
            'year' => $year
        ]);

    } catch (\Exception $e) {
        \Log::error('Error in employeeSummary method: ' . $e->getMessage());
        \Log::error('Stack trace: ' . $e->getTraceAsString());
        
        return response()->json([
            'status' => false,
            'message' => 'Error fetching employee attendance summary',
            'error' => $e->getMessage()
        ], 500);
    }
}


    /**
     * Approve or reject attendance (Admin only).
     */
    public function updateStatus(Request $request, $id)
    {
        if (Auth::user()->role !== 'admin') {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'status' => 'required|in:approved,rejected'
        ]);

        try {
            $attendance = Attendance::findOrFail($id);
            $attendance->status = $request->status;
            $attendance->save();

            return response()->json([
                'status'  => true,
                'message' => "Attendance {$request->status} successfully",
                'data'    => [
                    'id'     => $attendance->id,
                    'status' => $attendance->status
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error updating attendance status: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Error updating attendance status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get attendance statistics (Admin only).
     */
    public function stats()
    {
        if (Auth::user()->role !== 'admin') {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }

        try {
            $stats = [
                'total' => Attendance::count(),
                'approved' => Attendance::where('status', 'approved')->count(),
                'pending' => Attendance::where('status', 'pending')->count(),
                'rejected' => Attendance::where('status', 'rejected')->count(),
            ];

            return response()->json([
                'status' => true,
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching attendance stats: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Error fetching attendance statistics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get current user's attendance (Employee only).
     */
    public function myAttendance()
    {
        if (Auth::user()->role !== 'employee') {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
        }

        try {
            $attendances = Attendance::where('employee_id', Auth::id())
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($attendance) {
                    return [
                        'id'         => $attendance->id,
                        'place_name' => $attendance->place_name,
                        'latitude'   => $attendance->latitude,
                        'longitude'  => $attendance->longitude,
                        'marked_at'  => $attendance->marked_at,
                        'status'     => $attendance->status,
                        'image_url'  => $attendance->image_path
                            ? asset('storage/' . $attendance->image_path)
                            : null,
                        'created_at' => $attendance->created_at,
                    ];
                });

            return response()->json([
                'status' => true,
                'data' => $attendances
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching user attendance: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Error fetching your attendance records',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get single attendance record.
     */
    public function show($id)
    {
        try {
            $attendance = Attendance::with(['user' => function($query) {
                $query->select('id', 'name', 'email');
            }])->findOrFail($id);

            // Check if user has permission to view this record
            if (Auth::user()->role === 'employee' && $attendance->employee_id !== Auth::id()) {
                return response()->json(['status' => false, 'message' => 'Unauthorized'], 403);
            }

            $data = [
                'id'            => $attendance->id,
                'employee_id'   => $attendance->employee_id,
                'employee_name' => $attendance->user->name ?? 'Unknown User',
                'employee_email' => $attendance->user->email ?? null,
                'place_name'    => $attendance->place_name,
                'latitude'      => $attendance->latitude,
                'longitude'     => $attendance->longitude,
                'marked_at'     => $attendance->marked_at,
                'status'        => $attendance->status,
                'image_url'     => $attendance->image_path
                    ? asset('storage/' . $attendance->image_path)
                    : null,
                'created_at'    => $attendance->created_at,
                'updated_at'    => $attendance->updated_at,
            ];

            return response()->json([
                'status' => true,
                'data' => $data
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching attendance: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Error fetching attendance record',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}