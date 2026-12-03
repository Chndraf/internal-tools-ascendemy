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
        Schema::table('emails', function (Blueprint $table) {
            if (! Schema::hasColumn('emails', 'author')) {
                $table->string('author')->nullable()->after('email');
            }

            if (! Schema::hasColumn('emails', 'title')) {
                $table->text('title')->nullable()->after('author');
            }

            if (! Schema::hasColumn('emails', 'doi')) {
                $table->string('doi')->nullable()->after('title');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('emails', function (Blueprint $table) {
            $columns = array_filter(['author', 'title', 'doi'], fn (string $column) => Schema::hasColumn('emails', $column));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
