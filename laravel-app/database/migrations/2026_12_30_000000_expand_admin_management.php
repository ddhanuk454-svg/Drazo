<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'is_featured')) {
            Schema::table('products', function (Blueprint $table) {
                $table->boolean('is_featured')->default(false)->after('sales_count');
            });
        }

        if (! Schema::hasTable('return_requests')) {
            Schema::create('return_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
                $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
                $table->string('reason', 500);
                $table->string('status', 30)->default('requested');
                $table->decimal('requested_amount', 12, 2)->default(0);
                $table->text('admin_note')->nullable();
                $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('support_tickets')) {
            Schema::create('support_tickets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('subject', 180);
                $table->text('message');
                $table->string('status', 30)->default('open');
                $table->text('admin_note')->nullable();
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('coupons')) {
            Schema::create('coupons', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('discount_type', 20);
                $table->decimal('discount_value', 10, 2);
                $table->decimal('minimum_order', 12, 2)->default(0);
                $table->unsignedInteger('usage_limit')->nullable();
                $table->unsignedInteger('usage_count')->default(0);
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('marketing_campaigns')) {
            Schema::create('marketing_campaigns', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('campaign_type', 30);
                $table->decimal('discount_percentage', 5, 2)->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('banners')) {
            Schema::create('banners', function (Blueprint $table) {
                $table->id();
                $table->string('title', 180);
                $table->string('image_path', 500);
                $table->string('link_url', 500)->nullable();
                $table->string('placement', 40)->default('homepage');
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('admin_activity_logs')) {
            Schema::create('admin_activity_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('event_key', 80);
                $table->string('description', 500);
                $table->timestamp('created_at')->useCurrent();
                $table->index('created_at');
            });
        }

        if (! Schema::hasTable('admin_roles')) {
            Schema::create('admin_roles', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->json('permissions');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('admin_user_roles')) {
            Schema::create('admin_user_roles', function (Blueprint $table) {
                $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
                $table->foreignId('role_id')->constrained('admin_roles')->restrictOnDelete();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('admin_roles') && Schema::hasTable('admin_user_roles') && Schema::hasTable('users')) {
            $roleId = DB::table('admin_roles')->where('name', 'Super administrator')->value('id');
            if (! $roleId) {
                $roleId = DB::table('admin_roles')->insertGetId([
                    'name' => 'Super administrator',
                    'permissions' => json_encode(['*']),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('users')->where('role', 'admin')->pluck('id')->each(function ($userId) use ($roleId) {
                DB::table('admin_user_roles')->updateOrInsert(
                    ['user_id' => $userId],
                    ['role_id' => $roleId, 'created_at' => now(), 'updated_at' => now()]
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_user_roles');
        Schema::dropIfExists('admin_roles');
        Schema::dropIfExists('admin_activity_logs');
        Schema::dropIfExists('banners');
        Schema::dropIfExists('marketing_campaigns');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('return_requests');

        if (Schema::hasTable('products') && Schema::hasColumn('products', 'is_featured')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('is_featured');
            });
        }
    }
};
