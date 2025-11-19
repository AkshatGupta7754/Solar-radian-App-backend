<?php

namespace App\Http\Controllers;

use App\Models\Todo;
use Illuminate\Http\Request;

class TodoController extends Controller
{
    public function index()
    {
        return Todo::where('user_id', auth()->id())->get();
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string',
            'description' => 'nullable|string'
        ]);

        $todo = Todo::create([
            'user_id' => auth()->id(),
            'title' => $request->title,
            'description' => $request->description
        ]);

        return response()->json($todo, 201);
    }

    public function update(Request $request, $id)
    {
        $todo = Todo::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $todo->update($request->only(['title', 'description', 'status']));

        return response()->json($todo);
    }

    public function destroy($id)
    {
        $todo = Todo::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $todo->delete();

        return response()->json(['message' => 'Task deleted']);
    }
}
