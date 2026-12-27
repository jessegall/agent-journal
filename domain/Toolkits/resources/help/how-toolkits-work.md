---
position: 1400
---
# How toolkits work

A toolkit is a set of programs an agent starts with. An image holds one or more toolkits, and a profile picks the image.

## Programs for a language

| Language | Programs |
|---|---|
| Node.js | `node`, `npm`, `npx`, `pnpm` |
| Python | `python`, `pip` |
| Go | `go` |
| Rust | `cargo` |
| Java | `java`, `mvn`, `gradle` |
| .NET | `dotnet` |
| PHP | `php`, `composer` |

There are more for databases, clouds and servers, such as `psql`, `aws` and `kubectl`. Another language, such as Ruby or Elixir, is a tool of your own.

## Your own

Copy a toolkit, or add a tool with a few lines of a Dockerfile. Build the image after it. Agents get it when they start.

## When a build fails

Nothing breaks. Agents go on starting with the last version of the image that worked. Open the image to read what the build printed, change it and build again.

> [!NOTE]
> Toolkits are for agents on the server. An agent on your own machine uses the programs you have there.
