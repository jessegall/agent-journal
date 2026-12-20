<?php

declare(strict_types=1);

namespace Domain\Integrations\OpenApi;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use GuzzleHttp\Psr7\UriResolver;
use GuzzleHttp\Psr7\Utils;

/**
 * Reads from a spec at which address its service answers.
 */
final readonly class SpecificationServerReader
{
    /**
     * @param  SpecificationDocument  $document
     * @param  Option<string>  $source  the address the spec itself was read from
     */
    public function __construct(private SpecificationDocument $document, private Option $source = new None()) {}

    /**
     * The address of the service: the first https one the spec names; none when it names none.
     *
     * @return Option<string>
     */
    public function address(): Option
    {
        if ($this->document->isSwagger()) {
            return $this->swaggerAddress();
        }

        return $this->addressIn($this->document->section('servers'));
    }

    /**
     * The first https address of the servers, its variables filled with what the spec gives them.
     *
     * @param  SpecificationNode  $servers
     * @return Option<string>
     */
    public function addressIn(SpecificationNode $servers): Option
    {
        foreach ($servers->nodes() as $server) {
            $address = $server->string('url')
                ->map(self::filled(?, $server->node('variables')))
                ->flatMap($this->httpsAddressOf(...));

            if ($address->isDefined()) {
                return $address;
            }
        }

        return new None();
    }

    /**
     * The url with each variable replaced by its default.
     */
    private static function filled(string $url, SpecificationNode $variables): string
    {
        $filled = $url;

        foreach ($variables->nodes() as $name => $variable) {
            foreach ($variable->value('default')->filter(is_scalar(...)) as $default) {
                $filled = str_replace("{{$name}}", (string) $default, $filled);
            }
        }

        return $filled;
    }

    /**
     * The address of a Swagger spec: its host and base path, or where the spec was read from when it names no host.
     *
     * @return Option<string>
     */
    private function swaggerAddress(): Option
    {
        $path = $this->document->string('basePath')->getOrElse('/');

        $url = $this->document->string('host')
            ->map(static fn (string $host): string => "https://{$host}{$path}")
            ->getOrElse($path);

        return $this->httpsAddressOf($url);
    }

    /**
     * The url as a plain https address, read from where the spec stands when it is relative; none for any other.
     *
     * @param  string  $url
     * @return Option<string>
     */
    private function httpsAddressOf(string $url): Option
    {
        return $this->fullUrlOf($url)->filter(self::isPlainHttps(...))->map(rtrim(?, '/'));
    }

    /**
     * The url with its host; none for a relative one of a spec that was pasted.
     *
     * @param  string  $url
     * @return Option<string>
     */
    private function fullUrlOf(string $url): Option
    {
        if (parse_url($url, PHP_URL_SCHEME) !== null) {
            return new Some($url);
        }

        return $this->source->map(self::resolved(?, $url));
    }

    /**
     * The relative url as a full one.
     */
    private static function resolved(string $source, string $url): string
    {
        $base = Utils::uriFor($source);
        $relative = Utils::uriFor($url);

        return (string) UriResolver::resolve($base, $relative);
    }

    /**
     * Whether the address is https with nothing behind its path and no variable left open.
     */
    private static function isPlainHttps(string $address): bool
    {
        return str_starts_with($address, 'https://') && strpbrk($address, '?#{}') === false;
    }
}
