<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('route')->default('');
            $table->string('address')->default('');
            $table->boolean('doc_today')->default(false);
        });

        // What people type over the ERP's order: it stays with the order on every day it shows up.
        Schema::create('order_edits', function (Blueprint $table) {
            $table->id();
            $table->string('ref', 80)->unique();
            $table->string('carrier')->nullable();
            $table->string('plate', 40)->nullable();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Orders moved into production by hand. They leave the list when the ERP shows them invoiced.
        Schema::create('production_orders', function (Blueprint $table) {
            $table->id();
            $table->string('ref', 80)->index();
            $table->string('code')->default('');
            $table->string('company')->default('');
            $table->string('weight')->default('');
            $table->date('ordered_on');
            $table->foreignId('added_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('done_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_orders');
        Schema::dropIfExists('order_edits');
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['route', 'address', 'doc_today']));
    }
};
