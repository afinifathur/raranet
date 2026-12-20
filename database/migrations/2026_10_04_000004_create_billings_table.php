<?php

use App\Enums\BillingStatus;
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
        Schema::create('billings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->date('billing_period')->index();
            $table->date('due_date')->index();
            $table->decimal('package_price', 15, 2);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('amount_due', 15, 2);
            $table->string('status')->default(BillingStatus::UNPAID->value)->index();
            $table->timestamps();

            $table->unique(['customer_id', 'billing_period']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('billings');
    }
};
