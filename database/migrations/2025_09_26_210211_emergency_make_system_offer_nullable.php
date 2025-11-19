<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // Emergency fix - make system_offer nullable using raw SQL
        DB::statement('ALTER TABLE quotations MODIFY system_offer VARCHAR(255) NULL');
    }

    public function down()
    {
        DB::statement('ALTER TABLE quotations MODIFY system_offer VARCHAR(255) NOT NULL');
    }
};