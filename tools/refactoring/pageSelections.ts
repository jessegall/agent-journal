/**
 * Every partial selection the frontend makes, with the line and trigger that make it and the pages that mount it:
 * router reloads and visits, Link only/except, InfiniteScroll, WhenVisible and Deferred data, polls, live props,
 * panel and occurrence keys. A name that cannot be worked out is listed as unresolved, never dropped.
 */
import { dirname, join, normalize } from "node:path";
import { parse } from "@vue/compiler-sfc";
import ts from "typescript";

export type Selection = {
    line: number;
    trigger: string;
    keys: string[];
    keyFamilies: string[];
    isExcept: boolean;
    destination: string | null;
    pages: string[];
};
export type UnresolvedSelection = { line: number; trigger: string; reason: string };
/** The fields a file reads of each prop it shows; "*" when it uses the whole value. */
export type PropReads = Record<string, string[]>;
export type FileSelections = { selections: Selection[]; unresolved: UnresolvedSelection[]; reads: PropReads; pages: string[] };
export type Alias = [prefix: string, folder: string];

/** The pages a component mounted by the app shell reaches: all of them. */
export const EVERY_PAGE = "*";

type KeySet = { keys: Set<string>; families: Set<string>; unresolved: string[]; forwarded: Set<string> };
type Found = { line: number; trigger: string; selected: KeySet; isExcept: boolean; destination: string | null };
type Imported = { path: string | null; module: string; name: string };
type Importers = { imported: Set<string>; registered: Set<string> };
type Wrapper = { name: string; params: string[] };
/** A local holding a prop through useProp, and how many .value reads stand between the local and the prop in a script. */
type PropBinding = { key: string; valueSteps: number };
type Scope = { module: Module; modules: Map<string, Module>; params: string[]; wrapper: Wrapper | null };
type TemplateNode = {
    type: number;
    tag?: string;
    props?: TemplateProp[];
    content?: { content: string };
    children?: TemplateNode[];
    loc: { start: { line: number } };
};
type TemplateProp = {
    type: number;
    name: string;
    value?: { content: string };
    arg?: { content: string };
    exp?: { content: string };
    loc: { start: { line: number } };
};
type Module = {
    path: string;
    scripts: { source: ts.SourceFile; offset: number }[];
    template: TemplateNode[];
    imports: Map<string, Imported>;
    reexports: Map<string, Imported>;
    constants: Map<string, ts.Expression>;
    pushes: Map<string, ts.Expression[]>;
    props: Set<string>;
    propsObjects: Set<string>;
    propBindings: Map<string, PropBinding>;
    reads: Map<string, Set<string>>;
    routerNames: Set<string>;
    routerMethods: Map<string, string>;
    found: Found[];
    forwardedProps: Map<string, boolean>;
    wrapperFunctions: Map<string, number>;
};

const ROUTER_METHODS = new Set(["reload", "visit", "get"]);
const DATA_COMPONENTS = new Set(["InfiniteScroll", "WhenVisible", "Deferred"]);
const VALUE_WRAPPERS = new Set(["computed", "ref", "shallowRef", "toValue", "unref", "readonly"]);
const PAGE_FILE = /(?:^|\/)resources\/js\/(?:[^/]+\/)?pages\/(.+)\.vue$/;
const ROUTE_MODULE = /^(?:@generated\/routes|@\/routes|@\/actions)\/(.+)$/;
const APP_ENTRY = /(?:^|\/)resources\/js\/app\.ts$/;
const WRAPPER_ROUNDS = 6;
const GLOB_EDGE = "glob";

/** The selections of every file in sources, keyed by path; aliases map an import prefix to its folder. */
export function selectionsOf(sources: Record<string, string>, aliases: Alias[]): Record<string, FileSelections> {
    const modules = new Map(Object.entries(sources).map(([path, code]) => [path, moduleOf(path, code, sources, aliases)]));

    for (let round = 0; round < WRAPPER_ROUNDS; round++) {
        const wrapperCount = countWrappers(modules);
        modules.forEach((module) => inspect(module, modules));
        if (countWrappers(modules) === wrapperCount) break;
    }

    const importers = importersOf(modules);

    return Object.fromEntries([...modules.values()].map((module) => [module.path, reportOf(module, importers)]));
}

/** The import aliases a tsconfig's compilerOptions.paths declare, longest first. */
export function aliasesOf(tsconfig: { compilerOptions: { paths: Record<string, string[]> } }): Alias[] {
    return Object.entries(tsconfig.compilerOptions.paths)
        .map(([prefix, [folder]]): Alias => [prefix.replace(/\/\*$/, ""), normalize(folder.replace(/\/\*$/, ""))])
        .sort((first, second) => second[0].length - first[0].length);
}

function countWrappers(modules: Map<string, Module>): number {
    return [...modules.values()].reduce(
        (count, module) => count + module.forwardedProps.size + module.wrapperFunctions.size,
        0,
    );
}

function moduleOf(path: string, code: string, sources: Record<string, string>, aliases: Alias[]): Module {
    const module: Module = {
        path,
        scripts: [],
        template: [],
        imports: new Map(),
        reexports: new Map(),
        constants: new Map(),
        pushes: new Map(),
        props: new Set(),
        propsObjects: new Set(),
        propBindings: new Map(),
        reads: new Map(),
        routerNames: new Set(),
        routerMethods: new Map(),
        found: [],
        forwardedProps: new Map(),
        wrapperFunctions: new Map(),
    };

    if (path.endsWith(".vue")) {
        const { descriptor } = parse(code, { filename: path });
        for (const script of [descriptor.script, descriptor.scriptSetup]) {
            if (script === null) continue;
            const source = ts.createSourceFile(`${path}.ts`, script.content, ts.ScriptTarget.Latest, true);
            module.scripts.push({ source, offset: script.loc.start.line - 1 });
        }
        module.template = (descriptor.template?.ast?.children ?? []) as unknown as TemplateNode[];
    } else {
        module.scripts.push({ source: ts.createSourceFile(path, code, ts.ScriptTarget.Latest, true), offset: 0 });
    }

    module.scripts.forEach(({ source }) => collectDeclarations(module, source, sources, aliases));

    return module;
}

function collectDeclarations(module: Module, source: ts.SourceFile, sources: Record<string, string>, aliases: Alias[]) {
    for (const statement of source.statements) {
        if (ts.isExportDeclaration(statement)) collectReexports(module, statement, sources, aliases);
        if (!ts.isImportDeclaration(statement) || !ts.isStringLiteral(statement.moduleSpecifier)) continue;
        const specifier = statement.moduleSpecifier.text;
        const path = resolveImport(module.path, specifier, sources, aliases);
        const clause = statement.importClause;
        if (clause?.name) module.imports.set(clause.name.text, { path, module: specifier, name: "default" });
        const bindings = clause?.namedBindings;
        if (!bindings || !ts.isNamedImports(bindings)) continue;
        for (const imported of bindings.elements) {
            const name = (imported.propertyName ?? imported.name).text;
            module.imports.set(imported.name.text, { path, module: specifier, name });
            if (specifier === "@inertiajs/vue3" && name === "router") module.routerNames.add(imported.name.text);
        }
    }

    ts.forEachChild(source, function declare(node: ts.Node): void {
        if (ts.isVariableDeclaration(node) && node.initializer) declareVariable(module, node, node.initializer);
        if (ts.isCallExpression(node) && ts.isIdentifier(node.expression)) declareProps(module, node);
        if (ts.isCallExpression(node) && isImportCall(node)) {
            const target = resolveImport(module.path, node.arguments[0].text, sources, aliases);
            module.imports.set(`import(${node.arguments[0].text})`, { path: target, module: "", name: "default" });
        }
        if (ts.isCallExpression(node) && isGlobCall(node)) registerGlob(module, node, sources);
        if (ts.isCallExpression(node)) collectPush(module, node);
        ts.forEachChild(node, declare);
    });
}

/** A barrel's export from another file: kept as an import edge, and by its exported name to follow it. */
function collectReexports(
    module: Module,
    statement: ts.ExportDeclaration,
    sources: Record<string, string>,
    aliases: Alias[],
): void {
    if (!statement.moduleSpecifier || !ts.isStringLiteral(statement.moduleSpecifier)) return;
    const specifier = statement.moduleSpecifier.text;
    const path = resolveImport(module.path, specifier, sources, aliases);
    module.imports.set(`export(${specifier})`, { path, module: specifier, name: "*" });
    const clause = statement.exportClause;
    if (!clause || !ts.isNamedExports(clause)) return;
    for (const exported of clause.elements) {
        const name = (exported.propertyName ?? exported.name).text;
        module.reexports.set(exported.name.text, { path, module: specifier, name });
    }
}

/** The module and name an import ends at, following barrels' re-exports. */
function definitionOf(imported: Imported | undefined, modules: Map<string, Module>): [Module, string] | null {
    let current = imported;
    for (let step = 0; current?.path && step < WRAPPER_ROUNDS; step++) {
        const target = modules.get(current.path);
        if (target === undefined) return null;
        const next = target.reexports.get(current.name);
        if (next === undefined) return [target, current.name];
        current = next;
    }

    return null;
}

/** only.push("problemConsole"): what a list built step by step can hold. */
function collectPush(module: Module, call: ts.CallExpression): void {
    const callee = call.expression;
    if (!ts.isPropertyAccessExpression(callee) || callee.name.text !== "push") return;
    if (!ts.isIdentifier(callee.expression)) return;
    const pushed = call.arguments.map((argument) => (ts.isSpreadElement(argument) ? argument.expression : argument));
    const known = module.pushes.get(callee.expression.text) ?? [];
    module.pushes.set(callee.expression.text, [...known, ...pushed]);
}

function isGlobCall(node: ts.CallExpression): boolean {
    const callee = node.expression;

    return ts.isPropertyAccessExpression(callee) && callee.name.text === "glob" && ts.isMetaProperty(callee.expression);
}

/** Every file an import.meta.glob pattern registers, kept as a registration edge rather than an import. */
function registerGlob(module: Module, call: ts.CallExpression, sources: Record<string, string>): void {
    const [argument] = call.arguments;
    if (argument === undefined) return;
    const patterns = ts.isArrayLiteralExpression(argument) ? [...argument.elements] : [argument];
    for (const pattern of patterns.filter(ts.isStringLiteralLike)) {
        const expression = globExpressionOf(normalize(join(dirname(module.path), pattern.text)));
        Object.keys(sources)
            .filter((path) => expression.test(path))
            .forEach((path) => module.imports.set(`glob(${path})`, { path, module: "", name: GLOB_EDGE }));
    }
}

function globExpressionOf(pattern: string): RegExp {
    const escaped = pattern.replace(/[.+^${}()|[\]\\]/g, "\\$&");

    return new RegExp(`^${escaped.replace(/\*\*\//g, "\u0000").replace(/\*/g, "[^/]*").replace(/\u0000/g, "(?:.*/)?")}$`);
}

function isImportCall(node: ts.CallExpression): node is ts.CallExpression & { arguments: [ts.StringLiteral] } {
    return node.expression.kind === ts.SyntaxKind.ImportKeyword && ts.isStringLiteral(node.arguments[0]);
}

function declareVariable(module: Module, node: ts.VariableDeclaration, initializer: ts.Expression): void {
    if (ts.isIdentifier(node.name)) {
        if (!module.constants.has(node.name.text)) module.constants.set(node.name.text, initializer);
        if (ts.isIdentifier(initializer) && module.routerNames.has(initializer.text)) {
            module.routerNames.add(node.name.text);
        }
        if (isPropsCall(initializer)) module.propsObjects.add(node.name.text);
        const key = usedPropOf(initializer);
        if (key !== null) module.propBindings.set(node.name.text, { key, valueSteps: 2 });

        return;
    }
    if (!ts.isObjectBindingPattern(node.name)) return;
    for (const element of node.name.elements) {
        const name = (element.propertyName ?? element.name).getText();
        if (!ts.isIdentifier(element.name)) continue;
        if (ts.isIdentifier(initializer) && module.routerNames.has(initializer.text) && ROUTER_METHODS.has(name)) {
            module.routerMethods.set(element.name.text, name);
        }
        if (isPropsCall(initializer)) module.props.add(element.name.text);
        const key = usedPropOf(initializer);
        if (key !== null && name === "value") module.propBindings.set(element.name.text, { key, valueSteps: 1 });
    }
}

/** The prop a useProp("name") call reads, or null for any other value. */
function usedPropOf(expression: ts.Expression): string | null {
    if (!ts.isCallExpression(expression) || !ts.isIdentifier(expression.expression)) return null;
    const [name] = expression.arguments;

    return expression.expression.text === "useProp" && name !== undefined && ts.isStringLiteralLike(name) ? name.text : null;
}

/**
 * Records the prop fields a script or template expression reads: props.x.field, a useProp value, page.props.x. A
 * template unwraps one ref by itself, so it reads a useProp local with one .value fewer than a script.
 */
function collectReads(module: Module, node: ts.Node, unwrappedSteps: number): void {
    const read = readOf(module, node, unwrappedSteps);
    if (read !== null) {
        const fields = module.reads.get(read.key) ?? new Set<string>();
        module.reads.set(read.key, fields.add(fieldAfter(read.value)));
    }
    ts.forEachChild(node, (child) => collectReads(module, child, unwrappedSteps));
}

function readOf(module: Module, node: ts.Node, unwrappedSteps: number): { key: string; value: ts.Expression } | null {
    if (ts.isPropertyAccessExpression(node)) {
        const owner = node.expression;
        const isPropsObject = ts.isIdentifier(owner) && module.propsObjects.has(owner.text);
        const isPageProps = ts.isPropertyAccessExpression(owner) && owner.name.text === "props";

        return isPropsObject || isPageProps ? { key: node.name.text, value: node } : null;
    }
    if (!ts.isIdentifier(node) || !isValuePosition(node)) return null;
    const binding = module.propBindings.get(node.text);
    if (binding === undefined) return module.props.has(node.text) ? { key: node.text, value: node } : null;
    let value: ts.Expression = node;
    for (let step = unwrappedSteps; step < binding.valueSteps; step++) {
        const parent = value.parent;
        if (!ts.isPropertyAccessExpression(parent) || parent.name.text !== "value") return null;
        value = parent;
    }

    return { key: binding.key, value };
}

function isValuePosition(node: ts.Identifier): boolean {
    const parent = node.parent;
    if (ts.isPropertyAccessExpression(parent)) return parent.expression === node;
    if (ts.isPropertyAssignment(parent) || ts.isPropertySignature(parent) || ts.isBindingElement(parent)) return false;
    if (ts.isVariableDeclaration(parent) || ts.isParameter(parent) || ts.isImportSpecifier(parent)) return false;

    return !ts.isTypeReferenceNode(parent);
}

function fieldAfter(value: ts.Expression): string {
    const parent = value.parent;
    const isFieldRead = parent && ts.isPropertyAccessExpression(parent) && parent.expression === value;

    return isFieldRead ? parent.name.text : "*";
}

function isPropsCall(expression: ts.Expression): boolean {
    if (!ts.isCallExpression(expression) || !ts.isIdentifier(expression.expression)) return false;
    if (expression.expression.text === "defineProps") return true;

    return expression.expression.text === "withDefaults" && expression.arguments.length > 0 && isPropsCall(expression.arguments[0]);
}

function declareProps(module: Module, call: ts.CallExpression): void {
    if (!ts.isIdentifier(call.expression) || call.expression.text !== "defineProps") return;
    const declared = call.typeArguments?.[0] ?? call.arguments[0];
    if (declared === undefined) return;
    const members = ts.isTypeLiteralNode(declared)
        ? declared.members
        : ts.isObjectLiteralExpression(declared)
          ? declared.properties
          : ts.isArrayLiteralExpression(declared)
            ? []
            : [];
    for (const member of members) {
        if (member.name && (ts.isIdentifier(member.name) || ts.isStringLiteral(member.name))) {
            module.props.add(member.name.text);
        }
    }
    if (ts.isArrayLiteralExpression(declared)) {
        declared.elements.filter(ts.isStringLiteral).forEach((element) => module.props.add(element.text));
    }
}

function resolveImport(from: string, specifier: string, sources: Record<string, string>, aliases: Alias[]): string | null {
    const alias = aliases.find(([prefix]) => specifier === prefix || specifier.startsWith(`${prefix}/`));
    const base = specifier.startsWith(".")
        ? join(dirname(from), specifier)
        : alias
          ? join(alias[1], specifier.slice(alias[0].length))
          : null;
    if (base === null) return null;
    const candidates = [base, `${base}.ts`, `${base}.vue`, join(base, "index.ts")].map(normalize);

    return candidates.find((candidate) => candidate in sources) ?? null;
}

function inspect(module: Module, modules: Map<string, Module>): void {
    module.found = [];
    const scope: Scope = { module, modules, params: [], wrapper: null };
    module.scripts.forEach(({ source, offset }) => inspectNode(source, scope, modules, source, offset));
    module.reads = new Map();
    module.scripts.forEach(({ source }) => collectReads(module, source, 0));
    module.template.forEach((node) => inspectElement(node, module, modules));
}

function inspectNode(node: ts.Node, scope: Scope, modules: Map<string, Module>, source: ts.SourceFile, offset: number) {
    const inner = ts.isFunctionLike(node) ? functionScopeOf(node, scope) : scope;
    if (ts.isCallExpression(node)) {
        const line = source.getLineAndCharacterOfPosition(node.getStart(source)).line + 1 + offset;
        const found = selectionOfCall(node, inner, modules, line);
        if (found !== null) record(scope.module, found, inner);
    }
    ts.forEachChild(node, (child) => inspectNode(child, inner, modules, source, offset));
}

/** A function sees its own parameters and those around it; a named one becomes the wrapper its selections forward. */
function functionScopeOf(node: ts.SignatureDeclaration, scope: Scope): Scope {
    const params = node.parameters.map((parameter) => parameter.name.getText());
    const name = functionNameOf(node);

    return {
        module: scope.module,
        modules: scope.modules,
        params: [...scope.params, ...params],
        wrapper: name === null ? scope.wrapper : { name, params },
    };
}

function functionNameOf(node: ts.SignatureDeclaration): string | null {
    if (ts.isFunctionDeclaration(node) && node.name) return node.name.text;
    const parent = node.parent;

    return parent && ts.isVariableDeclaration(parent) && ts.isIdentifier(parent.name) ? parent.name.text : null;
}

/** Keeps a selection; one whose names come from a parameter or a prop makes its function or component a wrapper. */
function record(module: Module, found: Found, scope: Scope): void {
    const forwarded = [...found.selected.forwarded];
    const wrapper = scope.wrapper;
    const param = forwarded.find((name) => wrapper?.params.includes(name));
    if (param !== undefined && wrapper !== null) {
        module.wrapperFunctions.set(wrapper.name, wrapper.params.indexOf(param));

        return;
    }
    const prop = forwarded.find((name) => module.props.has(name));
    if (prop !== undefined) {
        module.forwardedProps.set(prop, found.isExcept);

        return;
    }
    module.found.push(found);
}

function selectionOfCall(call: ts.CallExpression, scope: Scope, modules: Map<string, Module>, line: number): Found | null {
    const module = scope.module;
    const callee = call.expression;
    const method = routerMethodOf(callee, module);
    if (method !== null) {
        const options = call.arguments[{ reload: 0, visit: 1, get: 2 }[method] ?? 0];
        const destination = method === "reload" ? null : destinationOf(call.arguments[0], module);

        return options === undefined ? null : optionSelection(options, scope, `router.${method}`, line, destination);
    }
    if (!ts.isIdentifier(callee)) return null;
    const imported = module.imports.get(callee.text);
    const exported = imported?.name ?? callee.text;
    if (imported?.module === "@inertiajs/vue3" && exported === "usePoll" && call.arguments[1]) {
        return optionSelection(call.arguments[1], scope, "usePoll", line, null);
    }
    if (exported === "useProp" && call.arguments[0]) {
        return { line, trigger: "useProp", selected: keysOf(call.arguments[0], scope), isExcept: false, destination: null };
    }
    if (exported === "usePanelVisit" && call.arguments[0]) {
        return { line, trigger: "usePanelVisit", selected: keysOf(call.arguments[0], scope), isExcept: false, destination: null };
    }
    if (exported === "useOccurrence" && call.arguments[0]) {
        return { line, trigger: "useOccurrence", selected: familiesOf(keysOf(call.arguments[0], scope)), isExcept: false, destination: null };
    }
    const index = wrapperIndexOf(callee.text, module, modules);
    if (index === null || call.arguments[index] === undefined) return null;

    return { line, trigger: `${callee.text}()`, selected: keysOf(call.arguments[index], scope), isExcept: false, destination: null };
}

function routerMethodOf(callee: ts.Expression, module: Module): string | null {
    if (ts.isIdentifier(callee)) return module.routerMethods.get(callee.text) ?? null;
    if (!ts.isPropertyAccessExpression(callee) || !ts.isIdentifier(callee.expression)) return null;

    return module.routerNames.has(callee.expression.text) && ROUTER_METHODS.has(callee.name.text) ? callee.name.text : null;
}

function wrapperIndexOf(name: string, module: Module, modules: Map<string, Module>): number | null {
    if (module.wrapperFunctions.has(name)) return module.wrapperFunctions.get(name) ?? null;
    const definition = definitionOf(module.imports.get(name), modules);

    return definition === null ? null : (definition[0].wrapperFunctions.get(definition[1]) ?? null);
}

/** The generated route a visit or link goes to, as module.export, when its address comes from one. */
function destinationOf(expression: ts.Expression | undefined, module: Module): string | null {
    let current = expression;
    while (current && (ts.isPropertyAccessExpression(current) || ts.isCallExpression(current))) {
        current = current.expression;
    }
    if (!current || !ts.isIdentifier(current)) return null;
    const imported = module.imports.get(current.text);
    const routeModule = imported ? ROUTE_MODULE.exec(imported.module)?.[1] : undefined;

    return routeModule === undefined ? null : `${routeModule}.${imported?.name}`;
}

function optionSelection(
    options: ts.Expression,
    scope: Scope,
    trigger: string,
    line: number,
    destination: string | null,
): Found | null {
    const object = objectOf(options, scope.module);
    if (object === null) return null;
    for (const property of object.properties) {
        const name = property.name?.getText();
        if (name !== "only" && name !== "except") continue;
        const value = ts.isPropertyAssignment(property)
            ? property.initializer
            : ts.isShorthandPropertyAssignment(property)
              ? property.name
              : null;
        if (value === null) continue;

        return { line, trigger, selected: keysOf(value, scope), isExcept: name === "except", destination };
    }

    return null;
}

function objectOf(expression: ts.Expression, module: Module, seen = new Set<string>()): ts.ObjectLiteralExpression | null {
    const inner = unwrap(expression);
    if (ts.isObjectLiteralExpression(inner)) return inner;
    if (!ts.isIdentifier(inner) || seen.has(inner.text)) return null;
    const constant = module.constants.get(inner.text);

    return constant ? objectOf(constant, module, seen.add(inner.text)) : null;
}

function unwrap(expression: ts.Expression): ts.Expression {
    let current = expression;
    while (
        ts.isParenthesizedExpression(current) ||
        ts.isAsExpression(current) ||
        ts.isNonNullExpression(current) ||
        ts.isSatisfiesExpression(current)
    ) {
        current = current.expression;
    }

    return current;
}

function emptyKeys(): KeySet {
    return { keys: new Set(), families: new Set(), unresolved: [], forwarded: new Set() };
}

function merged(sets: KeySet[]): KeySet {
    const result = emptyKeys();
    for (const set of sets) {
        set.keys.forEach((key) => result.keys.add(key));
        set.families.forEach((family) => result.families.add(family));
        set.forwarded.forEach((name) => result.forwarded.add(name));
        result.unresolved.push(...set.unresolved);
    }

    return result;
}

function familiesOf(set: KeySet): KeySet {
    const result = merged([set]);
    result.keys = new Set();
    set.keys.forEach((key) => result.families.add(`${key}_`));

    return result;
}

function unresolvedKeys(expression: ts.Node): KeySet {
    const result = emptyKeys();
    result.unresolved.push(`dynamic name ${expression.getText().replace(/\s+/g, " ")}`);

    return result;
}

/** The prop names an expression can hold: literal keys, key families, forwarded names and what stays unknown. */
function keysOf(expression: ts.Expression, scope: Scope, seen = new Set<string>()): KeySet {
    const inner = unwrap(expression);
    const result = emptyKeys();
    if (ts.isStringLiteralLike(inner)) {
        result.keys.add(inner.text);

        return result;
    }
    if (inner.kind === ts.SyntaxKind.NullKeyword) return result;
    if (ts.isTemplateExpression(inner)) return keysOfTemplate(inner, scope, seen);
    if (ts.isArrayLiteralExpression(inner)) {
        return merged(
            inner.elements.map((element) =>
                keysOf(ts.isSpreadElement(element) ? element.expression : element, scope, seen),
            ),
        );
    }
    if (ts.isConditionalExpression(inner)) {
        return merged([keysOf(inner.whenTrue, scope, seen), keysOf(inner.whenFalse, scope, seen)]);
    }
    if (ts.isBinaryExpression(inner)) return keysOfBinary(inner, scope, seen);
    if (ts.isArrowFunction(inner) || ts.isFunctionExpression(inner)) return keysOfFunction(inner, scope, seen);
    if (ts.isCallExpression(inner)) return keysOfCall(inner, scope, seen);
    if (ts.isIdentifier(inner)) return keysOfName(inner, scope, seen);
    if (ts.isPropertyAccessExpression(inner)) return keysOfProperty(inner, scope, seen);

    return unresolvedKeys(inner);
}

/** `phaseTasks_${id}` is the family phaseTasks_; `${prefix}_${id}` takes its family from what prefix holds. */
function keysOfTemplate(expression: ts.TemplateExpression, scope: Scope, seen: Set<string>): KeySet {
    const result = emptyKeys();
    if (expression.head.text !== "") {
        result.families.add(expression.head.text);

        return result;
    }
    const [first] = expression.templateSpans;
    const prefixes = keysOf(first.expression, scope, seen);
    if (prefixes.keys.size === 0 && prefixes.forwarded.size === 0) return unresolvedKeys(expression);
    prefixes.keys.forEach((prefix) => result.families.add(prefix + first.literal.text));
    prefixes.forwarded.forEach((name) => result.forwarded.add(name));
    result.unresolved.push(...prefixes.unresolved);

    return result;
}

function keysOfBinary(expression: ts.BinaryExpression, scope: Scope, seen: Set<string>): KeySet {
    const operator = expression.operatorToken.kind;
    if (operator === ts.SyntaxKind.PlusToken && ts.isStringLiteralLike(expression.left)) {
        const result = emptyKeys();
        result.families.add(expression.left.text);

        return result;
    }
    if (operator === ts.SyntaxKind.QuestionQuestionToken || operator === ts.SyntaxKind.BarBarToken) {
        return merged([keysOf(expression.left, scope, seen), keysOf(expression.right, scope, seen)]);
    }

    return unresolvedKeys(expression);
}

function keysOfFunction(
    expression: ts.ArrowFunction | ts.FunctionExpression,
    scope: Scope,
    seen: Set<string>,
): KeySet {
    if (!ts.isBlock(expression.body)) return keysOf(expression.body, scope, seen);
    const returned: ts.Expression[] = [];
    ts.forEachChild(expression.body, function collect(node: ts.Node): void {
        if (ts.isFunctionLike(node)) return;
        if (ts.isReturnStatement(node) && node.expression) returned.push(node.expression);
        ts.forEachChild(node, collect);
    });

    return merged(returned.map((value) => keysOf(value, scope, seen)));
}

function keysOfCall(expression: ts.CallExpression, scope: Scope, seen: Set<string>): KeySet {
    const callee = expression.expression;
    if (ts.isIdentifier(callee) && VALUE_WRAPPERS.has(callee.text) && expression.arguments[0]) {
        return keysOf(expression.arguments[0], scope, seen);
    }

    return unresolvedKeys(expression);
}

function keysOfName(name: ts.Identifier, scope: Scope, seen: Set<string>): KeySet {
    const module = scope.module;
    const result = emptyKeys();
    if (name.text === "undefined") return result;
    if (scope.params.includes(name.text) || (module.props.has(name.text) && !module.constants.has(name.text))) {
        result.forwarded.add(name.text);

        return result;
    }
    const constant = module.constants.get(name.text);
    const pushed = module.pushes.get(name.text) ?? [];
    if (constant !== undefined && !seen.has(name.text)) {
        const inner = new Set(seen).add(name.text);

        return merged([constant, ...pushed].map((value) => keysOf(value, scope, inner)));
    }
    const definition = definitionOf(module.imports.get(name.text), scope.modules);
    const exported = definition?.[0].constants.get(definition[1]);
    if (definition !== null && exported !== undefined) {
        return keysOf(exported, { module: definition[0], modules: scope.modules, params: [], wrapper: null }, seen);
    }

    return unresolvedKeys(name);
}

function keysOfProperty(expression: ts.PropertyAccessExpression, scope: Scope, seen: Set<string>): KeySet {
    if (expression.name.text === "value") return keysOf(expression.expression, scope, seen);
    const owner = expression.expression;
    if (ts.isIdentifier(owner) && scope.module.propsObjects.has(owner.text)) {
        const result = emptyKeys();
        result.forwarded.add(expression.name.text);

        return result;
    }
    const object = objectOf(owner, scope.module);
    const property = object?.properties.find(
        (candidate): candidate is ts.PropertyAssignment =>
            ts.isPropertyAssignment(candidate) && candidate.name.getText() === expression.name.text,
    );

    return property ? keysOf(property.initializer, scope, seen) : unresolvedKeys(expression);
}

function inspectElement(node: TemplateNode, module: Module, modules: Map<string, Module>): void {
    if (node.type === 5 && node.content) collectTemplateReads(module, node.content.content);
    if (node.type !== 1) return;
    for (const prop of node.props ?? []) {
        if (prop.exp) collectTemplateReads(module, prop.exp.content);
    }
    const scope: Scope = { module, modules, params: [], wrapper: null };
    const props = node.props ?? [];
    const tag = node.tag ?? "";
    const isLink = tag === "Link" || (tag === "component" && bindingText(props, "is")?.includes("Link") === true);
    const wrapper = wrapperComponentOf(tag, module, modules);

    for (const prop of props) {
        const name = prop.type === 6 ? prop.name : prop.name === "bind" ? prop.arg?.content : undefined;
        if (name === undefined) {
            if (prop.name === "on" && prop.exp) inspectHandler(prop.exp.content, prop.loc.start.line, module, modules);
            continue;
        }
        const selected = isLink || wrapper !== null ? name === "only" || name === "except" : false;
        const isData = DATA_COMPONENTS.has(tag) && name === "data";
        const isForwarded = wrapper?.has(name) === true;
        if (!selected && !isData && !isForwarded) continue;
        const keys = prop.type === 6 ? staticKeys(prop.value?.content ?? "") : templateKeys(prop.exp?.content ?? "", scope);
        const destination = isLink ? destinationOfText(bindingText(props, "href"), module) : null;
        const found = {
            line: prop.loc.start.line,
            trigger: tag,
            selected: keys,
            isExcept: isForwarded ? wrapper?.get(name) === true : name === "except",
            destination,
        };
        record(module, found, scope);
    }
    (node.children ?? []).forEach((child) => inspectElement(child, module, modules));
}

function bindingText(props: TemplateProp[], name: string): string | undefined {
    const prop = props.find((candidate) =>
        candidate.type === 6 ? candidate.name === name : candidate.name === "bind" && candidate.arg?.content === name,
    );

    return prop?.type === 6 ? JSON.stringify(prop.value?.content ?? "") : prop?.exp?.content;
}

/** The props a component forwards into a selection, when the tag names an imported wrapper component. */
function wrapperComponentOf(tag: string, module: Module, modules: Map<string, Module>): Map<string, boolean> | null {
    const pascal = tag.replace(/(^|-)(\w)/g, (_, __, letter: string) => letter.toUpperCase());
    const target = definitionOf(module.imports.get(tag) ?? module.imports.get(pascal), modules)?.[0];

    return target && target.forwardedProps.size > 0 ? target.forwardedProps : null;
}

function staticKeys(text: string): KeySet {
    const result = emptyKeys();
    text.split(",").map((key) => key.trim()).filter((key) => key !== "").forEach((key) => result.keys.add(key));

    return result;
}

function expressionOf(text: string): ts.Expression | null {
    const source = ts.createSourceFile("binding.ts", `(${text})`, ts.ScriptTarget.Latest, true);
    const statement = source.statements[0];

    return statement && ts.isExpressionStatement(statement) ? statement.expression : null;
}

function templateKeys(text: string, scope: Scope): KeySet {
    const expression = expressionOf(text);

    return expression === null ? unresolvedKeys(ts.factory.createIdentifier(text)) : keysOf(expression, scope);
}

function destinationOfText(text: string | undefined, module: Module): string | null {
    const expression = text === undefined ? null : expressionOf(text);

    return expression === null ? null : destinationOf(unwrap(expression), module);
}

function collectTemplateReads(module: Module, text: string): void {
    collectReads(module, ts.createSourceFile("binding.ts", text, ts.ScriptTarget.Latest, true), 1);
}

function inspectHandler(text: string, line: number, module: Module, modules: Map<string, Module>): void {
    const source = ts.createSourceFile("handler.ts", text, ts.ScriptTarget.Latest, true);
    inspectNode(source, { module, modules, params: [], wrapper: null }, modules, source, line - 1);
}

function importersOf(modules: Map<string, Module>): Map<string, Importers> {
    const importers = new Map<string, Importers>();
    for (const module of modules.values()) {
        for (const imported of module.imports.values()) {
            if (imported.path === null) continue;
            const found = importers.get(imported.path) ?? { imported: new Set<string>(), registered: new Set<string>() };
            (imported.name === GLOB_EDGE ? found.registered : found.imported).add(module.path);
            importers.set(imported.path, found);
        }
    }

    return importers;
}

/**
 * The pages that mount a file: a page component nothing imports, or every page for what the app shell mounts. A file
 * nothing imports climbs through the registries whose glob names it; a page never does.
 */
function pagesOf(path: string, importers: Map<string, Importers>): string[] {
    const pages = new Set<string>();
    const visited = new Set<string>();
    const queue = [path];
    while (queue.length > 0) {
        const current = queue.shift() as string;
        if (visited.has(current)) continue;
        visited.add(current);
        const { imported, registered } = importers.get(current) ?? { imported: new Set(), registered: new Set() };
        const page = PAGE_FILE.exec(current)?.[1];
        if (imported.size > 0) queue.push(...imported);
        else if (page !== undefined) pages.add(page);
        else if (APP_ENTRY.test(current)) pages.add(EVERY_PAGE);
        else queue.push(...registered);
    }

    return [...pages].sort();
}

function reportOf(module: Module, importers: Map<string, Importers>): FileSelections {
    const pages = pagesOf(module.path, importers);
    const reads = Object.fromEntries([...module.reads].map(([key, fields]) => [key, [...fields].sort()]));
    const report: FileSelections = { selections: [], unresolved: [], reads, pages };
    for (const found of [...module.found].sort((first, second) => first.line - second.line)) {
        const { line, trigger, selected } = found;
        report.selections.push({
            line,
            trigger,
            keys: [...selected.keys].sort(),
            keyFamilies: [...selected.families].sort(),
            isExcept: found.isExcept,
            destination: found.destination,
            pages,
        });
        selected.unresolved.forEach((reason) => report.unresolved.push({ line, trigger, reason }));
        selected.forwarded.forEach((name) => report.unresolved.push({ line, trigger, reason: `unresolved owner ${name}` }));
        if (pages.length === 0) report.unresolved.push({ line, trigger, reason: "no page mounts this file" });
    }

    return report;
}
