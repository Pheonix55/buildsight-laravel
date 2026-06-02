<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Project;
use App\Models\Camera;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Facades\DataTables;

class AdminController extends Controller
{
    /*
    |-----------------------------------------
    | DASHBOARD
    |-----------------------------------------
    */
    public function index()
    {
        $totalCameras = Camera::count();
        $totalProjects = Project::count();
        $totalCompanies = Company::count();



        return view('admin.dashboard', compact(
            'totalCameras',
            'totalProjects',
            'totalCompanies',

        ));
    }
    public function datablesCompany(Request $request)
    {
        $companies = Company::latest();

        return DataTables::of($companies)
            ->addColumn('profile', function ($company) {
                $logo = $company->logo
                    ? '<img src="' . asset('storage/' . $company->logo) . '" class="w-8 h-8 rounded-full object-cover shrink-0 ring-1 ring-secondary-container">'
                    : '<div class="w-8 h-8 rounded-full bg-primary/10 flex items-center justify-center shrink-0">
                       <span class="material-symbols-outlined text-primary" style="font-size:16px">business</span>
                   </div>';

                return '<div class="flex items-center gap-3">
                        ' . $logo . '
                        <span class="font-semibold text-[13px] text-on-surface">' . e($company->name) . '</span>
                    </div>';
            })
            ->addColumn('status', function ($company) {
                $map = [
                    'active' => 'bg-status-completed/10 text-status-completed',
                    'inactive' => 'bg-status-cancelled/10 text-status-cancelled',
                ];
                $dot = [
                    'active' => 'bg-status-completed',
                    'inactive' => 'bg-status-cancelled',
                ];
                $cls = $map[$company->status] ?? 'bg-secondary/10 text-secondary';
                $dotCls = $dot[$company->status] ?? 'bg-secondary';

                return '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wide ' . $cls . '">
                        <span class="w-1.5 h-1.5 rounded-full ' . $dotCls . '"></span>
                        ' . $company->status . '
                    </span>';
            })
            ->addColumn('actions', function ($company) {
                $viewUrl = route('admin.company.show', $company->id);
                $editUrl = route('admin.company.edit', $company->id);
                $deleteUrl = route('admin.company.destroy', $company->id);
                $csrf = csrf_field();
                $name = addslashes($company->name);

                return '
                <div class="flex items-center gap-1">
                    <a href="' . $viewUrl . '"
                        class="p-1.5 rounded-lg hover:bg-primary/10 text-text-muted hover:text-primary transition-colors"
                        title="View">
                        <span class="material-symbols-outlined" style="font-size:18px">visibility</span>
                    </a>
                    <a href="' . $editUrl . '"
                        class="p-1.5 rounded-lg hover:bg-primary/10 text-text-muted hover:text-primary transition-colors"
                        title="Edit">
                        <span class="material-symbols-outlined" style="font-size:18px">edit_square</span>
                    </a>
                    <form method="POST" action="' . $deleteUrl . '"
                        onsubmit="return confirm(\'Delete ' . $name . '?\')">
                        ' . $csrf . '
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit"
                            class="p-1.5 rounded-lg hover:bg-status-cancelled/10 text-text-muted hover:text-status-cancelled transition-colors"
                            title="Delete">
                            <span class="material-symbols-outlined" style="font-size:18px">delete</span>
                        </button>
                    </form>
                </div>';
            })

            // ── Search filters ───────────────────────────────────────────────────
            ->filterColumn('profile', function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%")
                        ->orWhere('email', 'like', "%{$keyword}%");
                });
            })

            ->filterColumn('email', function ($query, $keyword) {
                $query->where('email', 'like', "%{$keyword}%");
            })

            ->filterColumn('phone', function ($query, $keyword) {
                $query->where('phone', 'like', "%{$keyword}%");
            })
            ->filterColumn('status', function ($query, $keyword) {
                $query->where('status', 'like', "%{$keyword}%");
            })

            ->rawColumns(['profile', 'status', 'actions'])
            ->make(true);
    }
    public function datablesProject(Request $request)
    {
        $projects = Project::with(['company'])->latest();

        return DataTables::of($projects)
            ->addColumn('project_info', function ($project) {
                return '<span class="font-semibold text-[13px] text-on-surface">' . e($project->name) . '</span>';
            })
            ->addColumn('code', function ($project) {
                return $project->project_code
                    ? '<span class="text-[11px] font-mono font-bold text-text-muted bg-surface-container-low border border-secondary-container px-2 py-1 rounded-lg">' . e($project->project_code) . '</span>'
                    : '<span class="text-text-muted text-[12px]">—</span>';
            })
            ->addColumn('start', function ($project) {
                return $project->start_date
                    ? $project->start_date->format('d-m-Y')
                    : '—';
            })
            ->addColumn('end', function ($project) {
                return $project->end_date
                    ? $project->end_date->format('d-m-Y')
                    : '—';
            })
            ->addColumn('status_badge', function ($project) {
                $map = [
                    'active' => ['bg-status-completed/10 text-status-completed', 'bg-status-completed'],
                    'planning' => ['bg-status-upcoming/10 text-status-upcoming', 'bg-status-upcoming'],
                    'on_hold' => ['bg-status-pending/10 text-status-pending', 'bg-status-pending'],
                    'completed' => ['bg-primary/10 text-primary', 'bg-primary'],
                    'cancelled' => ['bg-status-cancelled/10 text-status-cancelled', 'bg-status-cancelled'],
                ];
                [$badge, $dot] = $map[$project->status] ?? ['bg-secondary/10 text-secondary', 'bg-secondary'];

                return '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wide ' . $badge . '">
                        <span class="w-1.5 h-1.5 rounded-full ' . $dot . '"></span>
                        ' . str_replace('_', ' ', $project->status) . '
                    </span>';
            })

            // ── Tell DT what DB column to search against for each custom column ──
            ->filterColumn('project_info', function ($query, $keyword) {
                $query->where('name', 'like', "%{$keyword}%");
            })
            ->filterColumn('code', function ($query, $keyword) {
                $query->where('project_code', 'like', "%{$keyword}%");
            })
            ->filterColumn('start', function ($query, $keyword) {
                $query->where('start_date', 'like', "%{$keyword}%");
            })
            ->filterColumn('end', function ($query, $keyword) {
                $query->where('end_date', 'like', "%{$keyword}%");
            })
            ->filterColumn('status_badge', function ($query, $keyword) {
                $query->where('status', 'like', "%{$keyword}%");
            })

            ->rawColumns(['project_info', 'code', 'start', 'end', 'status_badge'])
            ->make(true);
    }
    /*
    |-----------------------------------------
    | COMPANY LIST PAGE
    |-----------------------------------------
    */
    public function listCompany()
    {
        $companies = Company::latest()->get();

        $totalCompanies = Company::count();
        $totalProjects = Project::count();
        $totalCameras = Camera::count();
        // dd($companies);
        return view('admin.company.index', [
            'companies' => $companies,
            'totalCompanies' => $totalCompanies,
            'totalProjects' => $totalProjects,
            'totalCameras' => $totalCameras,
        ]);
    }

    /*
    |-----------------------------------------
    | CREATE COMPANY PAGE
    |-----------------------------------------
    */
    public function createCompany()
    {
        return view('admin.company.create');
    }

    /*
    |-----------------------------------------
    | STORE COMPANY
    |-----------------------------------------
    */
    public function storeCompany(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['nullable', 'max:255'],
            'phone' => ['nullable', 'regex:/^\+?[0-9]{7,15}$/'],
            'mobile' => ['nullable', 'regex:/^\+[1-9][0-9]{7,14}$/'],
            'website' => 'nullable|url|max:255',
            'description' => 'nullable|string',
            'address_1' => 'nullable|string|max:255',
            'address_2' => 'nullable|string|max:255',
            'country_id' => 'nullable|exists:countries,id',
            'state_province' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'status' => 'required|in:active,inactive',
            'logo' => 'nullable|image|max:2048',
            'city_id' => 'nullable|exists:cities,id',
        ]);

        try {
            DB::beginTransaction();

            if ($request->hasFile('logo')) {
                $validated['logo'] = $request->file('logo')->store('companies/logos', 'public');
            }

            $validated['created_by'] = auth()->id();

            $company = Company::create($validated);


            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'] ?? null,
                'password' => Hash::make('12345678'),
                'company_id' => $company->id,
            ]);
            Log::info('Company created', [
                'user' => $user,
                'company' => $company
            ]);

            setPermissionsTeamId($company->id);

            $role = Role::firstOrCreate([
                'name' => 'company',
                'guard_name' => 'web',
            ]);

            $user->assignRole($role);

            DB::commit();

            return redirect()->route('admin.company.index')
                ->with('success', 'Company created successfully.');

        } catch (\Throwable $e) {

            DB::rollBack();

            Log::error('Company creation failed', [
                'message' => $e->getMessage()
            ]);

            return redirect()->back()
                ->withInput()
                ->with('error', 'Something went wrong.');
        }
    }

    /*
    |-----------------------------------------
    | SHOW COMPANY
    |-----------------------------------------
    */
    public function show($id)
    {
        $company = Company::findOrFail($id);
        return view('admin.company.show', compact('company'));
    }

    /*
    |-----------------------------------------
    | EDIT COMPANY
    |-----------------------------------------
    */
    public function edit($id)
    {
        $company = Company::findOrFail($id);
        return view('admin.company.edit', compact('company'));
    }

    /*
    |-----------------------------------------
    | UPDATE COMPANY (EMPTY FOR NOW)
    |-----------------------------------------
    */
    public function update(Request $request, $id)
    {
        $company = Company::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['nullable', 'max:255'],
            'phone' => ['nullable'],
            'mobile' => ['nullable'],
            'website' => 'nullable|url',
            'description' => 'nullable|string',
            'address_1' => 'nullable|string',
            'address_2' => 'nullable|string',
            'country_id' => 'nullable|exists:countries,id',
            'city_id' => 'nullable|exists:cities,id',
            'state_province' => 'nullable|string',
            'postal_code' => 'nullable|string',
            'status' => 'required|in:active,inactive',
            'logo' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('logo')) {
            $validated['logo'] = $request->file('logo')->store('companies/logos', 'public');
        }

        $company->update($validated);

        return redirect()->route('admin.company.index')
            ->with('success', 'Company updated successfully.');
    }

    /*
    |-----------------------------------------
    | DELETE COMPANY
    |-----------------------------------------
    */
    public function destroy($id)
    {
        Company::where('id', $id)->delete();

        return redirect()->back()
            ->with('success', 'Company deleted successfully.');
    }
}