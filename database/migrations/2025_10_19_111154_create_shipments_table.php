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
         Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('company_name');
            $table->string('shipment_number')->unique();
            $table->foreignId('importer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('port_id')->constrained('ports');
            $table->text('description');
            $table->decimal('value_usd', 12, 2);
            $table->enum('status', ['pending', 'accepted', 'refused'])->default('pending');
            $table->string('invoice_path')->nullable();
            $table->string('packing_list_path')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};