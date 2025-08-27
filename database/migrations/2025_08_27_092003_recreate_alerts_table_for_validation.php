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
        // Drop and recreate the alerts table with new structure
        Schema::dropIfExists('alerts');
        
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->string('description');
            $table->enum('severity', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->enum('status', ['pending_validation', 'validated', 'rejected', 'dispatched', 'responding', 'resolved'])->default('pending_validation');
            $table->timestamp('alert_timestamp');
            
            // Legacy fields (for backward compatibility)
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('acknowledged_at')->nullable();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            
            // New validation fields
            $table->string('image_path')->nullable();
            $table->enum('validation_status', ['pending', 'validated', 'rejected'])->default('pending');
            $table->foreignId('validated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('validated_at')->nullable();
            $table->text('validation_notes')->nullable();
            
            // Respondent fields
            $table->foreignId('responded_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('responded_at')->nullable();
            $table->text('response_notes')->nullable();
            $table->json('response_metadata')->nullable();
            
            // Citizen app fields
            $table->string('citizen_name')->nullable();
            $table->string('citizen_phone')->nullable();
            
            $table->timestamps();
            
            // Indexes
            $table->index(['latitude', 'longitude']);
            $table->index('status');
            $table->index('validation_status');
            $table->index('severity');
            $table->index('alert_timestamp');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alerts');
        
        // Recreate original alerts table structure
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->string('description');
            $table->enum('severity', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->enum('status', ['active', 'acknowledged', 'resolved', 'dismissed'])->default('active');
            $table->timestamp('alert_timestamp');
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('acknowledged_at')->nullable();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->index(['latitude', 'longitude']);
            $table->index('status');
            $table->index('severity');
            $table->index('alert_timestamp');
        });
    }
};
