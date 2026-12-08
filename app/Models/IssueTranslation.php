<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IssueTranslation extends Model
{
    public $timestamps = false;

    protected $table = 'issue_translations';

    protected $fillable = [
        'issue_id',
        'locale',
        'name',
        'description',
        'editor_note',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Issue::class, 'issue_id');
    }
}
