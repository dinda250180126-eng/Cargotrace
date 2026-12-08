<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('status', 30)->default('CREATED')->change();

            if (! Schema::hasColumn('shipments', 'estimated_arrival')) {
                $table->dateTime('estimated_arrival')->nullable()->after('expected_arrival');
            }

            if (! Schema::hasColumn('shipments', 'current_location')) {
                $table->string('current_location')->nullable()->after('status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (Schema::hasColumn('shipments', 'current_location')) {
                $table->dropColumn('current_location');
            }
            if (Schema::hasColumn('shipments', 'estimated_arrival')) {
                $table->dropColumn('estimated_arrival');
            }
        });
    }
};
