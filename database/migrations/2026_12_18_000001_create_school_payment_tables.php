<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_payment_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->unique()->constrained('admins')->cascadeOnDelete();
            $table->decimal('agreed_amount', 12, 2)->default(0);
            $table->json('line_items')->nullable();
            $table->date('agreed_on')->nullable();
            $table->text('agreement_note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('school_payment_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('admins')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('paid_on');
            $table->string('payment_method', 40)->nullable();
            $table->string('reference', 120)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
            $table->index(['school_id', 'paid_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_payment_entries');
        Schema::dropIfExists('school_payment_accounts');
    }
};
