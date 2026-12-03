<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $createIfMissing = static function (string $name, \Closure $definition): void {
            if (!Schema::hasTable($name)) {
                Schema::create($name, $definition);
            }
        };

        $createIfMissing('road_segments', function (Blueprint $table) {
            $table->id();
            $table->string('road_number')->unique();
            $table->string('road_name');
            $table->string('road_status');
            $table->decimal('length_km', 8, 2);
            $table->json('geometry');
            $table->timestamps();
        });

        $createIfMissing('damage_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('road_segment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('damage_type');
            $table->string('severity')->nullable();
            $table->text('description')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('image_path')->nullable();
            $table->enum('status', ['open', 'resolved'])->default('open');
            $table->enum('verification_status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_note')->nullable();
            $table->decimal('road_match_distance_m', 8, 2)->nullable();
            $table->foreignId('road_match_confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('road_match_confirmed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index(['verification_status', 'created_at']);
        });

        $createIfMissing('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('petugas_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('damage_report_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('road_segment_id')->nullable()->constrained()->nullOnDelete();
            $table->text('instruction');
            $table->string('status')->default('assigned');
            $table->timestamp('due_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['petugas_id', 'status']);
        });

        $createIfMissing('field_surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('damage_report_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('road_segment_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('condition', ['baik', 'sedang', 'rusak_ringan', 'rusak_berat']);
            $table->string('damage_type')->nullable();
            $table->string('severity')->nullable();
            $table->text('description')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('image_path')->nullable();
            $table->string('status')->default('submitted');
            $table->enum('verification_status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->timestamp('surveyed_at');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_note')->nullable();
            $table->timestamps();
            $table->index(
                ['road_segment_id', 'verification_status', 'surveyed_at'],
                'field_surveys_road_verification_surveyed_idx',
            );
        });

        $createIfMissing('road_handlings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('road_segment_id')->constrained()->restrictOnDelete();
            $table->foreignId('damage_report_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('handling_type', 100);
            $table->text('description');
            $table->string('status')->default('planned');
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->date('started_on')->nullable();
            $table->date('target_completion_on')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'updated_at']);
        });

        $createIfMissing('handling_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('road_handling_id')->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->enum('category', ['before', 'progress', 'result'])->default('progress');
            $table->text('caption')->nullable();
            $table->timestamps();
            $table->index(['road_handling_id', 'category']);
        });

        if (!Schema::hasIndex('field_surveys', 'field_surveys_road_verification_surveyed_idx')) {
            Schema::table('field_surveys', function (Blueprint $table) {
                $table->index(
                    ['road_segment_id', 'verification_status', 'surveyed_at'],
                    'field_surveys_road_verification_surveyed_idx',
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('handling_documents');
        Schema::dropIfExists('road_handlings');
        Schema::dropIfExists('field_surveys');
        Schema::dropIfExists('assignments');
        Schema::dropIfExists('damage_reports');
        Schema::dropIfExists('road_segments');
    }
};
