<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Drop the incorrectly named table if it exists
        Schema::dropIfExists('table_password_reset_tokens');
        
        // Create the correct table
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('password_reset_tokens');
        // Optionally recreate the old table if needed for rollback
        Schema::create('table_password_reset_tokens', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });
    }
};