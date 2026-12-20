<?php

namespace App\Models;

use App\Models\Contracts\Blameable;
use App\Models\Contracts\SoftDeletable;
use App\Observers\MediaObserver;
use App\Policies\MediaPolicy;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\SoftDeletes;
use Mattiverse\Userstamps\Traits\Userstamps;
use Spatie\MediaLibrary\MediaCollections\Models\Media as BaseMedia;

#[ObservedBy(MediaObserver::class)]
#[UsePolicy(MediaPolicy::class)]
class Media extends BaseMedia implements Blameable, SoftDeletable
{
    use SoftDeletes;
    use Userstamps;

    public function isPdf(): bool
    {
        return (string) $this->mime_type === 'application/pdf';
    }

    public function isImage(): bool
    {
        return in_array((string) $this->mime_type, ['image/jpeg', 'image/png'], true);
    }

    public function isOptimizable(): bool
    {
        return $this->isPdf() || $this->isImage();
    }

    public function isOptimized(): bool
    {
        return (bool) $this->getCustomProperty('optimized', false);
    }

    public function getOptimizingAt(): ?string
    {
        return $this->getCustomProperty('optimizing_at');
    }

    public function getOptimizationAttempts(): int
    {
        return (int) $this->getCustomProperty('optimization_attempts', 0);
    }
}
