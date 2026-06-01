<?php
use App\Models\Company;
use App\Models\City;
use Illuminate\Support\Facades\Storage;

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuildSightController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\RoleController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CameraController;
use App\Http\Controllers\CountryController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\StorageController;


Route::middleware(['auth', 'role:super_admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminController::class, 'index'])
            ->name('dashboard');

        // Route::get('/company', [AdminController::class, 'companydasboard'])
        //     ->name('company.index');
    
        Route::get('/company/create', [CompanyController::class, 'createCompany'])
            ->name('company.create');
        Route::post('/company', [AdminController::class, 'storeCompany'])
            ->name('company.store');
        Route::get('/company', [AdminController::class, 'listCompany'])
            ->name('company.index');
        Route::get('/company/{id}', [AdminController::class, 'show'])
            ->name('company.show');
        Route::get('/company/{id}/edit', [AdminController::class, 'edit'])
            ->name('company.edit');
        Route::put('/company/{id}', [AdminController::class, 'update'])
            ->name('company.update');
        Route::delete('/company/{id}', [AdminController::class, 'destroy'])
            ->name('company.destroy');





        //storage routes
        Route::get('/storage', [StorageController::class, 'index'])->name('storage.index');
        Route::get('/storage/create', [StorageController::class, 'create'])->name('storage.create');
        Route::post('/storage/store', [StorageController::class, 'store'])->name('storage.store');
        Route::get('/storage/edit/{id}', [StorageController::class, 'edit'])->name('storage.edit');
        Route::get('/storage/show/{id}', [StorageController::class, 'show'])->name('storage.show');
        Route::put('/storage/update/{id}', [StorageController::class, 'update'])->name('storage.update');
        Route::get('/storage/delete/{id}', [StorageController::class, 'delete'])->name('storage.delete');



        Route::put('roles/{role}/permissions', [RoleController::class, 'updatePermissions'])->name('role.update.permission');
        Route::put('roles/{role}/users', [RoleController::class, 'updateUsers'])->name('roles.update.users');
    });
Route::middleware(['auth'])
    ->prefix('company')
    ->name('company.')
    ->group(function () {

        Route::get('/', [CompanyController::class, 'index'])->name('dashboard');

        Route::get('/users', [InvitationController::class, 'index'])
            ->name('users.index');

        Route::post('/invitations', [InvitationController::class, 'store'])
            ->name('invitations.store');

        Route::post('/invitations/{invitation}/resend', [InvitationController::class, 'resend'])
            ->name('invitations.resend');

        Route::delete('/invitations/{invitation}', [InvitationController::class, 'cancel'])
            ->name('invitations.cancel');

        Route::put('/invitations/{invitation}/role', [InvitationController::class, 'assignRole'])
            ->name('invitations.role');
        Route::get('projects', [ProjectController::class, 'index'])->name('projects.index');
        Route::get('projects/create', [ProjectController::class, 'create'])->name('projects.create');
        Route::get('projects/edit/{project}', [ProjectController::class, 'edit'])->name('projects.edit');
        Route::post('projects', [ProjectController::class, 'store'])->name('projects.store');
        Route::get('projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
        Route::put('projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
        Route::delete('projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
        Route::get('/cameras/create', [CameraController::class, 'create'])
            ->name('cameras.create');

        Route::get('/cameras', [CameraController::class, 'index'])->name('cameras.index');
        Route::get('/cameras/{camera}', [CameraController::class, 'show'])->name('cameras.show');
        Route::get('/cameras/{camera}/edit', [CameraController::class, 'edit'])->name('cameras.edit');

        Route::post('cameras', [\App\Http\Controllers\CameraController::class, 'store'])
            ->name('cameras.store');
        Route::put('/cameras/{camera}', [CameraController::class, 'update'])->name('cameras.update');
        Route::delete('/cameras/{camera}', [CameraController::class, 'destroy'])->name('cameras.destroy');
        Route::get('/cameras/create', [CameraController::class, 'create'])
            ->name('cameras.create');


        // COUNTRIES
        Route::get('/countries', [CountryController::class, 'index'])->name('countries.index');

        Route::get('/countries/create', [CountryController::class, 'create'])->name('countries.create');

        Route::post('/countries', [CountryController::class, 'store'])->name('countries.store');

        Route::get('/countries/{id}', [CountryController::class, 'show'])->name('countries.show');

        Route::get('/countries/{id}/edit', [CountryController::class, 'edit'])->name('countries.edit');

        Route::put('/countries/{id}', [CountryController::class, 'update'])->name('countries.update');

        Route::delete('/countries/{id}', [CountryController::class, 'destroy'])->name('countries.destroy');

        // CITIES
        Route::get('/cities', [CityController::class, 'index'])->name('cities.index');
        Route::get('/cities/create', [CityController::class, 'create'])->name('cities.create');
        Route::post('/cities', [CityController::class, 'store'])->name('cities.store');
        Route::get('/cities/{id}', [CityController::class, 'show'])->name('cities.show');
        Route::get('/cities/{id}/edit', [CityController::class, 'edit'])->name('cities.edit');
        Route::put('/cities/{id}', [CityController::class, 'update'])->name('cities.update');
        Route::delete('/cities/{id}', [CityController::class, 'destroy'])->name('cities.destroy');

    });
Route::get('/projects/{project}', [ProjectController::class, 'show'])
    ->name('company.projects.show');

Route::get('/invitations/accept/{token}', [InvitationController::class, 'accept'])
    ->name('invitations.accept');

Route::post('/invitations/accept/{token}', [InvitationController::class, 'completeRegistration'])
    ->name('invitations.complete');


Route::middleware(['auth', 'role:super_admin,company'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::resource('roles', RoleController::class)->except(['show', 'create', 'edit']);
        Route::resource('permissions', PermissionController::class);

        Route::put('roles/{role}/permissions', [RoleController::class, 'updatePermissions'])->name('role.update.permission');
        Route::put('roles/{role}/users', [RoleController::class, 'updateUsers'])->name('roles.update.users');
    });
Route::middleware(['auth'])
    ->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])
            ->name('logout');
    });


Route::get('/', [AuthController::class, 'index'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'RegisterView'])->name('register');
Route::get('/password/reset/request', [AuthController::class, 'passwordRequest'])->name('password.request');



Route::prefix('company')->name('company.')->group(function () {

    Route::get('/project/images', [BuildSightController::class, 'index'])->name('project.images.index');

    Route::post('api/timelapse/upload', [BuildSightController::class, 'apiTimelapseUpload'])
        ->name('api.timelapse.upload');

    // Secure FTP image proxy
    Route::get('/image', [BuildSightController::class, 'serveImage'])->name('image.serve');

    //viedeo serve
    Route::get('/timelapse/serve', [BuildSightController::class, 'serveTimelapse'])
        ->name('timelapse.serve');

    // JSON APIs
    Route::prefix('api')->name('api.')->group(function () {
        Route::get('/browse', [BuildSightController::class, 'apiBrowse'])->name('browse');
        Route::get('/timelapse', [BuildSightController::class, 'apiTimelapse'])->name('timelapse');
        Route::get('/comparison', [BuildSightController::class, 'apiComparison'])->name('comparison');
    });
});


Route::get('/api/cities/{country}', function ($countryId) {
    return \App\Models\City::where('country_id', $countryId)
        ->orderBy('name')
        ->get(['id', 'name']);
});




Route::
    // middleware(['auth', 'role:super_admin'])
    // ->
    prefix('datatable')
    ->name('datatable.')
    ->group(function () {
        Route::get('/company', [AdminController::class, 'datablesCompany'])->name('company');
        Route::get('/project', [AdminController::class, 'datablesProject'])->name('project');
        Route::get('/company/project', [CompanyController::class, 'datablesProject'])->name('company.project');

    });









Route::get('/ftp-debug', function () {
    $setting = \App\Models\Storage::first();

    $pathsToTry = [
        '',
        '/',
        'public_html',
        'public_html/alsehan.com',
        'public_html/alsehan.com/buildsight',
        '/home/gp7wxtam94pn/public_html/alsehan.com/buildsight',
        'home/gp7wxtam94pn/public_html/alsehan.com/buildsight',
    ];

    $results = [];

    foreach ($pathsToTry as $root) {
        \Illuminate\Support\Facades\Config::set('filesystems.disks.ftp_test', [
            'driver' => 'ftp',
            'host' => $setting->ip,
            'username' => $setting->username,
            'password' => $setting->password,
            'port' => 21,
            'root' => $root,
            'passive' => true,
            'ssl' => false,
            'timeout' => 10,
        ]);

        try {
            $dirs = \Illuminate\Support\Facades\Storage::disk('ftp_test')->directories('');
            $results[$root] = ['ok' => true, 'dirs' => $dirs];
        } catch (\Exception $e) {
            $results[$root] = ['ok' => false, 'error' => $e->getMessage()];
        }

        // Force Laravel to re-resolve the disk next iteration
        app('filesystem')->forgetDisk('ftp_test');
    }

    return response()->json($results);
});

// Temporary route to create the folder
Route::get('/ftp-mkdir', function () {
    $setting = \App\Models\Storage::first();

    \Illuminate\Support\Facades\Config::set('filesystems.disks.ftp_buildsight', [
        'driver' => 'ftp',
        'host' => $setting->ip,
        'username' => $setting->username,
        'password' => $setting->password,
        'port' => 21,
        'root' => 'public_html/alsehan.com/buildsight',
        'passive' => true,
        'ssl' => false,
        'timeout' => 30,
    ]);

    \Illuminate\Support\Facades\Storage::disk('ftp_buildsight')->makeDirectory('project1');

    return response()->json([
        'dirs' => \Illuminate\Support\Facades\Storage::disk('ftp_buildsight')->directories('')
    ]);
});

Route::get('/ftp-ls', function () {
    $setting = \App\Models\Storage::first();

    \Illuminate\Support\Facades\Config::set('filesystems.disks.ftp_buildsight', [
        'driver' => 'ftp',
        'host' => $setting->ip,
        'username' => $setting->username,
        'password' => $setting->password,
        'port' => 21,
        'root' => '',
        'passive' => true,
        'ssl' => false,
        'timeout' => 30,
    ]);

    $disk = \Illuminate\Support\Facades\Storage::disk('ftp_buildsight');
    $base = 'public_html/alsehan.com/buildsight/home/gp7wxtam94pn/public_html/alsehan.com/buildsight/project1';

    return response()->json([
        'dirs' => $disk->directories($base),
        'files' => $disk->files($base),
        'recursive' => $disk->allFiles($base),
    ]);
});