<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('social_accounts')) {
            Schema::create('social_accounts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('provider', 20);
                $table->string('provider_user_id', 191);
                $table->string('provider_email', 190)->nullable();
                $table->timestamps();
                $table->unique(['provider', 'provider_user_id'], 'uq_social_accounts_provider_user');
                $table->index(['user_id', 'provider'], 'idx_social_accounts_user');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('social_accounts');
    }
};
