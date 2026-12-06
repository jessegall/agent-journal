import { readFileSync } from "node:fs";
import { parse } from "@vue/compiler-sfc";
import ts from "typescript";

type Finding = { line: number; fault: string };

const input = await Array.fromAsync(process.stdin.setEncoding("utf8"));
const paths: string[] = JSON.parse(input.join(""));
const findings = Object.fromEntries(paths.map((path) => [path, scanFile(path, readFileSync(path, "utf8"))]));
process.stdout.write(JSON.stringify(findings));

function scanFile(path: string, source: string): Finding[] {
    if (!path.endsWith(".vue")) return scanScript(path, source, 0);

    const { descriptor, errors } = parse(source, { filename: path });
    if (errors.length > 0) throw new Error(`${path}: ${errors[0]}`);

    return [descriptor.script, descriptor.scriptSetup].flatMap((script) =>
        script === null ? [] : scanScript(path, script.content, script.loc.start.line - 1),
    );
}

function scanScript(path: string, code: string, offset: number): Finding[] {
    const source = ts.createSourceFile(path.endsWith(".vue") ? `${path}.ts` : path, code, ts.ScriptTarget.Latest, true);
    const found: Finding[] = [];
    const routerNames = new Set<string>();
    const allowedFetch =
        path.endsWith("/resources/js/echo.ts") || path.endsWith("/resources/js/composables/usePresenceHeartbeat.ts");

    for (const statement of source.statements) {
        if (!ts.isImportDeclaration(statement) || !ts.isStringLiteral(statement.moduleSpecifier)) continue;
        const names = statement.importClause?.namedBindings;
        if (statement.moduleSpecifier.text === "@inertiajs/vue3" && names && ts.isNamedImports(names)) {
            for (const imported of names.elements) {
                if ((imported.propertyName ?? imported.name).text === "router") routerNames.add(imported.name.text);
            }
        }
        if (statement.moduleSpecifier.text === "axios") record(statement, "page-owned requests use Inertia");
    }

    function record(node: ts.Node, fault: string): void {
        const { line } = source.getLineAndCharacterOfPosition(node.getStart(source));
        found.push({ line: line + 1 + offset, fault });
    }

    function inspect(node: ts.Node, inheritedFetchNames: Set<string>): void {
        const fetchNames =
            ts.isFunctionLike(node) || ts.isBlock(node) ? new Set(inheritedFetchNames) : inheritedFetchNames;

        if (ts.isFunctionLike(node)) {
            for (const parameter of node.parameters) {
                if (ts.isIdentifier(parameter.name)) fetchNames.delete(parameter.name.text);
            }
        }
        if (ts.isVariableDeclaration(node) && ts.isIdentifier(node.name)) {
            if (node.initializer && isFetch(node.initializer, fetchNames)) {
                fetchNames.add(node.name.text);
            } else {
                fetchNames.delete(node.name.text);
            }
        }
        if (!allowedFetch && ts.isCallExpression(node) && isFetch(node.expression, fetchNames)) {
            record(node, "page-owned requests use Inertia");
        }
        if (
            ts.isStringLiteralLike(node) &&
            ["x-journal-chat-dock", "x-journal-loader"].includes(node.text.toLowerCase())
        ) {
            record(node, "page reads use named props");
        }
        if (
            ts.isBinaryExpression(node) &&
            node.operatorToken.kind === ts.SyntaxKind.EqualsToken &&
            ts.isPropertyAccessExpression(node.left) &&
            ts.isIdentifier(node.left.expression) &&
            routerNames.has(node.left.expression.text) &&
            node.left.name.text === "reload"
        ) {
            record(node, "preserve Inertia's reload implementation");
        }

        ts.forEachChild(node, (child) => inspect(child, fetchNames));
    }

    inspect(source, new Set(["fetch"]));
    return found.sort((first, second) => first.line - second.line);
}

function isFetch(expression: ts.Expression, names: Set<string>): boolean {
    if (ts.isIdentifier(expression)) return names.has(expression.text);

    return (
        ts.isPropertyAccessExpression(expression) &&
        ts.isIdentifier(expression.expression) &&
        ["window", "globalThis"].includes(expression.expression.text) &&
        expression.name.text === "fetch"
    );
}
