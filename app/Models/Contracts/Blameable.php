<?php

namespace App\Models\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read User|null $creator
 * @property-read User|null $editor
 * @property-read User|null $destroyer
 *
 * @phpstan-require-extends Model
 */
interface Blameable
{
    public function creator(): BelongsTo;

    public function editor(): BelongsTo;

    public function destroyer(): BelongsTo;
}
