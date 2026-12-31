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
        Schema::table('doc_templates', function (Blueprint $table) {
            $table->json('table_columns')->nullable()->after('footer_html');
            $table->boolean('include_all_statuses')->default(false)->after('table_columns');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('doc_templates', function (Blueprint $table) {
            $table->dropColumn(['table_columns', 'include_all_statuses']);
        });
    }
};
