<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Quotation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'customer_name',
        'customer_mobile',
        'state',
        'quote_for',
        'system_type',
        'capacity',
        'rate',
        'maintenance_period',
        'tata_kit',
        'battery_type',
        'battery_backup_hours',
        'state_subsidy',
        'central_subsidy',
        'central_subsidy_amount',
        'state_subsidy_amount',
        'total_subsidy',
        'effective_cost',
        'monthly_energy_generation',
        'yearly_energy_generation',
        'gbi_amount',
        'five_years_gbi',
        'file_path',
        'total_amount'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}