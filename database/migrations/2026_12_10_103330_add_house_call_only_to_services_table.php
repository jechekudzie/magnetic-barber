<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The house-call card is its own menu with its own prices: a standard cut
     * is $40 at the door, not $10 plus a fee, and it carries kids' combinations
     * the shop price list has never had. Those lines are services flagged
     * house_call_only, kept off the shop price list and offered only when the
     * client chooses a house call.
     *
     * The card's prices are all-in, so the flat travel fee the branch used to
     * add on top would charge for the trip twice. The default $5 is zeroed;
     * a fee a manager has set to anything else is left alone.
     */
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->boolean('house_call_only')->default(false)->after('is_house_call_eligible');
        });

        DB::table('branches')->where('house_call_fee_cents', 500)->update(['house_call_fee_cents' => 0]);
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn('house_call_only');
        });
    }
};
