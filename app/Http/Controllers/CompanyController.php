<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\Company;
use App\Models\Project;
use App\Models\Camera;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class CompanyController extends Controller
{
    public function index()
    {
        setPermissionsTeamId(session('company_id'));
       $companyId = auth()->user()->company_id;

        $totalProjects = Project::where('company_id', $companyId)->count();

        $totalCameras = Camera::whereHas('project', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })->count();

        $camerasOnline = Camera::whereHas('project', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })
            ->where('status', 'online')
            ->where('last_seen_at', '>=', now()->subMinutes(2))
            ->count();

        $camerasOffline = $totalCameras - $camerasOnline;

        $projects = Project::where('company_id', $companyId)
            ->withCount([
                'cameras as online_count' => fn($q) => $q->where('status', 'online')->where('last_seen_at', '>=', now()->subMinutes(2)),
                'cameras as offline_count' => fn($q) => $q->where(fn($q) => $q->where('status', 'offline')->orWhere('last_seen_at', '<', now()->subMinutes(2))),
            ])
            ->latest()->get();

        $chartData = $projects->map(fn($p) => [
            'name' => $p->name,
            'online' => (int) $p->online_count,
            'offline' => (int) $p->offline_count,
        ])->values()->toArray();

        // ── Project Trend ────────────────────────────────────────────
        $trendPeriods = [
            'week' => ['days' => 7, 'format' => '%a', 'label' => 'This Week'],
            'month' => ['days' => 30, 'format' => '%d %b', 'label' => 'This Month'],
            '6month' => ['days' => 180, 'format' => '%b %Y', 'label' => 'Last 6 Months'],
            'year' => ['days' => 365, 'format' => '%b %Y', 'label' => 'This Year'],
        ];

        $trendData = [];

        foreach ($trendPeriods as $period => $config) {
            $groupFormat = match ($period) {
                'week' => 'Y-m-d',
                'month' => 'Y-m-d',
                '6month' => 'Y-m',
                'year' => 'Y-m',
            };

            $raw = Project::where('company_id', $companyId)
                ->where('created_at', '>=', now()->subDays($config['days'])->startOfDay())
                ->selectRaw("DATE_FORMAT(created_at, ?) as period_key, COUNT(*) as count", [
                    $period === 'week' || $period === 'month' ? '%Y-%m-%d' : '%Y-%m'
                ])
                ->groupBy('period_key')
                ->orderBy('period_key')
                ->pluck('count', 'period_key')
                ->toArray();

            // Build full date range so gaps show as 0
            $slots = [];
            $interval = $period === 'week' ? 1 :
                ($period === 'month' ? 1 : 30);
            $steps = $period === 'week' ? 7 :
                ($period === 'month' ? 30 :
                    ($period === '6month' ? 6 : 12));

            for ($i = 0; $i < $steps; $i++) {
                $date = match ($period) {
                    'week', 'month' => now()->subDays(($steps - 1 - $i))->format('Y-m-d'),
                    '6month', 'year' => now()->subMonths(($steps - 1 - $i))->format('Y-m'),
                };
                $label = match ($period) {
                    'week' => now()->subDays(($steps - 1 - $i))->format('D'),
                    'month' => now()->subDays(($steps - 1 - $i))->format('d M'),
                    '6month' => now()->subMonths(($steps - 1 - $i))->format('M Y'),
                    'year' => now()->subMonths(($steps - 1 - $i))->format('M Y'),
                };
                $slots[] = [
                    'label' => $label,
                    'count' => $raw[$date] ?? 0,
                ];
            }

            $trendData[$period] = $slots;
        }
        $camerasNeverSeen = Camera::whereHas('project', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })->whereNull('last_seen_at')->count();

        $cameraHealth = [
            ['label' => 'Online', 'value' => $camerasOnline, 'color' => '#4ade80'],  // light green
            ['label' => 'Offline', 'value' => $camerasOffline, 'color' => '#f87171'],  // light red
            ['label' => 'Never Seen', 'value' => $camerasNeverSeen, 'color' => '#cbd5e1'],  // slate
        ];

        $totalCompanies = Company::count();
        return view('company.dashbaord', compact(
            'projects',
            'totalProjects',
            'totalCameras',
            'camerasOnline',
            'camerasOffline',
            'chartData',
            'trendData',
            'cameraHealth',
            'camerasNeverSeen',
            'totalCompanies'
        ));
    }

    // CREATE COMPANY FORM
    public function createCompany()
    {
        $countries = Country::all();

        // Cities using Query Builder (NO MODEL needed)
        $cities = DB::table('cities')->get();

        return view('admin.company.create', compact('countries', 'cities'));
    }

    // STORE COMPANY (optional but usually needed)
    public function store(Request $request)
    {

        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        Company::create([
            'name' => $request->name,
            'created_by' => Auth::id(),
        ]);

        return redirect()->back()->with('success', 'Company created successfully');
    }

    

    public function datablesProject(Request $request)
    {
        $companyId = auth()->user()->company_id;

$projects = Project::where('company_id', $companyId)
    ->with(['city', 'country'])
    ->latest();

        return DataTables::of($projects)
            ->addColumn('project_info', function ($project) {
                return '
                <div>
                    <span class="font-semibold text-[13px] text-on-surface">' . e($project->name) . '</span>
                    <p class="text-[11px] text-text-muted mt-0.5">' . e($project->address_1) . '</p>
                </div>';
            })
            ->addColumn('code', function ($project) {
                return '<span class="text-[12px] font-mono bg-slate-100 text-slate-600 px-2 py-0.5 rounded-lg">'
                    . e($project->project_code) . '</span>';
            })
            ->addColumn('location', function ($project) {
                $city = $project->city?->name ?? '—';
                $country = $project->country?->name ?? '—';
                return '<span class="text-[13px] text-on-surface-variant">' . e($city) . ', ' . e($country) . '</span>';
            })
            ->addColumn('status_badge', function ($project) {
                $map = [
                    'active' => ['bg-green-100 text-green-700', 'bg-green-500'],
                    'inactive' => ['bg-slate-100 text-slate-500', 'bg-slate-400'],
                ];
                [$cls, $dot] = $map[$project->status] ?? ['bg-secondary/10 text-secondary', 'bg-secondary'];

                return '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold ' . $cls . '">
                        <span class="w-1.5 h-1.5 rounded-full ' . $dot . '"></span>
                        ' . ucfirst($project->status) . '
                    </span>';
            })
            ->addColumn('priority_badge', function ($project) {
                $map = [
                    'high' => 'bg-red-100 text-red-700',
                    'medium' => 'bg-amber-100 text-amber-700',
                    'low' => 'bg-blue-100 text-blue-700',
                ];
                $cls = $map[$project->priority] ?? 'bg-slate-100 text-slate-500';

                return '<span class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-semibold ' . $cls . '">'
                    . ucfirst($project->priority) . '</span>';
            })
            ->addColumn('actions', function ($project) {
                $viewUrl = route('company.projects.show', $project->id);
                $editUrl = route('company.projects.edit', $project->id);
                $deleteUrl = route('company.projects.destroy', $project->id);
                $csrf = csrf_field();
                $name = addslashes($project->name);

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

            ->filterColumn('project_info', function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%")
                        ->orWhere('address_1', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('status_badge', function ($query, $keyword) {
                $query->where('status', 'like', "%{$keyword}%");
            })
            ->filterColumn('priority_badge', function ($query, $keyword) {
                $query->where('priority', 'like', "%{$keyword}%");
            })

            ->rawColumns(['project_info', 'code', 'location', 'status_badge', 'priority_badge', 'actions'])
            ->make(true);
    }

   public function datatableCompany(Request $request)
{
    if (auth()->user()->role === 'super_admin') {
    $query = Company::query();
} else {
    $query = Company::where('id', auth()->user()->company_id);
}

    return DataTables::of($query)

        // Global search fix (MOST IMPORTANT)
        ->filter(function ($query) use ($request) {

            if ($request->has('search') && $request->search['value']) {

                $keyword = $request->search['value'];

                $query->where(function ($q) use ($keyword) {

                    $q->where('name', 'like', "%{$keyword}%")
                      ->orWhere('email', 'like', "%{$keyword}%")
                      ->orWhere('phone', 'like', "%{$keyword}%")
                      ->orWhere('mobile', 'like', "%{$keyword}%")
                      ->orWhere('website', 'like', "%{$keyword}%")
                      ->orWhere('address_1', 'like', "%{$keyword}%")
                      ->orWhere('address_2', 'like', "%{$keyword}%")
                      ->orWhere('status', 'like', "%{$keyword}%")
                      ->orWhere('id', 'like', "%{$keyword}%");
                });
            }
        })

        ->addColumn('profile', fn($c) => $c->name)
        ->addColumn('email', fn($c) => $c->email ?? '-')
        ->addColumn('phone', fn($c) => $c->phone ?? '-')
        ->addColumn('status', fn($c) => $c->status ?? 'active')

        ->addColumn('actions', function ($c) {
            return '<button class="px-2 py-1 bg-blue-500 text-white rounded">Edit</button>';
        })

        ->rawColumns(['actions'])
        ->make(true);
}
}