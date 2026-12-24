<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** Several saved delivery addresses per customer; the first is the default (still mirrored in users.address). */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('addresses')->nullable()->after('address');
        });

        DB::table('users')->whereNotNull('address')->orderBy('id')->each(function ($user) {
            $address = json_decode($user->address, true);
            if (is_array($address) && ! empty($address['line1'])) {
                DB::table('users')->where('id', $user->id)->update(['addresses' => json_encode([['id' => Str::lower(Str::random(10))] + $address])]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('addresses');
        });
    }
};
