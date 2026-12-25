<?php

declare(strict_types=1);

use Domain\Integrations\Dto\RepositoryAddress;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the server with the account of a project, which is GitHub for every one there is. A repository of a project on
 * another server gets the port and the capitals of its address back on the list of a chat.
 */
return new class extends Migration
{
    private const string GITHUB = 'github.com';

    public function up(): void
    {
        Schema::table('project_github_accounts', static function (Blueprint $table): void {
            $table->string('host')->default(self::GITHUB);
        });

        $lines = DB::table('chat_repositories')
            ->where('host', '<>', self::GITHUB)
            ->whereNotNull('project_id')
            ->whereNotNull('name')
            ->orderBy('id')
            ->get();

        foreach ($lines as $line) {
            foreach ($this->addressesOf($line->project_id) as $address) {
                if ($this->isSameRepository($line, $address)) {
                    DB::table('chat_repositories')->where('id', $line->id)->update([
                        'host' => $address->host,
                        'owner' => $address->owner,
                        'name' => $address->name,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('project_github_accounts', static function (Blueprint $table): void {
            $table->dropColumn('host');
        });
    }

    /**
     * The address of the project: what its linked folder reported, or else what it was cloned from.
     *
     * @return Collection<int, RepositoryAddress>
     */
    private function addressesOf(string $projectId): Collection
    {
        $linked = DB::table('project_links')->where('project_id', $projectId)->pluck('remote');
        $cloned = DB::table('projects')->where('id', $projectId)->pluck('remote');

        return $linked->concat($cloned)
            ->filter()
            ->take(1)
            ->flatMap(static fn (string $remote): array => [...RepositoryAddress::read($remote)]);
    }

    /**
     * Whether the line is this repository, kept in small letters and without a port.
     */
    private function isSameRepository(stdClass $line, RepositoryAddress $address): bool
    {
        $host = explode(':', $address->host)[0];

        return [$line->host, $line->owner, $line->name] === [
            $host,
            mb_strtolower($address->owner),
            mb_strtolower($address->name),
        ];
    }
};
