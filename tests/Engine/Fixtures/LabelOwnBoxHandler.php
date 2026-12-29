<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

#[Handles(LabelOwnBoxCommand::class)]
final readonly class LabelOwnBoxHandler extends CommandHandler
{
    public function handle(Box $box, LabelBoxData $data): Box
    {
        $box->updateWith($data);

        return $box;
    }
}
