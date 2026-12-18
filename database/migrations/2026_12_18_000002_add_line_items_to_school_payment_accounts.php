<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('school_payment_accounts', 'line_items')) {
            Schema::table('school_payment_accounts', function (Blueprint $table) {
                $table->json('line_items')->nullable()->after('agreed_amount');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('school_payment_accounts', 'line_items')) {
            Schema::table('school_payment_accounts', function (Blueprint $table) {
                $table->dropColumn('line_items');
            });
        }
    }
};
