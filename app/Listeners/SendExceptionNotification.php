<?php

namespace App\Listeners;

use App\Jobs\SendExceptionNotification as SendExceptionNotificationJob;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Psr\Log\LogLevel;
use Throwable;

class SendExceptionNotification
{
    public function handle(MessageLogged $event): void
    {
        static $handling = false;

        $severe = [LogLevel::ERROR, LogLevel::CRITICAL, LogLevel::ALERT, LogLevel::EMERGENCY];

        if ($handling || app()->environment('local') || ! in_array($event->level, $severe, true)) {
            return;
        }

        // Slack is already in the logging stack — no need to duplicate
        $channels = config('logging.channels.stack.channels', []);

        if (config('logging.default') === 'slack' || in_array('slack', $channels, true)) {
            return;
        }

        $exception = $event->context['exception'] ?? null;

        // No more than once every 10 minutes for the same error
        $fingerprint = md5($event->level . $event->message . ($exception instanceof Throwable
            ? $exception::class . $exception->getFile() . $exception->getLine()
            : ''));

        if (! Cache::add("exception-notified:{$fingerprint}", true, now()->addMinutes(10))) {
            return;
        }

        $context = [];
        $request = request();

        if ($request->server('REQUEST_URI')) {
            $livewire = $request->hasHeader('X-Livewire') ? $this->livewireContext($request) : [];

            $context['url'] = $livewire['page'] ?? $request->url();

            if ($livewire !== []) {
                $context['livewire'] = Arr::only($livewire, ['component', 'method']);
            }
        }

        $user = Auth::user();

        if ($user instanceof User) {
            $context['user'] = [
                'id' => $user->getKey(),
                'name' => $user->display_label,
                'email' => $user->email,
            ];
        }

        // Build exception context manually to avoid the "Serialization of 'Closure' is not allowed" issue
        // The MessageLogged event's context array may contain closures that cannot be serialized when queuing jobs
        if ($exception instanceof Throwable) {
            // Extract only serializable exception data into a plain array structure
            $context['exception'] = [
                'class' => $exception::class,
                'message' => $exception->getMessage(),
                'code' => $exception->getCode(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => array_slice(
                    array_values(
                        array_filter(
                            array_map(
                                fn (array $frame) => isset($frame['file'], $frame['line'])
                                    ? $frame['file'] . ':' . $frame['line']
                                    : null,
                                $exception->getTrace()
                            )
                        )
                    ),
                    0,
                    20
                ),
            ];
        }

        $handling = true;

        try {
            SendExceptionNotificationJob::dispatch($event->level, $event->message, $context);
        } finally {
            $handling = false;
        }
    }

    /** @return array{page?: string, component?: string, method?: string} */
    private function livewireContext(Request $request): array
    {
        $component = $request->input('components.0');

        if (! is_array($component)) {
            return [];
        }

        $snapshot = json_decode((string) ($component['snapshot'] ?? ''), true);
        $memo = is_array($snapshot) ? ($snapshot['memo'] ?? []) : [];

        return array_filter([
            'page' => isset($memo['path'])
                ? $request->root() . '/' . ltrim((string) $memo['path'], '/')
                : $request->headers->get('referer'),
            'component' => $memo['name'] ?? null,
            'method' => $component['calls'][0]['method'] ?? null,
        ]);
    }
}
