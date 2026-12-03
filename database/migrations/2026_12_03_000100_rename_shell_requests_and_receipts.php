<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array REQUEST_REFERENCES = [
        'evidence_permits',
        'reader_proofs',
        'reader_revisions',
        'rule_proposals',
    ];

    private const array MORPH_REFERENCES = [
        'assignments' => ['record_type'],
        'chat_messages' => ['source_type'],
        'comments' => ['target_type'],
        'links' => ['source_type', 'target_type'],
        'number_groups' => ['holder_type', 'record_type'],
        'share_members' => ['source_type', 'target_type'],
        'share_previews' => ['root_type'],
        'shares' => ['root_type'],
    ];

    private const array RECEIPTED_COMMANDS = [
        'CancelCommandRequest' => 'CancelShellRequest',
        'OpenCommandRequest' => 'OpenShellRequest',
        'ProposeCommandRule' => 'ProposeShellRule',
        'RestoreCommandRule' => 'RestoreShellRule',
        'RetireCommandRule' => 'RetireShellRule',
        'RevokeCommandPermissions' => 'RevokeShellPermissions',
        'SaveCommandRule' => 'SaveShellRule',
    ];

    private const array MORPH_ALIASES = [
        'core.shell.command-receipt' => 'core.shell.shell-receipt',
        'core.shell.command-request' => 'core.shell.shell-request',
    ];

    public function up(): void
    {
        Schema::rename('command_requests', 'shell_requests');
        Schema::rename('command_receipts', 'shell_receipts');

        $this->renameRequestReferences('command_request_id', 'shell_request_id');
        $this->renameReceiptCommands(self::RECEIPTED_COMMANDS);
        $this->renameMorphAliases(self::MORPH_ALIASES);
    }

    public function down(): void
    {
        $this->renameMorphAliases(array_flip(self::MORPH_ALIASES));
        $this->renameReceiptCommands(array_flip(self::RECEIPTED_COMMANDS));
        $this->renameRequestReferences('shell_request_id', 'command_request_id');

        Schema::rename('shell_receipts', 'command_receipts');
        Schema::rename('shell_requests', 'command_requests');
    }

    private function renameRequestReferences(string $from, string $to): void
    {
        foreach (self::REQUEST_REFERENCES as $tableName) {
            Schema::table($tableName, fn (Blueprint $table) => $table->renameColumn($from, $to));
        }
    }

    /** @param array<string, string> $names */
    private function renameReceiptCommands(array $names): void
    {
        foreach ($names as $from => $to) {
            DB::table('shell_receipts')
                ->where('command', "App\\Shell\\Commands\\{$from}\\{$from}Command")
                ->update(['command' => "App\\Shell\\Commands\\{$to}\\{$to}Command"]);
        }
    }

    /** @param array<string, string> $aliases */
    private function renameMorphAliases(array $aliases): void
    {
        foreach (self::MORPH_REFERENCES as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column) {
                foreach ($aliases as $from => $to) {
                    DB::table($table)->where($column, $from)->update([$column => $to]);
                }
            }
        }
    }
};
