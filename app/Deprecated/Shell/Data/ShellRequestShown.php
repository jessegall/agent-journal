<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Data;

use App\Deprecated\Processes\Resources\ReaderRevisionResource;
use App\Deprecated\Shell\Models\ShellRequest;
use App\Deprecated\Shell\Resources\RuleProposalResource;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * A held command request: its line, its state, the steps left and its proposals and readers.
 *
 * @deprecated
 */
final class ShellRequestShown extends Data
{
    /**
     * @param  list<string>  $steps
     * @param  list<array{proposal_id: string, state: string, revision: int}>  $proposals
     * @param  list<array{reader_revision_id: string, declaration_revision: int, proven: bool}>  $readers
     */
    public function __construct(
        #[Ulid]
        #[MapName('request_id')]
        public readonly string $requestId,
        public readonly string $operation,
        public readonly string $line,
        public readonly string $state,
        public readonly array $steps,
        public readonly string $next,
        public readonly array $proposals,
        public readonly array $readers,
    ) {}

    /**
     * The request as a call and a tool show it, read with its proposals, and its readers with their proofs, loaded.
     */
    public static function ofRequest(ShellRequest $request): self
    {
        $resource = $request->asResource();
        $next = $request->next_step;
        $proposals = $resource->ruleProposals->map(self::proposalFieldsOf(...));
        $readers = $resource->readerRevisions->map(self::readerFieldsOf(...));

        return self::from([
            'requestId' => $resource->id,
            'operation' => $resource->operation,
            'line' => $resource->sourceExcerpt,
            'state' => $resource->status->value,
            'steps' => $next->steps,
            'next' => $next->command,
            'proposals' => $proposals->all(),
            'readers' => $readers->all(),
        ]);
    }

    /**
     * @return array{proposal_id: string, state: string, revision: int}
     */
    private static function proposalFieldsOf(RuleProposalResource $proposal): array
    {
        return [
            'proposal_id' => $proposal->id,
            'state' => $proposal->status->value,
            'revision' => $proposal->currentRevision,
        ];
    }

    /**
     * @return array{reader_revision_id: string, declaration_revision: int, proven: bool}
     */
    private static function readerFieldsOf(ReaderRevisionResource $reader): array
    {
        return [
            'reader_revision_id' => $reader->id,
            'declaration_revision' => $reader->declarationRevision,
            'proven' => $reader->proofs->isNotEmpty(),
        ];
    }
}
