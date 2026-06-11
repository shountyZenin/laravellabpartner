<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('label', 100);
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('label', 150);
            $table->string('group', 50);
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        Schema::create('collection_centers', function (Blueprint $table) {
            $table->id();
            $table->string('center_name');
            $table->string('owner_name');
            $table->string('phone', 20);
            $table->string('email', 191)->unique();
            $table->text('address');
            $table->string('plain_password')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained();
            $table->string('email', 191)->unique();
            $table->string('password');
            $table->string('name');
            $table->foreignId('collection_center_id')->nullable()->constrained();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191)->unique();
            $table->timestamps();
        });

        Schema::create('sample_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191)->unique();
            $table->timestamps();
        });

        Schema::create('tube_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191)->unique();
            $table->timestamps();
        });

        Schema::create('tests', function (Blueprint $table) {
            $table->id();
            $table->string('test_name');
            $table->foreignId('category_id')->constrained();
            $table->decimal('mrp', 10, 2);
            $table->foreignId('sample_type_id')->constrained();
            $table->foreignId('tube_type_id')->constrained();
            $table->boolean('is_fasting_required')->default(false);
            $table->unsignedInteger('tat_hours');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active');
        });

        Schema::create('collection_center_test_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_center_id')->constrained()->cascadeOnDelete();
            $table->foreignId('test_id')->constrained()->cascadeOnDelete();
            $table->decimal('center_price', 10, 2);
            $table->timestamps();

            $table->unique(['collection_center_id', 'test_id'], 'cc_test_price_unique');
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_no', 32)->unique();
            $table->foreignId('collection_center_id')->constrained();
            $table->string('patient_name');
            $table->unsignedInteger('patient_age');
            $table->enum('patient_gender', ['M', 'F', 'O']);
            $table->string('patient_phone', 20)->nullable();
            $table->string('referred_by')->nullable();
            $table->enum('status', ['pending', 'collected', 'in_lab', 'reported', 'cancelled'])->default('pending');
            $table->decimal('total_amount', 10, 2);
            $table->timestamp('booked_at');
            $table->timestamp('collected_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['collection_center_id', 'booked_at']);
            $table->index(['status', 'booked_at']);
            $table->index('booked_at');
        });

        Schema::create('booking_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('test_id')->constrained();
            $table->string('test_name');
            $table->decimal('mrp', 10, 2);
            $table->decimal('center_price', 10, 2);
            $table->decimal('line_amount', 10, 2);
            $table->foreignId('sample_type_id')->constrained();
            $table->foreignId('tube_type_id')->constrained();
            $table->unsignedInteger('tat_hours');
            $table->boolean('is_fasting_required');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_items');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('collection_center_test_prices');
        Schema::dropIfExists('tests');
        Schema::dropIfExists('tube_types');
        Schema::dropIfExists('sample_types');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('users');
        Schema::dropIfExists('collection_centers');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
