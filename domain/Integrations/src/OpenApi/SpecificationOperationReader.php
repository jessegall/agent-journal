<?php

declare(strict_types=1);

namespace Domain\Integrations\OpenApi;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Data\IntegrationActionData;
use Domain\Integrations\Data\ReadActionData;
use Domain\Integrations\Data\SignInChoiceData;
use Domain\Integrations\Enums\ActionMethod;
use Domain\Integrations\Exceptions\ActionUnavailable;
use Domain\Integrations\Support\OutsideText;

/**
 * Reads the operations of one spec into actions, and keeps the ways to sign in they name.
 */
final class SpecificationOperationReader
{
    /**
     * What the id of an operation has to look like to name an action.
     */
    private const string OPERATION_ID = '/\A[A-Za-z0-9][A-Za-z0-9_.\/:-]{0,119}\z/';

    /**
     * A path of plain steps and named places.
     */
    private const string PATH = '/\A(\/([A-Za-z0-9_.~!$&\'()*+,;=:@%-]|\{[A-Za-z0-9_.-]+\})*)+\z/';

    /**
     * The most characters of an action's label.
     */
    private const int LABEL_CHARACTER_LIMIT = 120;

    /**
     * The most characters of what an action does.
     */
    private const int DESCRIPTION_CHARACTER_LIMIT = 400;

    private readonly SpecificationSignInReader $signInReader;

    private readonly SpecificationFieldReader $fields;

    /**
     * Every way to sign in that was named, by its key.
     *
     * @var array<string, SignInChoiceData>
     */
    private array $signIns = [];

    /**
     * The ids of the operations read until now.
     *
     * @var array<string, true>
     */
    private array $operationIds = [];

    public function __construct(
        SpecificationDocument $document,
        private readonly SpecificationServerReader $servers,
        private readonly string $destination,
    ) {
        $this->signInReader = SpecificationSignInReader::of($document);
        $this->fields = new SpecificationFieldReader($document);
    }

    /**
     * Every way to sign in the operations read until now name.
     *
     * @return array<string, SignInChoiceData>
     */
    public function signIns(): array
    {
        return $this->signIns;
    }

    /**
     * The operation of the path as an action, or with the reason the journal cannot do it.
     *
     * @param  ActionMethod  $method
     * @param  string  $path
     * @param  SpecificationNode  $item  everything of the path
     * @param  SpecificationNode  $operation
     * @return ReadActionData
     */
    public function read(
        ActionMethod $method,
        string $path,
        SpecificationNode $item,
        SpecificationNode $operation,
    ): ReadActionData {
        $detail = "{$method->value} {$path}";

        $found = [
            'key' => $this->keyOf($operation)->getOrElse($detail),
            'label' => self::labelOf($operation)->getOrElse($detail),
            'detail' => $detail,
        ];

        try {
            return $this->offeredActionOf($method, $path, $item, $operation, $found);
        } catch (ActionUnavailable $unavailable) {
            return ReadActionData::from([
                ...$found,
                'reason' => $unavailable->getMessage(),
            ]);
        }
    }

    /**
     * The operation's own id, the first time it is named; none for an id that cannot name an action.
     *
     * @param  SpecificationNode  $operation
     * @return Option<string>
     */
    private function keyOf(SpecificationNode $operation): Option
    {
        $key = $operation->string('operationId')->filter($this->isFreeId(...));

        foreach ($key as $id) {
            $this->operationIds[$id] = true;
        }

        return $key;
    }

    /**
     * Whether the id can name an action and names none yet.
     */
    private function isFreeId(string $id): bool
    {
        return preg_match(self::OPERATION_ID, $id) === 1 && ! isset($this->operationIds[$id]);
    }

    /**
     * Refuses a path that is not plain, and an operation that runs at another address than its service.
     *
     * @param  string  $path
     * @param  SpecificationNode  $item
     * @param  SpecificationNode  $operation
     *
     * @throws ActionUnavailable
     */
    private function assertReachable(string $path, SpecificationNode $item, SpecificationNode $operation): void
    {
        if (preg_match(self::PATH, $path) !== 1 || preg_match('/(\A|\/)\.{1,2}(\/|\z)/', $path) === 1) {
            throw ActionUnavailable::path();
        }

        $owner = $operation->has('servers') ? $operation : $item;
        $servers = $owner->node('servers');

        if ($servers->isEmpty()) {
            return;
        }

        if (! $this->servers->addressIn($servers)->isSameAs(new Some($this->destination))) {
            throw ActionUnavailable::elsewhere();
        }
    }

    /**
     * Refuses an operation that needs a sign-in the journal cannot do.
     *
     * @param  bool  $isPublic
     * @param  list<SignInChoiceData>  $choices
     *
     * @throws ActionUnavailable
     */
    private static function assertCanSignIn(bool $isPublic, array $choices): void
    {
        if (! $isPublic && $choices === []) {
            throw ActionUnavailable::signIn();
        }
    }

    /**
     * The fields of the operation; refused when the journal may not reach its address.
     */
    private function fieldsOf(string $path, SpecificationNode $item, SpecificationNode $operation): ActionInput
    {
        $this->assertReachable($path, $item, $operation);

        return $this->fields->read($path, $item, $operation);
    }

    /**
     * What the service calls the operation.
     *
     * @param  SpecificationNode  $operation
     * @return Option<string>
     */
    private static function labelOf(SpecificationNode $operation): Option
    {
        return $operation->string('summary')->flatMap(OutsideText::plain(?, self::LABEL_CHARACTER_LIMIT));
    }

    /**
     * What the service says the operation does.
     *
     * @param  SpecificationNode  $operation
     * @return Option<string>
     */
    private static function descriptionOf(SpecificationNode $operation): Option
    {
        return $operation->string('description')->flatMap(OutsideText::plain(?, self::DESCRIPTION_CHARACTER_LIMIT));
    }

    /**
     * The operation as an action to choose, whose ways to sign in are kept for the whole service.
     *
     * @param  ActionMethod  $method
     * @param  string  $path
     * @param  SpecificationNode  $item
     * @param  SpecificationNode  $operation
     * @param  array{key: string, label: string, detail: string}  $found
     * @return ReadActionData
     *
     * @throws ActionUnavailable when the journal cannot send it
     */
    private function offeredActionOf(
        ActionMethod $method,
        string $path,
        SpecificationNode $item,
        SpecificationNode $operation,
        array $found,
    ): ReadActionData {
        $requirements = $this->signInReader->requirementsOf($operation);
        $choices = $this->signInReader->choicesOf($requirements);
        $isPublic = SpecificationSignInReader::allowsAnyone($requirements);

        self::assertCanSignIn($isPublic, $choices);

        $fields = $this->fieldsOf($path, $item, $operation);

        $this->signIns = [...$this->signIns, ...array_column($choices, null, 'key')];

        $action = IntegrationActionData::from([
            'key' => $found['key'],
            'label' => $found['label'],
            'description' => self::descriptionOf($operation),
            'method' => $method,
            'target' => $path,
            'fields' => $fields->fields,
            'format' => $fields->format,
            'isRead' => $method->is(ActionMethod::Get),
        ]);

        return ReadActionData::from([
            ...$found,
            'action' => $action,
            'signIns' => array_column($choices, 'key'),
            'isPublic' => $isPublic,
        ]);
    }
}
