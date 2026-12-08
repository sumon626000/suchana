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
        Schema::table('applications', function (Blueprint $table) {
            $table->string('full_name_bn')->nullable();
            $table->string('full_name_en')->nullable();
            $table->string('father_name_bn')->nullable();
            $table->string('father_name_en')->nullable();
            $table->string('mother_name_bn')->nullable();
            $table->string('mother_name_en')->nullable();
            $table->text('birth_registration')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('blood_group', 5)->nullable();
            $table->string('gender', 20)->nullable();
            $table->boolean('has_disability')->nullable();
            $table->string('nationality', 80)->nullable();
            $table->string('religion', 80)->nullable();
            $table->string('present_village')->nullable();
            $table->string('present_post_office')->nullable();
            $table->string('present_upazila')->nullable();
            $table->string('present_district')->nullable();
            $table->string('permanent_village')->nullable();
            $table->string('permanent_post_office')->nullable();
            $table->string('permanent_upazila')->nullable();
            $table->string('permanent_district')->nullable();
            $table->string('last_education')->nullable();
            $table->unsignedSmallInteger('passing_year')->nullable();
            $table->string('education_session', 40)->nullable();
            $table->json('document_paths')->nullable();
            $table->timestamp('consented_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn([
                'full_name_bn', 'full_name_en', 'father_name_bn', 'father_name_en',
                'mother_name_bn', 'mother_name_en', 'birth_registration', 'date_of_birth',
                'blood_group', 'gender', 'has_disability', 'nationality', 'religion',
                'present_village', 'present_post_office', 'present_upazila', 'present_district',
                'permanent_village', 'permanent_post_office', 'permanent_upazila', 'permanent_district',
                'last_education', 'passing_year', 'education_session', 'document_paths', 'consented_at',
            ]);
        });
    }
};
