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
            $table->string('business_name');
            $table->string('city')->nullable();
            $table->string('slug')->unique();
            $table->string('edit_token', 64)->unique();
            // draft -> needs_input -> generated -> published ; ai_failed on AI outage
            $table->string('status', 20)->default('draft')->index();
            // pipeline stage reached: new, ingested, searched, extracted, generated
            $table->string('stage', 20)->default('new');
            $table->text('notes')->nullable();          // free text typed by the owner (trusted)
            $table->string('category')->nullable();
            $table->json('raw_facts')->nullable();      // facts extracted per source, before resolution
            $table->json('facts')->nullable();          // resolved fact sheet used for generation
            $table->json('content')->nullable();        // the website sections
            $table->json('warnings')->nullable();       // fact-guard warnings per section
            $table->text('last_error')->nullable();
            $table->boolean('built_without_ai')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            // file | link | social | google | search | notes
            $table->string('type', 20);
            $table->string('label')->nullable();
            $table->text('url')->nullable();
            $table->string('platform', 30)->nullable(); // instagram, facebook, ...
            $table->string('path')->nullable();         // stored file path (local disk)
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            // pending | ok | blocked | failed | excluded
            $table->string('status', 20)->default('pending');
            $table->longText('extracted_text')->nullable();
            $table->json('meta')->nullable();
            $table->json('injection_flags')->nullable(); // suspicious instruction-like text found
            $table->text('error')->nullable();
            $table->timestamps();
        });

        Schema::create('clarifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            // business_match | conflict | missing
            $table->string('kind', 20);
            $table->string('field', 60);
            $table->text('question');
            $table->json('options')->nullable();
            $table->text('answer')->nullable();
            $table->string('status', 20)->default('open'); // open | answered | skipped
            $table->timestamps();
        });

        Schema::create('site_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->json('content');
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_versions');
        Schema::dropIfExists('clarifications');
        Schema::dropIfExists('sources');
        Schema::dropIfExists('sites');
    }
};
