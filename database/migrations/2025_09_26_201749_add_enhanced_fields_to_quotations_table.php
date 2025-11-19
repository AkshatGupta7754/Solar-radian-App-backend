<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('quotations', function (Blueprint $table) {
            // Add the new fields
            $table->string('maintenance_period')->nullable()->after('rate');
            $table->string('tata_kit')->nullable()->after('maintenance_period');
            $table->string('battery_type')->nullable()->after('tata_kit');
            $table->integer('battery_backup_hours')->nullable()->after('battery_type');
            $table->string('state_subsidy')->nullable()->after('battery_backup_hours');
            $table->string('central_subsidy')->nullable()->after('state_subsidy');
            $table->decimal('central_subsidy_amount', 12, 2)->default(0)->after('central_subsidy');
            $table->decimal('state_subsidy_amount', 12, 2)->default(0)->after('central_subsidy_amount');
            $table->decimal('total_subsidy', 12, 2)->default(0)->after('state_subsidy_amount');
            $table->decimal('effective_cost', 12, 2)->default(0)->after('total_subsidy');
            $table->decimal('monthly_energy_generation', 12, 2)->default(0)->after('effective_cost');
            $table->decimal('yearly_energy_generation', 12, 2)->default(0)->after('monthly_energy_generation');
            $table->decimal('gbi_amount', 12, 2)->default(0)->after('yearly_energy_generation');
            $table->decimal('five_years_gbi', 12, 2)->default(0)->after('gbi_amount');
            
            // Remove the old system_offer field if it exists and you don't need it
            // $table->dropColumn('system_offer');
        });
    }

    public function down()
    {
        Schema::table('quotations', function (Blueprint $table) {
            // Reverse the changes
            $table->dropColumn([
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
                'five_years_gbi'
            ]);
        });
    }
};