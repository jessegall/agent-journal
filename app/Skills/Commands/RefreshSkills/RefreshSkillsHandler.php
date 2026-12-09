<?php

declare(strict_types=1);

namespace App\Skills\Commands\RefreshSkills;

use App\Bus\Contracts\AdvisoryLock;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\SkillGenerationResolver;
use App\Resolvers\Skills\SkillRefreshRequestResolver;
use App\Resolvers\Skills\StoredSkillsResolver;
use App\Skills\CanonicalRenderer;
use App\Skills\ConditionTree;
use App\Skills\Data\GeneratedSkillData;
use App\Skills\Data\RefreshResult;
use App\Skills\Dtos\SkillEntry;
use App\Skills\Enums\GenerationStatus;
use App\Skills\Exceptions\SkillConflict;
use App\Skills\Exceptions\SkillDeclarationInvalid;
use App\Skills\Models\SkillGeneration;
use App\Skills\Models\SkillRefreshRequest;
use App\Skills\SkillRegistry;
use App\Skills\Support\SkillCatalogue;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\Scoped;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Collection;
use PhpOption\Option;

final readonly class RefreshSkillsHandler implements CommandHandler
{
    /**
     * @param  SkillRefreshRequestResolver<Collection<int, SkillRefreshRequest>>  $requests
     * @param  SkillGenerationResolver<Option<SkillGeneration>>  $generation
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(SkillRefreshRequestResolver::PENDING_BATCH)]
        private SkillRefreshRequestResolver $requests,

        #[Optional]
        #[Scoped(SkillGenerationResolver::IN_STATE, GenerationStatus::Ready, SkillGenerationResolver::NEWEST_FIRST)]
        private SkillGenerationResolver $generation,

        // ----------[ Dependencies ]----------

        private SkillRegistry $registry,
        private Container $container,
        private CanonicalRenderer $renderer,
        private ConditionTree $conditions,
        #[Resolver]
        private StoredSkillsResolver $stored,
        private AdvisoryLock $lock,

    ) {}

    public function handle(RefreshSkillsCommand $command): RefreshResult
    {
        return $this->lock->lock('skill-catalogue-publication', $this->refresh(...));
    }

    private function refresh(): RefreshResult
    {
        $requests = $this->requests->resolve();
        $registrationDigest = $this->registry->digest();

        try {
            $catalogue = SkillCatalogue::build(
                $this->registry,
                $this->container,
                $this->renderer,
                $this->conditions,
                $this->stored->resolve(),
            );
        } catch (SkillDeclarationInvalid|SkillConflict $broken) {
            $failed = SkillGeneration::create(
                $registrationDigest,
                GenerationStatus::Failed,
                '',
                [],
                $broken->getMessage(),
            );

            return new RefreshResult($failed->id, false, $broken->getMessage());
        }

        $skillEntries = $catalogue->all();
        $catalogueDigest = $this->digestOf($skillEntries);
        $reusable = $this->reusableGeneration($catalogueDigest);

        $generation = $this->generation($reusable, $registrationDigest, $catalogueDigest, $skillEntries);

        $publishedAt = CarbonImmutable::now();

        foreach ($requests as $request) {
            $request->publish($publishedAt);
        }

        return new RefreshResult($generation->id, $reusable->isDefined());
    }

    /**
     * @param  list<SkillEntry>  $entries
     */
    private function readyGeneration(
        string $registrationDigest,
        string $catalogueDigest,
        array $entries,
    ): SkillGeneration {
        $generationEntries = $this->generationEntries($entries);

        return SkillGeneration::create(
            $registrationDigest,
            GenerationStatus::Ready,
            $catalogueDigest,
            $generationEntries,
        );
    }

    /**
     * @param  list<SkillEntry>  $entries
     */
    private function digestOf(array $entries): string
    {
        $identities = array_map(fn (SkillEntry $entry) => [
            $entry->key->key,
            $entry->owner,
            $entry->revision,
            $entry->rendered->digest,
            $entry->condition->toArray(),
        ], $entries);

        return hash('sha256', json_encode($identities, JSON_THROW_ON_ERROR));
    }

    /**
     * @param  list<SkillEntry>  $entries
     * @return list<GeneratedSkillData>
     */
    private function generationEntries(array $entries): array
    {
        return array_map(fn (SkillEntry $entry) => GeneratedSkillData::from([
            'key' => $entry->key->key,
            'owner' => $entry->owner,
            'revision' => $entry->revision,
            'markdown' => $entry->rendered->markdown,
            'digest' => $entry->rendered->digest,
        ]), $entries);
    }

    /**
     * The newest ready generation when it already holds this catalogue, so a refresh that changed nothing reuses it.
     *
     * @return Option<SkillGeneration>
     */
    private function reusableGeneration(string $catalogueDigest): Option
    {
        $latest = $this->generation->resolve();

        return $latest->filter(fn (SkillGeneration $ready) => $ready->catalogue_digest === $catalogueDigest);
    }

    /**
     * @param  Option<SkillGeneration>  $reusable
     * @param  list<SkillEntry>  $entries
     */
    private function generation(
        Option $reusable,
        string $registrationDigest,
        string $catalogueDigest,
        array $entries,
    ): SkillGeneration {
        if ($reusable->isDefined()) {
            return $reusable->get();
        }

        return $this->readyGeneration($registrationDigest, $catalogueDigest, $entries);
    }
}
