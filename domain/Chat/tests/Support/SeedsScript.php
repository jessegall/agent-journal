<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Resources\ScriptResource;
use Domain\Scripts\ScriptsApi;

/**
 * Seeds a script a chat can be about.
 */
trait SeedsScript
{
    /**
     * A new script of the acting actor.
     */
    private function script(): ScriptResource
    {
        return $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Review',
            'source' => "ON Journal.Agents.Hooks.PromptSubmitted\n  YIELD \"Read the diff.\"\nEND\n",
        ]));
    }
}
