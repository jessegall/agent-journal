---
position: 1400
---
# How toolkits work

A toolkit is a set of programs an agent starts with. An image contains one or more toolkits, and each profile uses one image.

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

There are more for databases, clouds and servers, such as `psql`, `aws` and `kubectl`. For other languages, such as Ruby or Elixir, add your own tool.

## Make your own

Copy a toolkit, or add a tool with a few lines of a Dockerfile. Then build the image. Agents get it the next time they start.

## When a build fails

Nothing breaks. Agents keep using the last version of the image that worked. Open the image to read the build output, change it and build again.

> [!NOTE]
> Toolkits are for agents on the server. An agent on your own machine uses the programs you have there.
