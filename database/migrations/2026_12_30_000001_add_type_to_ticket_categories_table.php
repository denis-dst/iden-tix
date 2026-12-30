<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_categories', function (Blueprint $table) {
            if (!Schema::hasColumn('ticket_categories', 'type')) {
                $table->string('type', 32)->default('regular')->after('name');
                $table->index(['event_id', 'is_active', 'type']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('ticket_categories', function (Blueprint $table) {
            if (Schema::hasColumn('ticket_categories', 'type')) {
                $table->dropIndex(['event_id', 'is_active', 'type']);
                $table->dropColumn('type');
            }
        });
    }
};
