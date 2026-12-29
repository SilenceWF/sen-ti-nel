<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // The gate a guard works at. Empty: may choose any.
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
        });

        // A copy of the ERP's rows for a day, so the gate keeps working when the ERP does not answer.
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->date('day')->index();
            $table->string('ref', 80);
            $table->string('tab', 30)->default('');
            $table->string('section', 200)->default('');
            $table->unsignedInteger('position')->default(0);
            foreach (['code', 'town', 'carrier', 'plate', 'company', 'seller', 'picker', 'weight', 'pallets', 'parcels', 'proexo', 'timolo', 'document_no'] as $column) {
                $table->string($column)->default('');
            }
            $table->text('note')->nullable();
            $table->string('plate_key', 40)->default('')->index();
            $table->timestamps();
            $table->unique(['day', 'ref']);
        });

        // What the guards record. A company car may leave first and come back later.
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained();
            $table->string('kind', 12)->index();
            $table->string('plate', 40)->nullable();
            $table->string('plate_key', 40)->nullable()->index();
            $table->string('name')->nullable();
            $table->string('company')->nullable();
            $table->string('reason', 500)->nullable();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('order_code')->nullable();
            $table->timestamp('arrived_at')->nullable()->index();
            $table->timestamp('left_at')->nullable()->index();
            $table->foreignId('arrived_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('left_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 200)->nullable();
            $table->foreignId('cancelled_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('anonymised_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
        Schema::dropIfExists('orders');
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('site_id'));
        Schema::dropIfExists('sites');
    }
};
