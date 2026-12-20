<?php

namespace App\States;

use App\Models\Contracts\Commentable;
use App\Models\Contracts\Stateful;
use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\ModelStates\Transition as BaseTransition;

abstract class Transition extends BaseTransition
{
    public function __construct(
        protected Model&Stateful $model,
        protected array $data = []
    ) {}

    public function blockers(): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    protected function attributes(): array
    {
        return [];
    }

    protected function date(): ?Carbon
    {
        $date = $this->data['date'] ?? null;

        if (! is_string($date) || ! filled($date)) {
            return null;
        }

        try {
            $parsed = Carbon::parse($date);
        } catch (InvalidFormatException) {
            return null;
        }

        return $parsed->getLastErrors() === false ? $parsed : null;
    }

    protected function reason(): ?string
    {
        $reason = $this->data['reason'] ?? null;

        return is_string($reason) && filled($reason) ? $reason : null;
    }

    /** @return class-string<State> */
    abstract protected function to(): string;

    protected function comment(): ?string
    {
        $comment = $this->data['comment'] ?? null;

        if (! is_string($comment) || ! filled($comment)) {
            return null;
        }

        return sprintf('%s: %s', __('Comment'), $comment);
    }

    protected function dateComment(?string $label = null): ?string
    {
        $date = $this->date();

        return $date instanceof Carbon
            ? sprintf('%s: %s', $label ?? __('Date'), $date->default())
            : null;
    }

    protected function reasonComment(?string $label = null): ?string
    {
        $reason = $this->reason();

        return $reason
            ? sprintf('%s: %s', $label ?? __('Reason'), $reason)
            : null;
    }

    protected function dateAndReasonComment(
        ?string $dateLabel = null,
        ?string $reasonLabel = null
    ): ?string {
        $dateComment = $this->dateComment($dateLabel);
        $reasonComment = $this->reasonComment($reasonLabel);

        if ($dateComment === null || $reasonComment === null) {
            return null;
        }

        return implode("\n", [$dateComment, $reasonComment]);
    }

    public function handle(): Model
    {
        return DB::transaction(function () {
            $to = $this->to();

            foreach ($this->attributes() as $key => $value) {
                $this->model->setAttribute($key, $value);
            }

            $this->model->setAttribute('state', new $to($this->model));
            $this->model->save();

            if ($this->model instanceof Commentable && ($comment = $this->comment())) {
                $this->model->comment($comment);
            }

            return $this->model;
        });
    }
}
