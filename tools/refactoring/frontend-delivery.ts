import { readFileSync } from "node:fs";
import { parse } from "@vue/compiler-sfc";
import ts from "typescript";

type Finding = { line: number; fault: string };

const replyNames = /^(reply|response|rows|result|results|fetched|loaded|arrived)$/i;
const pageStepNames = /^(page|cursor|offset|pageNumber|nextPage)$/i;
const busyNames = /busy|pressed|sending|submitting|processing/i;
const storeNames = /draft|cache|remembered|rows/i;
const stateFunctions = ["ref", "reactive", "shallowRef", "shallowReactive"];

const input = await Array.fromAsync(process.stdin.setEncoding("utf8"));
const paths: string[] = JSON.parse(input.join(""));
const findings = Object.fromEntries(paths.map((path) => [path, scanFile(path, readFileSync(path, "utf8"))]));
process.stdout.write(JSON.stringify(findings));

function scanFile(path: string, source: string): Finding[] {
    if (!path.endsWith(".vue")) return scanScript(path, source, 0);

    const { descriptor, errors } = parse(source, { filename: path });
    if (errors.length > 0) throw new Error(`${path}: ${errors[0]}`);

    // The top level of a script setup belongs to one component instance, so shared state is read only in a plain script.
    return [descriptor.script, descriptor.scriptSetup].flatMap((script) =>
        script === null ? [] : scanScript(path, script.content, script.loc.start.line - 1, script.setup === true),
    );
}

function scanScript(path: string, code: string, offset: number, perInstance = false): Finding[] {
    const source = ts.createSourceFile(path.endsWith(".vue") ? `${path}.ts` : path, code, ts.ScriptTarget.Latest, true);
    const found: Finding[] = [];
    const routerNames = new Set<string>();
    const allowedFetch =
        path.endsWith("/resources/js/echo.ts") || path.endsWith("/resources/js/composables/usePresenceHeartbeat.ts");
    const allowedKey = path.endsWith("/resources/js/framework/keyedPost.ts");
    // The repository lookup pages through GitHub's own continuation: a bounded cross-page lookup, not a page property.
    const allowedResolverPages = path.endsWith("/resources/js/components/projects/RepositoryPicker.vue");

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
        if (isRouterReplacement(node, routerNames)) {
            record(node, "pass visit options to createInertiaApp instead of replacing a router function");
        }
        if (!allowedResolverPages && (ts.isCallExpression(node) || ts.isBinaryExpression(node)) && growsFromReply(node)) {
            record(node, "show the server's rows with Inertia's InfiniteScroll or a computed list, not a grown array");
        }
        if (ts.isBinaryExpression(node) && stepsPage(node)) {
            record(node, "let the paginator or Inertia's InfiniteScroll move to the next page instead of counting");
        }
        if (isPageAddress(node)) {
            record(node, "let the paginator or Inertia's InfiniteScroll build the next page address");
        }
        if (!allowedKey && ts.isStringLiteralLike(node) && node.text.toLowerCase() === "idempotency-key") {
            record(node, "send a keyed write with useKeyedForm instead of making a request key");
        }

        ts.forEachChild(node, (child) => inspect(child, fetchNames));
    }

    if (!perInstance) {
        for (const statement of source.statements) {
            if (!ts.isVariableStatement(statement)) continue;
            for (const declaration of statement.declarationList.declarations) {
                const fault = sharedStateFault(declaration);
                if (fault !== null) record(declaration, fault);
            }
        }
    }

    inspect(source, new Set(["fetch"]));
    return found.sort((first, second) => first.line - second.line);
}

/** An assignment to a router property or Object.assign / Object.defineProperty on the router itself. */
function isRouterReplacement(node: ts.Node, routerNames: Set<string>): boolean {
    if (ts.isBinaryExpression(node) && node.operatorToken.type === ts.SyntaxKind.EqualsToken) {
        const target = node.left;
        return (
            (ts.isPropertyAccessExpression(target) || ts.isElementAccessExpression(target)) &&
            ts.isIdentifier(target.expression) &&
            routerNames.has(target.expression.text)
        );
    }

    return (
        ts.isCallExpression(node) &&
        ts.isPropertyAccessExpression(node.expression) &&
        ts.isIdentifier(node.expression.expression) &&
        node.expression.expression.text === "Object" &&
        ["assign", "defineProperty"].includes(node.expression.name.text) &&
        node.arguments.length > 0 &&
        ts.isIdentifier(node.arguments[0]) &&
        routerNames.has(node.arguments[0].text)
    );
}

/** The identifier a chain of property reads and calls starts at, such as reply in reply.data.filter(...). */
function rootName(expression: ts.Expression): string | null {
    let current = expression;
    while (
        ts.isPropertyAccessExpression(current) ||
        ts.isElementAccessExpression(current) ||
        ts.isCallExpression(current) ||
        ts.isNonNullExpression(current)
    ) {
        current = current.expression;
    }

    return ts.isIdentifier(current) ? current.text : null;
}

function spreadsReply(element: ts.Node): boolean {
    if (!ts.isSpreadElement(element)) return false;
    const name = rootName(element.expression);

    return name !== null && replyNames.test(name);
}

/** items.push(...reply.data), or a list assigned an array literal that spreads a reply's rows. */
function growsFromReply(node: ts.CallExpression | ts.BinaryExpression): boolean {
    if (ts.isCallExpression(node)) {
        return (
            ts.isPropertyAccessExpression(node.expression) &&
            node.expression.name.text === "push" &&
            node.arguments.some(spreadsReply)
        );
    }

    return (
        node.operatorToken.type === ts.SyntaxKind.EqualsToken &&
        ts.isArrayLiteralExpression(node.right) &&
        node.right.elements.some(spreadsReply)
    );
}

/** A string or template segment that spells a ?page= or ?cursor= query. */
function isPageAddress(node: ts.Node): boolean {
    return (ts.isStringLiteralLike(node) || ts.isTemplateLiteralToken(node)) && /[?&](page|cursor)=/.test(node.text);
}

/** The name a value is read under, looking through .value of a ref. */
function nameOf(expression: ts.Expression): string | null {
    if (ts.isIdentifier(expression)) return expression.text;
    if (!ts.isPropertyAccessExpression(expression)) return null;

    return expression.name.text === "value" ? nameOf(expression.expression) : expression.name.text;
}

/** page + 1, cursor + 1: the next page worked out by arithmetic. */
function stepsPage(node: ts.BinaryExpression): boolean {
    if (node.operatorToken.type !== ts.SyntaxKind.PlusToken) return false;
    if (!ts.isNumericLiteral(node.right) || node.right.text !== "1") return false;
    const name = nameOf(node.left);

    return name !== null && pageStepNames.test(name);
}

function isContainer(expression: ts.Expression): expression is ts.NewExpression | ts.ArrayLiteralExpression {
    return (
        ts.isArrayLiteralExpression(expression) ||
        (ts.isNewExpression(expression) &&
            ts.isIdentifier(expression.expression) &&
            ["Map", "Set"].includes(expression.expression.text))
    );
}

/** What a module-level declaration holds for every page and user: busy flags, or an empty store of drafts. */
function sharedStateFault(declaration: ts.VariableDeclaration): string | null {
    if (!ts.isIdentifier(declaration.name) || declaration.initializer === undefined) return null;
    let held: ts.Expression = declaration.initializer;
    let wrapped = false;
    while (
        ts.isCallExpression(held) &&
        ts.isIdentifier(held.expression) &&
        stateFunctions.includes(held.expression.text)
    ) {
        wrapped = true;
        if (held.arguments.length === 0) break;
        held = held.arguments[0];
    }
    const name = declaration.name.text;

    if (busyNames.test(name) && (wrapped || isContainer(held))) {
        return "read busy and pressed state from useForm or useKeyedForm, not a shared flag";
    }
    if (storeNames.test(name) && isContainer(held)) {
        const isEmpty = ts.isArrayLiteralExpression(held)
            ? held.elements.length === 0
            : held.arguments === undefined || held.arguments.length === 0;
        if (isEmpty) return "remember drafts with useRememberedRef instead of a module-level store";
    }

    return null;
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
