<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('project_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->onDelete('cascade');
            $table->integer('order')->default(1);
            $table->string('name');
            $table->boolean('is_completed')->default(false);
            $table->text('notes')->nullable();
            $table->decimal('amount', 10, 2)->nullable();
            $table->string('received_by')->nullable();
            $table->string('survey_employee')->nullable();
            $table->date('delivery_date')->nullable();
            $table->string('delivery_employee')->nullable();
            $table->date('installation_start_date')->nullable();
            $table->date('installation_end_date')->nullable();
            $table->date('inspection_date')->nullable();
            $table->string('inspection_by')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('project_stages');
    }
};