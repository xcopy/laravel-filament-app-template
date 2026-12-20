<?php

use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;

function user(?string $guard = null): ?User
{
    return Auth::guard($guard)->user();
}

function localToday(): CarbonInterface
{
    return today(config('filament.timezone'));
}

function localNow(): CarbonInterface
{
    return now(config('filament.timezone'));
}

function relationshipName(string $name): string
{
    return str($name)
        ->beforeLast('_id')
        ->camel()
        ->toString();
}

function monthOptions(): array
{
    return collect(range(1, 12))
        ->mapWithKeys(fn ($month) => [
            $month => str(Carbon::create(month: $month, day: 1)->translatedFormat('F'))
                ->ucfirst()
                ->toString(),
        ])
        ->all();
}

function yearOptions(int $startYear = 2026): array
{
    $years = range(now()->year, $startYear);

    return array_combine($years, $years);
}
