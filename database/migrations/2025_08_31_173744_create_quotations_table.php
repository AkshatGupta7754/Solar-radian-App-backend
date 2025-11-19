<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('customer_name');
            $table->string('customer_mobile');
            $table->string('state');
            $table->string('quote_for'); // RESIDENTIAL, COMMERCIAL, RWA
            $table->string('system_type'); // On-Grid, Off-Grid, Hybrid
            $table->decimal('capacity', 10, 2);
            $table->decimal('rate', 10, 2);
            $table->string('maintenance_period')->nullable(); // 1 Year, 2 Years, etc.
            $table->string('tata_kit')->nullable(); // Yes, No
            $table->string('battery_type')->nullable(); // VRLA, Li-Ion
            $table->integer('battery_backup_hours')->nullable();
            $table->string('state_subsidy')->nullable(); // Yes, No
            $table->string('central_subsidy')->nullable(); // Yes, No
            $table->decimal('central_subsidy_amount', 12, 2)->default(0);
            $table->decimal('state_subsidy_amount', 12, 2)->default(0);
            $table->decimal('total_subsidy', 12, 2)->default(0);
            $table->decimal('effective_cost', 12, 2)->default(0);
            $table->decimal('monthly_energy_generation', 12, 2)->default(0);
            $table->decimal('yearly_energy_generation', 12, 2)->default(0);
            $table->decimal('gbi_amount', 12, 2)->default(0);
            $table->decimal('five_years_gbi', 12, 2)->default(0);
            $table->string('file_path');
            $table->decimal('total_amount', 12, 2);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('quotations');
    }
};