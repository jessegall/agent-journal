<?php

declare(strict_types=1);

namespace Domain\Integrations\OpenApi;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Data\SignInChoiceData;
use Domain\Integrations\Data\SignInCredentialData;
use Domain\Integrations\Enums\SignInType;

/**
 * Reads from a spec which complete ways to sign in an operation accepts, as far as the journal can do them.
 */
final readonly class SpecificationSignInReader
{
    /**
     * What the name of a header or query value looks like.
     */
    private const string FIELD_NAME = '/\A[A-Za-z0-9_.\[\]-]{1,100}\z/';

    /**
     * The HTTP ways to sign in the journal can do, by the name a spec gives them.
     */
    private const array HTTP_SCHEMES = [
        'bearer' => SignInType::Bearer,
        'basic' => SignInType::Basic,
    ];

    /**
     * @param  SpecificationDocument  $document
     * @param  SpecificationNode  $schemes  the ways the spec declares, by name
     */
    private function __construct(private SpecificationDocument $document, private SpecificationNode $schemes) {}

    /**
     * The reader of the document's own ways to sign in.
     */
    public static function of(SpecificationDocument $document): self
    {
        return new self($document, self::schemesOf($document));
    }

    /**
     * The ways to sign in the document declares.
     */
    private static function schemesOf(SpecificationDocument $document): SpecificationNode
    {
        if ($document->isSwagger()) {
            return $document->section('securityDefinitions');
        }

        return $document->section('components')->node('securitySchemes');
    }

    /**
     * The requirements an operation has: its own, else those of the whole spec.
     */
    public function requirementsOf(SpecificationNode $operation): SpecificationNode
    {
        return $operation->child('security')->getOrElse($this->document->section('security'));
    }

    /**
     * Whether the requirements allow a request without any sign-in.
     */
    public static function allowsAnyone(SpecificationNode $requirements): bool
    {
        return $requirements->isEmpty() || in_array([], $requirements->values(), true);
    }

    /**
     * Every way of the requirements the journal can sign in with.
     *
     * @param  SpecificationNode  $requirements
     * @return list<SignInChoiceData>
     */
    public function choicesOf(SpecificationNode $requirements): array
    {
        $choices = [];

        foreach ($requirements->nodes() as $requirement) {
            foreach ($this->choiceOf($requirement) as $choice) {
                $choices[] = $choice;
            }
        }

        return $choices;
    }

    /**
     * The way that needs everything the requirement names; none when one of them is nothing the journal can do, or two
     * of them would stand at the same position.
     *
     * @param  SpecificationNode  $requirement
     * @return Option<SignInChoiceData>
     */
    private function choiceOf(SpecificationNode $requirement): Option
    {
        $names = array_keys($requirement->values());
        $credentials = [];
        $positions = [];

        foreach ($names as $name) {
            foreach ($this->credentialOf((string) $name) as $credential) {
                $credentials[] = $credential;

                $positions[] = self::positionOf($credential);
            }
        }

        $isComplete = $credentials !== [] && count($credentials) === count($names);

        if (! $isComplete || $positions !== array_unique($positions)) {
            return new None();
        }

        return new Some(SignInChoiceData::of($credentials));
    }

    /**
     * What a request needs for the named scheme; none for one the journal cannot do.
     *
     * @param  string  $name
     * @return Option<SignInCredentialData>
     */
    private function credentialOf(string $name): Option
    {
        $scheme = $this->document->open($this->schemes->node($name));

        return $scheme->string('type')
            ->flatMap(self::typeOf(?, $scheme))
            ->map(SignInCredentialData::ofScheme(?, $name, $scheme));
    }

    /**
     * How the journal signs in with the scheme. An access token of OAuth is pasted as a bearer token.
     *
     * @param  string  $type
     * @param  SpecificationNode  $scheme
     * @return Option<SignInType>
     */
    private static function typeOf(string $type, SpecificationNode $scheme): Option
    {
        return match ($type) {
            'oauth2', 'openIdConnect' => new Some(SignInType::Bearer),
            'basic' => new Some(SignInType::Basic),
            'http' => $scheme->string('scheme')->flatMap(self::httpTypeOf(...)),
            'apiKey' => self::keyTypeOf($scheme),
            default => new None(),
        };
    }

    /**
     * The way to sign in an HTTP scheme names, in capitals or not.
     *
     * @param  string  $scheme
     * @return Option<SignInType>
     */
    private static function httpTypeOf(string $scheme): Option
    {
        return Option::fromArraysValue(self::HTTP_SCHEMES, strtolower($scheme));
    }

    /**
     * Whether the key stands in a header or in the query; none for a cookie or a name no request may carry.
     *
     * @param  SpecificationNode  $scheme
     * @return Option<SignInType>
     */
    private static function keyTypeOf(SpecificationNode $scheme): Option
    {
        $field = $scheme->string('name')->filter(self::isFieldName(...));

        if ($scheme->holds('in', 'query')) {
            return $field->map(static fn (): SignInType => SignInType::Query);
        }

        if ($scheme->holds('in', 'header')) {
            return $field
                ->filterNot(ReservedHeaderRegistry::isReserved(...))
                ->map(static fn (): SignInType => SignInType::Header);
        }

        return new None();
    }

    /**
     * Whether a header or a query value may have the name.
     */
    private static function isFieldName(string $name): bool
    {
        return preg_match(self::FIELD_NAME, $name) === 1;
    }

    /**
     * The header or the query value of the request the credential fills.
     */
    private static function positionOf(SignInCredentialData $credential): string
    {
        $type = $credential->type->is(SignInType::Query) ? SignInType::Query : SignInType::Header;
        $field = strtolower($credential->field->getOrElse('authorization'));

        return "{$type->value}:{$field}";
    }
}
