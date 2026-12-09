<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The extra angles of a cut — left, right and back — keyed by view. The
     * existing image_path stays the front view and the cover.
     */
    public function up(): void
    {
        Schema::table('styles', function (Blueprint $table) {
            $table->json('view_paths')->nullable()->after('image_path');
        });
    }

    public function down(): void
    {
        Schema::table('styles', function (Blueprint $table) {
            $table->dropColumn('view_paths');
        });
    }
};
