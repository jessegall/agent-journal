# Laravel Boost in Codex helpers

The version 5 launcher needs to put the registered Boost server in the Codex configuration it generates for
read-only helpers. The version 6 checkout already has a ready server entry. Registering it again does not change
the generated helper configuration.

The version 5 `ServerConfigs.write()` writes the server registry into the project files. A coding worker also
receives a copy in its worktree through `WorkerCommand.launched()`. The regular helper path goes through
`HelperCommand.launched()`, and `CodexProvider.journal_settings()` writes the managed
`.journal/programs/codex/config.toml` from `CodexJournalConfig.text()`. That renderer currently includes the
chosen model provider, trusted project folders and hook trust. It does not read the installed server registry.

Pass the enabled project server definitions to the version 5 Codex settings writer and render their tables
with the same quoting as `CodexServerFile.table()`. Scope the read-only helper offer to Boost's
`search-docs` tool. For this project's local Compose installation, the generated table should be equivalent to:

```toml
[mcp_servers."laravel-boost"]
command = "docker"
args = ["compose", "--project-directory", "/Users/jessegall/projects/agent-journal-6", "exec", "-T", "app", "php", "artisan", "boost:mcp"]
enabled_tools = ["search-docs"]
```

Derive the project directory from the environment that registered the server. Keep each argument separate so
that a helper's start folder or a space in a path cannot change the call. The launcher owns the server process.
A read-only helper needs access to its MCP tool, without a Docker shell allowance.

To verify the launcher change, start a fresh read-only Codex researcher in the project and call the published
`search-docs` tool. A launch from a different helper working directory should use the same enrolled Compose project.
