<?php

declare(strict_types=1);

namespace App\Processes;

use App\Access\Data\ClassFact;
use App\Access\Data\Operation;
use App\Access\Data\ResourceRequest;
use App\Access\Data\ShellNode;
use App\Agents\Enums\AccessType;
use App\Http\Data\Redirect;
use App\Processes\Data\RuleOrigin;
use App\Processes\Data\SyntaxOrigin;
use App\Processes\Data\Word;
use App\Shell\Data\Classification;
use App\Shell\Data\PartClassification;
use App\Shell\Enums\RedirectType;

/**
 * Turns the classification of one shell line into the operations an access policy decides: one per executable part,
 * needing Execute and its classes' access on its operands, and one per file redirect. A part the classifier could not
 * place matches no grant.
 */
final readonly class ShellOperations
{
    public const string SURFACE = 'shell';

    public const string UNKNOWN = 'shell:unknown';

    public const int DECLARATION_REVISION = 1;

    /**
     * @return list<Operation>
     */
    public function of(Classification $classification): array
    {
        $operations = [];

        foreach ($classification->parts as $part) {
            $node = $classification->tree->node($part->node);
            $operations[] = $this->operationOf($part, $node);
            array_push($operations, ...$this->redirectOperations($node));
        }

        return $operations;
    }

    private function operationOf(PartClassification $part, ShellNode $node): Operation
    {
        $words = array_map(fn (Word $word): string => $word->literal() ?? '', $node->words);

        $facts = array_values(
            array_filter($part->facts, fn (ClassFact $fact) => ! $fact->origin instanceof SyntaxOrigin),
        );

        $name = self::nameOf($part, $facts);

        if (! $part->isKnown() || $name === self::UNKNOWN) {
            return new Operation(self::SURFACE, self::UNKNOWN, [], [], $words, self::DECLARATION_REVISION);
        }

        $access = [AccessType::Execute];

        foreach ($facts as $fact) {
            array_push($access, ...$fact->class->accessTypes());
        }

        $accessTypes = array_values(array_unique($access, SORT_REGULAR));
        $resources = self::operandsOf($node);

        return new Operation(
            self::SURFACE,
            $name,
            $accessTypes,
            $resources,
            $words,
            self::DECLARATION_REVISION,
        );
    }

    /**
     * @return list<Operation>
     */
    private function redirectOperations(ShellNode $node): array
    {
        $operations = [];

        foreach ($node->redirects as $redirect) {
            $access = self::redirectAccess($redirect);

            if ($access === [] || ! $redirect->target instanceof Word) {
                continue;
            }

            $target = $redirect->target->literal();

            if ($target !== null) {
                $operations[] = new Operation(
                    self::SURFACE,
                    "shell:redirect.{$redirect->type->value}",
                    $access,
                    [ResourceRequest::path($target)],
                    [$target],
                    self::DECLARATION_REVISION,
                );
            }
        }

        return $operations;
    }

    /**
     * @return list<AccessType>
     */
    private static function redirectAccess(Redirect $redirect): array
    {
        return match ($redirect->type) {
            RedirectType::Input => [AccessType::Read],
            RedirectType::Output, RedirectType::Append, RedirectType::Clobber => [
                AccessType::Create,
                AccessType::Edit,
            ],
            RedirectType::ReadWrite => [
                AccessType::Read,
                AccessType::Create,
                AccessType::Edit,
            ],
            RedirectType::DuplicateInput, RedirectType::DuplicateOutput, RedirectType::Close,
            RedirectType::HereDocument, RedirectType::HereString => [],
        };
    }

    /**
     * The part's stable name: the rule that classified it, else its program; a part with neither is unknown.
     *
     * @param  list<ClassFact>  $facts
     */
    private static function nameOf(PartClassification $part, array $facts): string
    {
        foreach ($facts as $fact) {
            if ($fact->origin instanceof RuleOrigin) {
                return 'shell:'.$fact->origin->rule;
            }
        }

        if ($part->program === null) {
            return self::UNKNOWN;
        }

        return 'shell:'.$part->program->family;
    }

    /**
     * The literal operands after the program, which are not options, as workspace resources.
     *
     * @return list<ResourceRequest>
     */
    private static function operandsOf(ShellNode $node): array
    {
        $operands = [];

        foreach (array_slice($node->words, 1) as $word) {
            $text = $word->literal();

            if ($text !== null && $text !== '' && ! str_starts_with($text, '-')) {
                $operands[] = ResourceRequest::path($text);
            }
        }

        return $operands;
    }
}
