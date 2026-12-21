<?php

namespace App\Telegram\Commands;

use App\Support\DeploymentFact;
use App\Support\DeploymentInfo;
use SergiX44\Nutgram\Handlers\Type\Command\Command;
use SergiX44\Nutgram\Nutgram;

class WhoAreYouCommand implements Command
{
    public function description(): string
    {
        return 'Identify which environment this bot is running in';
    }

    public function __invoke(Nutgram $bot): void
    {
        $lines = array_map(
            fn (DeploymentFact $fact): string => "{$fact->label}: {$fact->value}",
            DeploymentInfo::facts(),
        );

        $bot->sendMessage(implode("\n", $lines));
    }
}
