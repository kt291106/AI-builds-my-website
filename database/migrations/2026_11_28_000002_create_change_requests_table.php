<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Changes the owner asked for in Live Studio ("make it green", "shorter headline"...).
        Schema::create('change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->text('instruction');
            $table->text('summary')->nullable();       // what the AI says it changed
            $table->json('operations')->nullable();    // the operations we actually applied
            $table->json('rejected')->nullable();      // operations blocked by guardrails, with reason
            $table->text('needs_info')->nullable();    // facts the AI would need from the owner
            $table->string('status', 20)->default('applied'); // applied | failed | undone
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('change_requests');
    }
};
