<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table("menu_contents", function (Blueprint $table) {
            $table
                ->foreignId("superset_connection_id")
                ->nullable()
                ->after("superset_id")
                ->constrained("supersets")
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table("menu_contents", function (Blueprint $table) {
            $table->dropConstrainedForeignId("superset_connection_id");
        });
    }
};
