<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
        return view('storage.create');
    }

    /**
     * Store new record
     */
    public function store(Request $request)
    {
        // Validation
        $request->validate([
            'username' => 'nullable|string',
            'password' => 'nullable|string',
            'path' => 'nullable|string',
        ]);

        DB::table('storage')->insert([
            'ip' => $this->getUserIP(),
            'server' => $this->getServerURL(),
            'username' => $request->username,
            'password' => $request->password,
            'path' => $request->path,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.storage.index')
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
        $request->validate([
            'username' => 'nullable|string',
            'password' => 'nullable|string',
            'path' => 'nullable|string',
        ]);

        DB::table('storage')->where('id', $id)->update([
            'ip' => $this->getUserIP(),
            'server' => $this->getServerURL(),
            'username' => $request->username,
            'password' => $request->password,
            'path' => $request->path,
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.storage.index')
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