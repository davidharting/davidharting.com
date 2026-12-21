<?php

namespace App\Telegram\Commands;

use SergiX44\Nutgram\Handlers\Type\Command\Command;
use SergiX44\Nutgram\Nutgram;

class WhoamiCommand implements Command
{
    public function description(): string
    {
        return 'Get your Telegram User ID';
    }

    public function __invoke(Nutgram $bot): void
    {
        $bot->sendMessage((string) $bot->user()?->id);
    }
}
