<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchoolExcelTemplate extends Model
{
    use BelongsToUser, HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'file_path',
        'original_filename',
        'sheet_name',
        'start_row',
        'header_mapping',
        'column_mapping',
    ];

    protected function casts(): array
    {
        return [
            'start_row' => 'integer',
            'header_mapping' => 'array',
            'column_mapping' => 'array',
        ];
    }
}
