<?php

declare(strict_types=1);

namespace Domain\Documents\Support\Mcp\Concerns;

use App\Mcp\Exceptions\ToolArgumentInvalid;
use App\Mcp\Support\ToolArgumentSet;
use App\Support\Data\RecordIdentity;
use Domain\Documents\Dtos\DraftTarget;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;

/**
 * @deprecated
 */
trait PublicationArguments
{
    /**
     * The schema of a document reference: its number or its id.
     */
    protected function referenceSchema(JsonSchema $schema): Type
    {
        return $schema->anyOf([$schema->integer()->min(1), $this->optionalRecordIdArgument($schema)])->required();
    }

    /**
     * The arguments of a new publication: its title, abstract, text or sealed upload, and the records it draws on.
     *
     * @return array<string, Type>
     */
    protected function newPublicationSchema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->max(240)->required(),
            'abstract' => $schema->string()->max(1000)->required(),
            'body' => $schema->string(),
            'upload_id' => $this->optionalRecordIdArgument($schema),
            'source_references' => $schema->array()->items($schema->string()->max(128))->max(50),
        ];
    }

    /**
     * The draft the document and edit arguments name, at the expected revision when one is given.
     */
    protected function target(ToolArgumentSet $arguments, int|null $expectedRevision = null): DraftTarget
    {
        $documentNumber = $arguments->recordReferenceText('doc_id');
        $token = $arguments->text('edit_id');

        return new DraftTarget(
            $documentNumber,
            $token,
            $expectedRevision,
        );
    }

    /**
     * @return list<RecordIdentity>
     */
    protected function sources(ToolArgumentSet $arguments): array
    {
        $sources = $arguments->optionalList('source_references');

        if ($this->exceedsSourceLimit($sources)) {
            throw ToolArgumentInvalid::for('source_references', 'at most 50 record references');
        }

        return array_map($this->source(...), $sources);
    }

    /** @param list<string> $sources */
    private function exceedsSourceLimit(array $sources): bool
    {
        return count($sources) > 50;
    }

    private function source(string $reference): RecordIdentity
    {
        $pieces = explode(':', $reference, 2);

        if ($this->hasMalformedReference($pieces)) {
            throw ToolArgumentInvalid::for('source_references', 'a list of record aliases and ids joined by a colon');
        }

        return RecordIdentity::read($pieces[0], strtolower($pieces[1]));
    }

    /** @param  array<array-key, mixed>  $pieces */
    private function hasMalformedReference(array $pieces): bool
    {
        return count($pieces) !== 2;
    }
}
