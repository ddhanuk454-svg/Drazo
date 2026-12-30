<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            if (! Schema::hasColumn('support_tickets', 'sender_name')) {
                $table->string('sender_name', 120)->nullable()->after('user_id');
            }
            if (! Schema::hasColumn('support_tickets', 'sender_email')) {
                $table->string('sender_email', 190)->nullable()->after('sender_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            if (Schema::hasColumn('support_tickets', 'sender_email')) {
                $table->dropColumn('sender_email');
            }
            if (Schema::hasColumn('support_tickets', 'sender_name')) {
                $table->dropColumn('sender_name');
            }
        });
    }
};
