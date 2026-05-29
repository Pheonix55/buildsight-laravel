<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Project;
use App\Models\Country;
use App\Models\City;

class Company extends Model
{
    protected $fillable = [
        'name',
        'description',
        'email',
        'mobile',
        'phone',
        'logo',
        'address_1',
        'address_2',
        'country_id',
        'city_id',
        'website',
        'state_province',
        'postal_code',
        'status',
        'created_by',
    ];

    public function users()
    {
        return $this->hasMany(User::class,'company_id');
    }

    public function projects()
    {
        return $this->hasMany(Project::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ✅ INSIDE CLASS
    public function country()
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    public function city()
    {
        return $this->belongsTo(City::class, 'city_id');
    }
}