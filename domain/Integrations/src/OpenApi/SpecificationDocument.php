<?php

declare(strict_types=1);

namespace Domain\Integrations\OpenApi;

use App\Engine\Options\Option;
use App\Engine\Records\Attributes\DecodesAnyJson;
use Domain\Integrations\Exceptions\SpecificationRefused;
use JsonException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;
use Illuminate\Container\Attributes\Scoped;

/**
 * The text of an OpenAPI spec as values, which opens the references inside it.
 */
#[Scoped]
final readonly class SpecificationDocument
{
    /**
     * The deepest nesting a spec may have.
     */
    private const int DEPTH_LIMIT = 64;

    /**
     * The most references that lead to each other.
     */
    private const int REFERENCE_LIMIT = 8;

    /**
     * The versions that are read.
     */
    private const string VERSION = '/\A3\.[01]\.\d+\z/';

    private function __construct(private SpecificationNode $root) {}

    /**
     * The document of the JSON or YAML text.
     *
     * @param  string  $text
     * @return self
     *
     * @throws SpecificationRefused for a text that is neither, or no OpenAPI spec of a version that is read
     */
    public static function of(string $text): self
    {
        $document = new self(self::nodeOf($text));

        $document->assertReadable();

        return $document;
    }

    /**
     * The document of one schema, whose references lead to parts of itself.
     */
    public static function ofSchema(SpecificationNode $schema): self
    {
        return new self($schema);
    }

    /**
     * Whether it is a spec of Swagger, the version before OpenAPI 3.
     */
    public function isSwagger(): bool
    {
        return $this->root->holds('swagger', '2.0');
    }

    /**
     * The value with the name at the top of the document; empty when there is none.
     */
    public function section(string $name): SpecificationNode
    {
        return $this->root->node($name);
    }

    /**
     * The text with the name at the top of the document.
     *
     * @param  string  $name
     * @return Option<string>
     */
    public function string(string $name): Option
    {
        return $this->root->string($name);
    }

    /**
     * The node itself, or the part of the document its reference leads to; empty for a reference that leads outside the
     * document, nowhere or in a circle.
     */
    public function open(SpecificationNode $node): SpecificationNode
    {
        $opened = $node;

        for ($steps = 0; $steps < self::REFERENCE_LIMIT; $steps++) {
            $reference = $opened->string('$ref');

            if ($reference->isEmpty()) {
                return $opened;
            }

            $opened = $this->at($reference->get());
        }

        return SpecificationNode::of([]);
    }

    /**
     * The part of the document a local reference names, such as #/components/schemas/City.
     */
    private function at(string $reference): SpecificationNode
    {
        if (! str_starts_with($reference, '#/')) {
            return SpecificationNode::of([]);
        }

        $found = $this->root;

        foreach (explode('/', substr($reference, 2)) as $step) {
            $name = strtr(rawurldecode($step), [
                '~1' => '/',
                '~0' => '~',
            ]);

            $found = $found->node($name);
        }

        return $found;
    }

    /**
     * Whether it is a version that is read, with the addresses every spec has.
     */
    private function isSupported(): bool
    {
        $isOpenApi = $this->string('openapi')->filter(self::isReadVersion(...))->isDefined();

        return ($this->isSwagger() || $isOpenApi) && ! $this->section('paths')->isEmpty();
    }

    /**
     * Refuses a document that is no spec, or one of a version that is not read.
     *
     * @throws SpecificationRefused
     */
    private function assertReadable(): void
    {
        if ($this->root->isEmpty()) {
            throw SpecificationRefused::unreadable();
        }

        if (! $this->isSupported()) {
            throw SpecificationRefused::unsupportedVersion();
        }
    }

    /**
     * The values of the JSON or YAML text.
     *
     * @param  string  $text
     * @return SpecificationNode
     *
     * @throws SpecificationRefused
     */
    private static function nodeOf(string $text): SpecificationNode
    {
        if (str_starts_with(ltrim($text), '{')) {
            return self::jsonOf($text);
        }

        return self::yamlOf($text);
    }

    /**
     * Whether specs of the version are read.
     */
    private static function isReadVersion(string $version): bool
    {
        return preg_match(self::VERSION, $version) === 1;
    }

    /**
     * The values of the JSON text.
     *
     * @param  string  $text
     * @return SpecificationNode
     *
     * @throws SpecificationRefused
     */
    #[DecodesAnyJson]
    private static function jsonOf(string $text): SpecificationNode
    {
        try {
            return SpecificationNode::of(json_decode($text, true, self::DEPTH_LIMIT, JSON_THROW_ON_ERROR));
        } catch (JsonException $failed) {
            throw SpecificationRefused::unreadable($failed);
        }
    }

    /**
     * The values of the YAML text, without aliases, tags or objects.
     *
     * @param  string  $text
     * @return SpecificationNode
     *
     * @throws SpecificationRefused
     */
    private static function yamlOf(string $text): SpecificationNode
    {
        try {
            $values = Yaml::parse($text, Yaml::PARSE_EXCEPTION_ON_INVALID_TYPE | Yaml::PARSE_EXCEPTION_ON_ALIAS);

            return SpecificationNode::of($values);
        } catch (ParseException $failed) {
            throw SpecificationRefused::unreadable($failed);
        }
    }
}
