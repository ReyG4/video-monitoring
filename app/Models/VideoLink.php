<?php

namespace App\Models;

use App\Enums\VideoPlatform;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class VideoLink extends Model
{
    use SoftDeletes;

    protected $fillable = ['title', 'platform', 'url', 'version'];

    protected function casts(): array
    {
        return [
            'platform' => VideoPlatform::class,
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}