<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Storage as StorageTable;
use Illuminate\Support\Facades\Storage;
class StorageController extends Controller
{
    /**
     * Display all records
     */
    public function index()
    {
        $data = DB::table('storage')->get();
        return view('storage.index', compact('data'));
    }

    /**
     * Show create form
     */
    public function create()
    {
        $storage = StorageTable::first();
        return view('storage.create', compact('storage'));
    }

    /**
     * Store new record
     */
    public function store(Request $request)
    {
        // Validation
        $request->validate([
            'ip' => 'required|string|ip',
            'server_name' => 'nullable|required|string',
            'username' => 'required|string',
            'password' => 'required|string',
            'path' => 'required|string',
        ]);
        $storage = StorageTable::create([
            'ip' => $request->ip,
            'server' => $request->server_name,
            'username' => $request->username,
            'password' => $request->password,
            'path' => $request->path,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        // dd($request->all(), $storage);

        return redirect()->route('admin.storage.create')
            ->with('success', 'Record added successfully');
    }

    /**
     * Show edit form
     */
    public function edit($id)
    {
        $data = DB::table('storage')->where('id', $id)->first();
        return view('storage.edit', compact('data'));
    }

    public function show($id)
    {
        $data = DB::table('storage')->where('id', $id)->first();

        if (!$data) {
            return redirect()->route('admin.storage.index')
                ->with('error', 'Record not found');
        }

        return view('storage.show', compact('data'));
    }

    /**
     * Update record
     */
    public function update(Request $request, $id)
    {
        dd($request->all(), $id);
        $request->validate([
            'ip' => 'string|ip',
            'server' => 'nullable|string',
            'username' => 'string',
            'password' => 'string',
            'path' => 'string',
        ]);

        $storage = StorageTable::find($id);
        if (!$storage) {
            return redirect()->route('admin.storage.index')
                ->with('error', 'Record not found');
        }
        $storage->update([
            'ip' => $request->ip,
            'server' => $request->server_name,
            'username' => $request->username,
            'password' => $request->password,
            'path' => $request->path,
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.storage.create')
            ->with('success', 'Record updated successfully');
    }

    /**
     * Delete record
     */
    public function delete($id)
    {
        DB::table('storage')->where('id', $id)->delete();

        return redirect()->route('admin.storage.index')
            ->with('success', 'Record deleted successfully');
    }

    /**
     * Get real user IP
     */
    private function getUserIP()
    {
        return request()->header('X-Forwarded-For')
            ? explode(',', request()->header('X-Forwarded-For'))[0]
            : request()->ip();
    }

    /**
     * Get full server URL
     */
    private function getServerURL()
    {
        return request()->getSchemeAndHttpHost();
    }
}