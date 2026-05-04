<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteSetting extends Model
{
    protected $fillable = [
        'logo_path',
        'system_name',
        'school_name',
        'ai_chat_enabled',
        'google_login_enabled',
        'otp_login_enabled',
        'pdf_export_enabled',
    ];

    protected function casts(): array
    {
        return [
            'ai_chat_enabled' => 'boolean',
            'google_login_enabled' => 'boolean',
            'otp_login_enabled' => 'boolean',
            'pdf_export_enabled' => 'boolean',
        ];
    }
}
