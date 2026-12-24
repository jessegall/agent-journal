<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Str;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * What a tunnel is opened with, as it was typed; what is left out stays.
 */
final class UpdateTunnelAccessData extends CommandData
{
    /**
     * The name of a server, with or without the https in front of it that is copied along.
     */
    private const string SERVER = '~^(https://)?([a-z0-9-]+\.)+[a-z][a-z0-9-]+/?$~iD';

    /**
     * What a program is given in its environment: one word, without a character that ends it.
     */
    private const string KEY = '/^[\x21-\x7e]+$/D';

    /**
     * @param  Option<string>  $server
     * @param  Option<string>  $key
     */
    public function __construct(
        #[Trimmed]
        #[Max(200), Regex(self::SERVER)]
        public readonly Option $server,
        #[Trimmed]
        #[SensitiveParameter]
        #[Max(500), Regex(self::KEY)]
        public readonly Option $key,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  Option<string>  $server
     * @param  Option<string>  $key
     * @return static
     */
    public static function new(Option $server = new None(), #[SensitiveParameter] Option $key = new None()): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The name of the server alone.
     *
     * @return Option<string>
     */
    public function serverName(): Option
    {
        return $this->server->map(
            static fn (string $typed): string => Str::of($typed)->lower()->chopStart('https://')->chopEnd('/')->toString(),
        );
    }
}
