<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scrape_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scrape_job_id')->constrained()->cascadeOnDelete();
            $table->text('title');
            $table->text('authors')->nullable();
            $table->string('country')->nullable();
            $table->string('email')->nullable();
            $table->string('doi')->nullable();
            $table->string('publication_date', 20)->nullable();
            $table->text('source_url')->nullable();
            $table->string('source_provider', 50);
            $table->timestamps();

            $table->index(['scrape_job_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scrape_results');
    }
};
