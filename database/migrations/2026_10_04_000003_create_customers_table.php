<?php

use App\Enums\CustomerStatus;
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
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('customer_code')->unique();
            $table->foreignId('region_id')->constrained('regions')->restrictOnDelete();
            $table->foreignId('package_id')->constrained('packages')->restrictOnDelete();
            $table->string('name');
            $table->string('phone');
            $table->text('address')->nullable();
            $table->string('nik')->nullable();
            $table->string('network_identifier')->nullable();
            $table->unsignedTinyInteger('billing_day')->index();
            $table->date('started_at');
            $table->date('ended_at')->nullable();
            $table->string('status')->default(CustomerStatus::ACTIVE->value)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
