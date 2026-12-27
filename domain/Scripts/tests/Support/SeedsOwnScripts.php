<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Support;

use App\Engine\Options\None;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Resources\ScriptResource;

/**
 * Seeds a script of the signed-in actor.
 */
trait SeedsOwnScripts
{
    /**
     * A new script that answers each prompt.
     */
    private function script(): ScriptResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(
                    name: 'Review',
                    source: "ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  SEND \"Read the diff.\"\nEND\n",
                ),
            ),
        );
    }
}
