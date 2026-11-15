<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Monolog\Handler\SlackWebhookHandler;
use Monolog\Logger;

class SendExceptionNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [30, 120];

    public int $timeout = 30;

    public function __construct(
        public string $level,
        public string $message,
        public array $context = []
    ) {}

    public function handle(): void
    {
        $config = config('logging.channels.slack');

        if (empty($config['url'])) {
            return;
        }

        $logger = new Logger('logger');
        $logger->pushHandler(
            new SlackWebhookHandler(
                webhookUrl: $config['url'],
                username: $config['username'] ?? 'Laravel Log',
                iconEmoji: $config['emoji'] ?? ':boom:',
                includeContextAndExtra: true,
                level: $this->level,
            )
        );

        $logger->log($this->level, $this->message, $this->context);
    }
}
