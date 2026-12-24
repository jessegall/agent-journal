<?php

declare(strict_types=1);

namespace Domain\Integrations\OpenApi;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Data\ReadActionData;
use Domain\Integrations\Data\ServiceReadingData;
use Domain\Integrations\Data\SignInChoiceData;
use Domain\Integrations\Enums\ActionMethod;
use Domain\Integrations\Enums\IntegrationSource;
use Domain\Integrations\Exceptions\SpecificationRefused;
use Domain\Integrations\Support\OutsideText;

/**
 * Reads an OpenAPI spec into the service it describes: its address, the ways to sign in and every action.
 */
final readonly class OpenApiReader
{
    /**
     * The most actions a service may have.
     */
    public const int ACTION_LIMIT = 5_000;

    /**
     * The most characters of a service's name.
     */
    public const int NAME_CHARACTER_LIMIT = 80;

    /**
     * What stands beside the methods of a path and is none.
     */
    private const array NO_METHODS = ['parameters', 'servers', 'summary', 'description', '$ref'];

    /**
     * The service the spec describes.
     *
     * @param  string  $text
     * @param  Option<string>  $source  the address the spec was read from; none for a pasted one
     * @param  Option<string>  $address  the address the owner gives for the service, in place of the one in the spec
     * @param  Option<string>  $fallback  the address of the service when the spec names none
     * @return ServiceReadingData
     *
     * @throws SpecificationRefused
     */
    public function read(
        string $text,
        Option $source = new None(),
        Option $address = new None(),
        Option $fallback = new None(),
    ): ServiceReadingData {
        $document = SpecificationDocument::of($text);
        $servers = new SpecificationServerReader($document, $source);

        $destination = $address->orElse($servers->address())
            ->orElse($fallback)
            ->getOrThrow(SpecificationRefused::withoutAddress());

        $operations = new SpecificationOperationReader($document, $servers, $destination);

        $actions = $this->actionsOf($document, $operations);

        $name = $document->section('info')->string('title')
            ->flatMap(OutsideText::plain(?, self::NAME_CHARACTER_LIMIT))
            ->getOrElse((string) parse_url($destination, PHP_URL_HOST));

        return ServiceReadingData::from([
            'source' => IntegrationSource::OpenApi,
            'name' => $name,
            'destination' => $destination,
            'signIns' => $this->signInsOf($operations->signIns(), $actions),
            'actions' => $actions,
        ]);
    }

    /**
     * Every action of the spec, in its own order.
     *
     * @param  SpecificationDocument  $document
     * @param  SpecificationOperationReader  $operations
     * @return list<ReadActionData>
     *
     * @throws SpecificationRefused
     */
    private function actionsOf(SpecificationDocument $document, SpecificationOperationReader $operations): array
    {
        $actions = [];

        foreach ($document->section('paths')->nodes() as $path => $item) {
            $opened = $document->open($item);

            foreach ($opened->without(self::NO_METHODS)->nodes() as $name => $operation) {
                $method = ActionMethod::tryFrom(strtoupper((string) $name));

                if ($method === null || $method->is(ActionMethod::Tool)) {
                    continue;
                }

                $action = $operations->read($method, (string) $path, $opened, $operation);

                $actions[$action->key] ??= $action;

                if (count($actions) > self::ACTION_LIMIT) {
                    throw SpecificationRefused::tooManyActions(self::ACTION_LIMIT);
                }
            }
        }

        return array_values($actions);
    }

    /**
     * The ways to sign in that at least one action uses.
     *
     * @param  array<string, SignInChoiceData>  $signIns
     * @param  list<ReadActionData>  $actions
     * @return list<SignInChoiceData>
     */
    private function signInsOf(array $signIns, array $actions): array
    {
        $used = array_merge(...array_column($actions, 'signIns'));

        return array_values(array_intersect_key($signIns, array_flip($used)));
    }
}
