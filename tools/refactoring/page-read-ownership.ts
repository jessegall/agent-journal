import { readFileSync } from "node:fs";
import { parse } from "@vue/compiler-sfc";
import ts from "typescript";

// Reads a page makes outside Inertia's visits: each useHttp GET must reach a declared shared lookup route. A GET of
// any other generated route, or of a hand-written address, reads what a page owns as a property and is reported.
type Finding = { line: number; fault: string };

const SHARED_RESOLVERS = new Set([
    "documents.panel",
    "documents.reportPanel",
    "records.menu",
    "search.hits",
    "search.sources",
    "writes.receipt",
    "connections/projects.githubRepositories",
]);
const ROUTE_MODULE = /^(?:@generated\/routes|@\/routes)\/(.+)$/;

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
    const httpNames = new Set<string>();
    const routes = new Map<string, string>();
    const constants = new Map<string, ts.Expression>();
    const found: Finding[] = [];

    for (const statement of source.statements) {
        if (!ts.isImportDeclaration(statement) || !ts.isStringLiteral(statement.moduleSpecifier)) continue;
        const names = statement.importClause?.namedBindings;
        if (!names || !ts.isNamedImports(names)) continue;
        const module = statement.moduleSpecifier.text;
        const routeModule = ROUTE_MODULE.exec(module)?.[1];

        for (const imported of names.elements) {
            const exported = (imported.propertyName ?? imported.name).text;
            if (module === "@inertiajs/vue3" && exported === "useHttp") httpNames.add(imported.name.text);
            if (routeModule !== undefined) routes.set(imported.name.text, `${routeModule}.${exported}`);
        }
    }

    collectConstants(source);
    inspect(source);

    return found.sort((first, second) => first.line - second.line);

    function collectConstants(node: ts.Node): void {
        if (ts.isVariableDeclaration(node) && ts.isIdentifier(node.name) && node.initializer) {
            constants.set(node.name.text, node.initializer);
        }
        ts.forEachChild(node, collectConstants);
    }

    function inspect(node: ts.Node): void {
        if (isClientGet(node)) {
            const target = targetOf(node.arguments[0], new Set());
            if (target === "address") record(node, "a page read names a hand-written address: select the page's property");
            if (target !== "address" && target !== "given" && !SHARED_RESOLVERS.has(target)) {
                record(node, `a page read GETs ${target}, a page's own route: select its property or declare a lookup`);
            }
        }
        ts.forEachChild(node, inspect);
    }

    function record(node: ts.Node, fault: string): void {
        const { line } = source.getLineAndCharacterOfPosition(node.getStart(source));
        found.push({ line: line + 1 + offset, fault });
    }

    function isClientGet(node: ts.Node): node is ts.CallExpression {
        return ts.isCallExpression(node)
            && ts.isPropertyAccessExpression(node.expression)
            && node.expression.name.text === "get"
            && node.arguments.length > 0
            && isClient(node.expression.expression, new Set());
    }

    // A useHttp client: its call, a chained call on it (transform), a non-null assertion, a scope.run returning one,
    // or a constant holding any of these.
    function isClient(expression: ts.Expression, seen: Set<string>): boolean {
        if (ts.isNonNullExpression(expression) || ts.isParenthesizedExpression(expression)) {
            return isClient(expression.expression, seen);
        }
        if (ts.isIdentifier(expression)) return isClient(...constantOf(expression, seen));
        if (!ts.isCallExpression(expression)) return false;
        if (ts.isIdentifier(expression.expression) && httpNames.has(expression.expression.text)) return true;
        if (ts.isPropertyAccessExpression(expression.expression) && isClient(expression.expression.expression, seen)) {
            return true;
        }

        return expression.arguments.some((argument) => ts.isArrowFunction(argument)
            && !ts.isBlock(argument.body) && isClient(argument.body, seen));
    }

    function constantOf(name: ts.Identifier, seen: Set<string>): [ts.Expression, Set<string>] {
        const initializer = constants.get(name.text);
        if (initializer === undefined || seen.has(name.text)) return [ts.factory.createNull(), seen];

        return [initializer, new Set([...seen, name.text])];
    }

    // Where a GET goes: a generated route's name, "address" for a written one, or "given" when the caller passes it.
    function targetOf(expression: ts.Expression, seen: Set<string>): string {
        if (ts.isStringLiteralLike(expression) || ts.isTemplateExpression(expression)) return "address";
        if (ts.isParenthesizedExpression(expression) || ts.isNonNullExpression(expression)) {
            return targetOf(expression.expression, seen);
        }
        if (ts.isPropertyAccessExpression(expression)) return targetOf(expression.expression, seen);
        if (ts.isCallExpression(expression)) return targetOf(expression.expression, seen);
        if (!ts.isIdentifier(expression)) return "given";
        const route = routes.get(expression.text);
        if (route !== undefined) return route;
        if (!constants.has(expression.text) || seen.has(expression.text)) return "given";

        return targetOf(constants.get(expression.text)!, new Set([...seen, expression.text]));
    }
}
