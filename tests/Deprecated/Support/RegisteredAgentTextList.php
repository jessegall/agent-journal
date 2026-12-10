<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Deprecated\Domains\DomainRegistry;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Every text registered for agents, Core's and each booted domain's, by its key.
 */
final class RegisteredAgentTextList
{
    /**
     * @return array<string, string>
     */
    public static function in(Application $app): array
    {
        $translator = $app->make(Translator::class);
        $owners = ['core' => 'agent'];

        foreach ($app->make(DomainRegistry::class)->all() as $entry) {
            $owner = Str::snake($entry->name);
            $owners[$owner] = "{$owner}::agent";
        }

        $texts = [];

        foreach ($owners as $owner => $file) {
            $lines = $translator->get($file);

            foreach (is_array($lines) ? Arr::dot($lines) : [] as $name => $line) {
                $texts["{$owner}.{$name}"] = (string) $line;
            }
        }

        return $texts;
    }
}
