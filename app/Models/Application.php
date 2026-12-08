<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Application extends Model
{
    protected $fillable = [
        'user_id', 'course_id', 'batch_id', 'application_no',
        'full_name', 'nid', 'mobile', 'email', 'district', 'thana',
        'bank_name', 'bank_account', 'bank_branch',
        'full_name_bn', 'full_name_en', 'father_name_bn', 'father_name_en',
        'mother_name_bn', 'mother_name_en', 'birth_registration', 'date_of_birth',
        'blood_group', 'gender', 'has_disability', 'nationality', 'religion',
        'present_village', 'present_post_office', 'present_upazila', 'present_district',
        'permanent_village', 'permanent_post_office', 'permanent_upazila', 'permanent_district',
        'last_education', 'passing_year', 'education_session', 'document_paths', 'consented_at',
        'status', 'rejection_reason', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'nid' => 'encrypted',
        'bank_account' => 'encrypted',
        'birth_registration' => 'encrypted',
        'document_paths' => 'array',
        'date_of_birth' => 'date',
        'has_disability' => 'boolean',
        'consented_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
