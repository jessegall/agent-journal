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
    /** Names a server Data field holds, as Type.field; *.field when the server value's type is not written. */
    dataFields: string[];
    /** The provide keys whose provided names the selection reads, as file#constant. */
    injected: string[];
    isExcept: boolean;
    destination: string | null;
    pages: string[];
};
export type UnresolvedSelection = { line: number; trigger: string; reason: string };
/** The names a file provides to the components under it, by the provide key they are provided under. */
export type ProvidedNames = { key: string; keys: string[]; keyFamilies: string[]; pages: string[] };
/** The fields a file reads of each prop it shows; "*" when it uses the whole value. */
export type PropReads = Record<string, string[]>;
export type FileSelections = {
    selections: Selection[];
    unresolved: UnresolvedSelection[];
    provided: ProvidedNames[];
    reads: PropReads;
    pages: string[];
};
export type Alias = [prefix: string, folder: string];

/** The pages a component mounted by the app shell reaches: all of them. */
export const EVERY_PAGE = "*";

type KeySet = {
    keys: Set<string>;
    families: Set<string>;
    fields: Set<string>;
    injected: Set<string>;
    unresolved: string[];
    forwarded: Set<string>;
};
/** One selection; isAnswerRead when its success callback reads the props it asked for off the answer. */
type Found = {
    line: number;
    trigger: string;
    selected: KeySet;
    isExcept: boolean;
    destination: string | null;
    isAnswerRead?: boolean;
};
type Imported = { path: string | null; module: string; name: string };
type Importers = { imported: Set<string>; registered: Set<string> };
type Wrapper = { name: string; params: string[]; defaults: Map<string, ts.Expression> };
/** One selection a wrapper function makes from one of its parameters, or from a field of it. */
type WrapperUse = {
    index: number;
    field: string | null;
    trigger: string;
    isExcept: boolean;
    fallback: { value: ts.Expression; module: Module } | null;
};
/** A local holding a prop through useProp, and how many .value reads stand between the local and the prop in a script. */
type PropBinding = { key: string; valueSteps: number };
type Scope = {
    module: Module;
    modules: Map<string, Module>;
    params: string[];
    paramTypes: Map<string, string>;
    /** The named functions around the selection, innermost last. */
    wrappers: Wrapper[];
};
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
    functions: Map<string, ts.FunctionDeclaration>;
    typeAliases: Map<string, ts.TypeNode>;
    injectors: Map<string, string>;
    pushes: Map<string, ts.Expression[]>;
    props: Set<string>;
    propTypes: Map<string, string>;
    propsObjects: Set<string>;
    propBindings: Map<string, PropBinding>;
    reads: Map<string, Set<string>>;
    routerNames: Set<string>;
    routerMethods: Map<string, string>;
    found: Found[];
    provided: { key: string; selected: KeySet }[];
    forwardedProps: Map<string, boolean>;
    wrapperFunctions: Map<string, WrapperUse[]>;
};

const ROUTER_METHODS = new Set(["reload", "visit", "get"]);
const DATA_COMPONENTS = new Set(["InfiniteScroll", "WhenVisible", "Deferred"]);
const VALUE_WRAPPERS = new Set(["computed", "ref", "shallowRef", "toValue", "unref", "readonly"]);
/** Array methods whose callback's return is what the call holds, or whose callback reads one element. */
const MAPPING_METHODS = new Set(["map", "flatMap"]);
const ELEMENT_METHODS = new Set(["map", "flatMap", "find", "filter", "some", "every", "forEach"]);
const PAGE_FILE = /(?:^|\/)resources\/js\/(?:[^/]+\/)?pages\/(.+)\.vue$/;
const ROUTE_MODULE = /^(?:@generated\/routes|@\/routes|@\/actions)\/(.+)$/;
const GENERATED_TYPES = /^@\/?generated\/types(?:\/|$)/;
const APP_ENTRY = /(?:^|\/)resources\/js\/app\.ts$/;
const RELOAD_OPTIONS = "ReloadOptions";
const PICKS_RELOAD_OPTIONS = /Pick<\s*ReloadOptions\b/;
const PROVIDE_TRIGGER = "provide:";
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
    return [...modules.values()].reduce((count, module) => {
        const uses = [...module.wrapperFunctions.values()].reduce((sum, list) => sum + list.length, 0);

        return count + module.forwardedProps.size + uses;
    }, 0);
}

function moduleOf(path: string, code: string, sources: Record<string, string>, aliases: Alias[]): Module {
    const module: Module = {
        path,
        scripts: [],
        template: [],
        imports: new Map(),
        reexports: new Map(),
        constants: new Map(),
        functions: new Map(),
        typeAliases: new Map(),
        injectors: new Map(),
        pushes: new Map(),
        props: new Set(),
        propTypes: new Map(),
        propsObjects: new Set(),
        propBindings: new Map(),
        reads: new Map(),
        routerNames: new Set(),
        routerMethods: new Map(),
        found: [],
        provided: [],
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
        if (ts.isTypeAliasDeclaration(statement)) module.typeAliases.set(statement.name.text, statement.type);
        if (ts.isFunctionDeclaration(statement) && statement.name) declareFunction(module, statement, statement.name.text);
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

/** A function of the file by name; one that only returns an inject() reads the names provided under its key. */
function declareFunction(module: Module, node: ts.FunctionDeclaration, name: string): void {
    module.functions.set(name, node);
    const returned = node.body?.statements.find(ts.isReturnStatement)?.expression;
    const call = returned === undefined ? undefined : unwrap(returned);
    if (call === undefined || !ts.isCallExpression(call) || !ts.isIdentifier(call.expression)) return;
    if (call.expression.text !== "inject" || call.arguments[0] === undefined) return;
    const key = call.arguments[0];
    if (ts.isIdentifier(key)) module.injectors.set(name, `${module.path}#${key.text}`);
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

/** The module and name a name of this module stands for: its own declaration, or the one its import ends at. */
function declarationOf(name: string, module: Module, modules: Map<string, Module>): [Module, string] {
    const imported = module.imports.get(name);

    return imported === undefined ? [module, name] : (definitionOf(imported, modules) ?? [module, name]);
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
    if (read !== null) addRead(module, read.key, fieldAfter(read.value));
    if (ts.isElementAccessExpression(node) && isPropsOwner(module, node.expression)) {
        namesOfIndex(node.argumentExpression).forEach((key) => addRead(module, key, fieldAfter(node)));
    }
    const isUnpacked = ts.isVariableDeclaration(node) && ts.isObjectBindingPattern(node.name) && node.initializer;
    if (isUnpacked && isPropsOwner(module, node.initializer) && ts.isObjectBindingPattern(node.name)) {
        node.name.elements.forEach((element) => addRead(module, (element.propertyName ?? element.name).getText(), "*"));
    }
    ts.forEachChild(node, (child) => collectReads(module, child, unwrappedSteps));
}

function isPropsOwner(module: Module, owner: ts.Expression): boolean {
    const isPropsObject = ts.isIdentifier(owner) && module.propsObjects.has(owner.text);

    return isPropsObject || (ts.isPropertyAccessExpression(owner) && owner.name.text === "props");
}

/**
 * The prop names an index can hold: a string, or a parameter typed as a few of them, such as
 * page.props[name] with name: "problemConsole" | "problemHistory".
 */
function namesOfIndex(index: ts.Expression): string[] {
    if (ts.isStringLiteral(index)) return [index.text];
    if (!ts.isIdentifier(index)) return [];
    const parameter = parameterNamed(index);
    const type = parameter?.type;
    const literals = type === undefined ? [] : ts.isUnionTypeNode(type) ? [...type.types] : [type];

    return literals.flatMap((literal) =>
        ts.isLiteralTypeNode(literal) && ts.isStringLiteral(literal.literal) ? [literal.literal.text] : [],
    );
}

/** The parameter of an enclosing function an identifier names. */
function parameterNamed(name: ts.Identifier): ts.ParameterDeclaration | undefined {
    for (let node: ts.Node | undefined = name.parent; node !== undefined; node = node.parent) {
        const parameter = ts.isFunctionLike(node)
            ? node.parameters.find((candidate) => candidate.name.getText() === name.text)
            : undefined;
        if (parameter !== undefined) return parameter;
    }

    return undefined;
}

function addRead(module: Module, key: string, field: string): void {
    const fields = module.reads.get(key) ?? new Set<string>();
    module.reads.set(key, fields.add(field));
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
    const parts = ts.isIntersectionTypeNode(declared) ? [...declared.types] : [declared];
    for (const part of parts) {
        const members = ts.isTypeLiteralNode(part) ? part.members : ts.isObjectLiteralExpression(part) ? part.properties : [];
        for (const member of members) {
            if (!member.name || !(ts.isIdentifier(member.name) || ts.isStringLiteral(member.name))) continue;
            module.props.add(member.name.text);
            const type = ts.isPropertySignature(member) ? typeNameOf(member.type) : null;
            if (type !== null) module.propTypes.set(member.name.text, type);
        }
        pickedNamesOf(part).forEach((name) => module.props.add(name));
    }
    if (ts.isArrayLiteralExpression(declared)) {
        declared.elements.filter(ts.isStringLiteral).forEach((element) => module.props.add(element.text));
    }
}

/** The prop names a Pick of a page type keeps: graph and target for Pick<PlanGraphPage, "graph" | "target">. */
function pickedNamesOf(part: ts.Node): string[] {
    const isPick = ts.isTypeReferenceNode(part) && ts.isIdentifier(part.typeName) && part.typeName.text === "Pick";
    const picked = isPick ? part.typeArguments?.[1] : undefined;
    if (picked === undefined) return [];
    const names = ts.isUnionTypeNode(picked) ? [...picked.types] : [picked];

    return names.flatMap((name) =>
        ts.isLiteralTypeNode(name) && ts.isStringLiteral(name.literal) ? [name.literal.text] : [],
    );
}

/** The named type a declaration holds, past null, undefined and an array: ChatScrollScopeData for `X | null`. */
function typeNameOf(type: ts.TypeNode | undefined): string | null {
    if (type === undefined) return null;
    if (ts.isTypeReferenceNode(type) && ts.isIdentifier(type.typeName)) return type.typeName.text;
    if (ts.isArrayTypeNode(type)) return typeNameOf(type.elementType);
    if (!ts.isUnionTypeNode(type)) return null;
    const named = type.types.map(typeNameOf).filter((name): name is string => name !== null);

    return named.length === 1 ? named[0] : null;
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
    module.provided = [];
    const scope = wrapperScope(module, modules);
    module.scripts.forEach(({ source, offset }) => inspectNode(source, scope, modules, source, offset));
    module.reads = new Map();
    module.scripts.forEach(({ source }) => collectReads(module, source, 0));
    module.template.forEach((node) => inspectElement(node, module, modules));
    // A registered or answered prop counts as read whole only where no field of it is read already.
    module.found.filter((found) => found.trigger === "useProp" || found.isAnswerRead).forEach((found) => {
        [...found.selected.keys].filter((key) => !module.reads.has(key)).forEach((key) => addRead(module, key, "*"));
    });
}

function inspectNode(node: ts.Node, scope: Scope, modules: Map<string, Module>, source: ts.SourceFile, offset: number) {
    const inner = ts.isFunctionLike(node) ? functionScopeOf(node, scope) : scope;
    if (ts.isCallExpression(node)) {
        const line = source.getLineAndCharacterOfPosition(node.getStart(source)).line + 1 + offset;
        selectionsOfCall(node, inner, modules, line).forEach((found) => record(scope.module, found, inner));
    }
    ts.forEachChild(node, (child) => inspectNode(child, inner, modules, source, offset));
}

/**
 * A function sees its own parameters and those around it, with their written types; a named one becomes the wrapper
 * its selections forward. A callback of an array method reads one element of the array it is called on.
 */
function functionScopeOf(node: ts.SignatureDeclaration, scope: Scope): Scope {
    const params = node.parameters.map((parameter) => parameter.name.getText());
    const paramTypes = new Map(scope.paramTypes);
    const defaults = new Map<string, ts.Expression>();
    for (const parameter of node.parameters) {
        const name = parameter.name.getText();
        const type = typeNameOf(parameter.type) ?? elementTypeOf(node, scope);
        if (type !== null) paramTypes.set(name, type);
        if (parameter.initializer) defaults.set(name, parameter.initializer);
    }
    typedLocalsOf(node).forEach((type, local) => paramTypes.set(local, type));
    const name = functionNameOf(node);

    return {
        module: scope.module,
        modules: scope.modules,
        params: [...scope.params, ...params],
        paramTypes,
        wrappers: name === null ? scope.wrappers : [...scope.wrappers, { name, params, defaults }],
    };
}

/** The locals a function declares with a written type, such as const scope: ChatScrollScopeData | undefined = …. */
function typedLocalsOf(node: ts.SignatureDeclaration): Map<string, string> {
    const locals = new Map<string, string>();
    const body = ts.isFunctionLike(node) && "body" in node ? (node.body as ts.Node | undefined) : undefined;
    if (body === undefined) return locals;
    ts.forEachChild(body, function visit(child: ts.Node): void {
        if (ts.isFunctionLike(child)) return;
        const type = ts.isVariableDeclaration(child) ? typeNameOf(child.type) : null;
        if (type !== null && ts.isVariableDeclaration(child) && ts.isIdentifier(child.name)) {
            locals.set(child.name.text, type);
        }
        ts.forEachChild(child, visit);
    });

    return locals;
}

/** The element type of the array an array method's callback is called on: ChatRead for reads.flatMap((read) => …). */
function elementTypeOf(node: ts.SignatureDeclaration, scope: Scope): string | null {
    const call = node.parent;
    if (!call || !ts.isCallExpression(call) || call.arguments[0] !== node) return null;
    const callee = call.expression;
    if (!ts.isPropertyAccessExpression(callee) || !ELEMENT_METHODS.has(callee.name.text)) return null;

    return ts.isIdentifier(callee.expression) ? (scope.paramTypes.get(callee.expression.text) ?? null) : null;
}

function functionNameOf(node: ts.SignatureDeclaration): string | null {
    if (ts.isFunctionDeclaration(node) && node.name) return node.name.text;
    const parent = node.parent;

    return parent && ts.isVariableDeclaration(parent) && ts.isIdentifier(parent.name) ? parent.name.text : null;
}

/**
 * Keeps a selection; one whose names come from a parameter, or a field of one, makes its function a wrapper, and one
 * whose names come from a prop makes its component one. A provide() keeps what it provides apart.
 */
function record(module: Module, found: Found, scope: Scope): void {
    let isForwarded = false;
    for (const name of [...found.selected.forwarded]) {
        const [param, field = null] = name.split(".");
        const wrapper = scope.wrappers.findLast((candidate) => candidate.params.includes(param));
        if (wrapper === undefined) continue;
        const value = wrapper.defaults.get(param);
        const fallback = value === undefined ? null : { value, module };
        const use = { index: wrapper.params.indexOf(param), field, trigger: found.trigger, isExcept: found.isExcept, fallback };
        const known = module.wrapperFunctions.get(wrapper.name) ?? [];
        if (!known.some((other) => sameUse(use, other))) module.wrapperFunctions.set(wrapper.name, [...known, use]);
        found.selected.forwarded.delete(name);
        isForwarded = true;
    }
    const prop = [...found.selected.forwarded].find((name) => module.props.has(name));
    if (prop !== undefined) {
        module.forwardedProps.set(prop, found.isExcept);
        found.selected.forwarded.delete(prop);
        isForwarded = true;
    }
    if (isForwarded && isEmpty(found.selected)) return;
    if (found.trigger.startsWith(PROVIDE_TRIGGER)) {
        module.provided.push({ key: found.trigger.slice(PROVIDE_TRIGGER.length), selected: found.selected });

        return;
    }
    module.found.push(found);
}

function sameUse(first: WrapperUse, second: WrapperUse): boolean {
    return first.index === second.index && first.field === second.field && first.trigger === second.trigger;
}

function isEmpty(set: KeySet): boolean {
    const sizes = [set.keys, set.families, set.fields, set.injected, set.forwarded].map((part) => part.size);

    return sizes.every((size) => size === 0) && set.unresolved.length === 0;
}

function selectionsOfCall(call: ts.CallExpression, scope: Scope, modules: Map<string, Module>, line: number): Found[] {
    const module = scope.module;
    const callee = call.expression;
    const method = routerMethodOf(callee, module);
    if (method !== null) {
        const options = call.arguments[{ reload: 0, visit: 1, get: 2 }[method] ?? 0];
        const destination = method === "reload" ? null : destinationOf(call.arguments[0], module);
        const found = options === undefined ? null : optionSelection(options, scope, `router.${method}`, line, destination);

        return found === null ? [] : [found];
    }
    if (isReloadFunction(callee, scope) && call.arguments[0]) {
        const found = optionSelection(call.arguments[0], scope, `${callee.getText()}()`, line, null);

        return found === null ? [] : [found];
    }
    if (!ts.isIdentifier(callee)) return [];
    const imported = module.imports.get(callee.text);
    const exported = imported?.name ?? callee.text;
    const named = (trigger: string, selected: KeySet): Found[] => [
        { line, trigger, selected, isExcept: false, destination: null },
    ];
    if (imported?.module === "@inertiajs/vue3" && exported === "usePoll" && call.arguments[1]) {
        const found = optionSelection(call.arguments[1], scope, "usePoll", line, null);

        return found === null ? [] : [found];
    }
    if (exported === "useProp" && call.arguments[0]) return named("useProp", keysOf(call.arguments[0], scope));
    if (exported === "usePanelVisit" && call.arguments[0]) return named("usePanelVisit", keysOf(call.arguments[0], scope));
    if (exported === "useOccurrence" && call.arguments[0]) {
        return named("useOccurrence", familiesOf(keysOf(call.arguments[0], scope)));
    }
    if (exported === "provide" && imported?.module === "vue" && call.arguments[1] && ts.isIdentifier(call.arguments[0])) {
        const [owner, key] = declarationOf(call.arguments[0].text, module, modules);

        return named(`${PROVIDE_TRIGGER}${owner.path}#${key}`, keysOf(call.arguments[1], scope));
    }

    return wrapperUsesOf(callee.text, module, modules).flatMap((use): Found[] => {
        const argument = call.arguments[use.index];
        const value = argument ?? use.fallback?.value;
        if (value === undefined) return [];
        const valueScope = argument === undefined && use.fallback ? wrapperScope(use.fallback.module, modules) : scope;
        const selected = use.field === null ? keysOf(value, valueScope) : keysOfField(value, use.field, valueScope);
        const isKept = use.trigger === "useProp" || use.trigger.startsWith(PROVIDE_TRIGGER);
        const trigger = isKept ? use.trigger : `${callee.text}()`;

        return [{ line, trigger, selected, isExcept: use.isExcept, destination: null }];
    });
}

function wrapperScope(module: Module, modules: Map<string, Module>): Scope {
    return { module, modules, params: [], paramTypes: new Map(), wrappers: [] };
}

function routerMethodOf(callee: ts.Expression, module: Module): string | null {
    if (ts.isIdentifier(callee)) return module.routerMethods.get(callee.text) ?? null;
    if (!ts.isPropertyAccessExpression(callee) || !ts.isIdentifier(callee.expression)) return null;

    return module.routerNames.has(callee.expression.text) && ROUTER_METHODS.has(callee.name.text) ? callee.name.text : null;
}

/**
 * A call of a function whose type takes reload options: a parameter or a local typed as one, or a function that
 * returns one, such as the chat's batched reload.
 */
function isReloadFunction(callee: ts.Expression, scope: Scope): boolean {
    if (!ts.isIdentifier(callee)) return false;
    const typed = scope.paramTypes.get(callee.text);
    if (typed !== undefined) return isReloadFunctionType(typed, scope.module, scope.modules);
    const constant = scope.module.constants.get(callee.text);
    if (constant === undefined) return false;
    const declaration = constant.parent;
    const written = ts.isVariableDeclaration(declaration) ? typeNameOf(declaration.type) : null;
    if (written !== null) return isReloadFunctionType(written, scope.module, scope.modules);
    const inner = unwrap(constant);
    if (!ts.isCallExpression(inner) || !ts.isIdentifier(inner.expression)) return false;
    const [owner, name] = declarationOf(inner.expression.text, scope.module, scope.modules);
    const returned = typeNameOf(owner.functions.get(name)?.type);

    return returned !== null && isReloadFunctionType(returned, owner, scope.modules);
}

/** A function type alias whose first parameter is reload options: (read: ChatRead) => void. */
function isReloadFunctionType(name: string, module: Module, modules: Map<string, Module>): boolean {
    const [owner, declared] = declarationOf(name, module, modules);
    const type = owner.typeAliases.get(declared);
    if (type === undefined || !ts.isFunctionTypeNode(type)) return false;
    const parameter = typeNameOf(type.parameters[0]?.type);

    return parameter !== null && isReloadOptionsType(parameter, owner, modules);
}

/** Inertia's ReloadOptions, or a type alias that picks its only from them. */
function isReloadOptionsType(name: string, module: Module, modules: Map<string, Module>): boolean {
    if (name === RELOAD_OPTIONS) return true;
    const [owner, declared] = declarationOf(name, module, modules);
    const type = owner.typeAliases.get(declared);

    return type !== undefined && PICKS_RELOAD_OPTIONS.test(type.getText());
}

function wrapperUsesOf(name: string, module: Module, modules: Map<string, Module>): WrapperUse[] {
    if (module.wrapperFunctions.has(name)) return module.wrapperFunctions.get(name) ?? [];
    const definition = definitionOf(module.imports.get(name), modules);

    return definition === null ? [] : (definition[0].wrapperFunctions.get(definition[1]) ?? []);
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

        const isExcept = name === "except";

        return { line, trigger, selected: keysOf(value, scope), isExcept, destination, isAnswerRead: isAnswerRead(object) };
    }

    return null;
}

/** Whether a visit's onSuccess reads the answer's props, as useProblems does with visit.props as Replies. */
function isAnswerRead(options: ts.ObjectLiteralExpression): boolean {
    const callback = options.properties.find(
        (property): property is ts.PropertyAssignment =>
            ts.isPropertyAssignment(property) && property.name.getText() === "onSuccess",
    )?.initializer;
    if (callback === undefined || !ts.isFunctionLike(callback) || callback.parameters.length === 0) return false;
    const answer = callback.parameters[0].name.getText();
    let isRead = false;
    ts.forEachChild(callback, function visit(node: ts.Node): void {
        const isProps = ts.isPropertyAccessExpression(node) && node.name.text === "props";
        if (isProps && ts.isIdentifier(node.expression) && node.expression.text === answer) isRead = true;
        ts.forEachChild(node, visit);
    });

    return isRead;
}

function objectOf(expression: ts.Expression, module: Module, seen = new Set<string>()): ts.ObjectLiteralExpression | null {
    const inner = unwrap(expression);
    if (ts.isObjectLiteralExpression(inner)) return inner;
    if (!ts.isIdentifier(inner) || seen.has(inner.text)) return null;
    const constant = module.constants.get(inner.text);

    return constant ? objectOf(constant, module, seen.add(inner.text)) : null;
}

/** The object literal a name holds, here or in the file that exports it, with the module it is written in. */
function objectWithModuleOf(expression: ts.Expression, scope: Scope): [ts.ObjectLiteralExpression, Module] | null {
    const local = objectOf(expression, scope.module);
    if (local !== null) return [local, scope.module];
    const inner = unwrap(expression);
    if (!ts.isIdentifier(inner)) return null;
    const [owner, name] = declarationOf(inner.text, scope.module, scope.modules);
    const constant = owner.constants.get(name);
    const object = constant === undefined ? null : objectOf(constant, owner);

    return object === null ? null : [object, owner];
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
    return {
        keys: new Set(),
        families: new Set(),
        fields: new Set(),
        injected: new Set(),
        unresolved: [],
        forwarded: new Set(),
    };
}

function merged(sets: KeySet[]): KeySet {
    const result = emptyKeys();
    for (const set of sets) {
        set.keys.forEach((key) => result.keys.add(key));
        set.families.forEach((family) => result.families.add(family));
        set.fields.forEach((field) => result.fields.add(field));
        set.injected.forEach((key) => result.injected.add(key));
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
    if (ts.isNewExpression(inner) && inner.expression.getText() === "Set" && inner.arguments?.[0]) {
        return keysOf(inner.arguments[0], scope, seen);
    }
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
    expression: ts.ArrowFunction | ts.FunctionExpression | ts.FunctionDeclaration,
    scope: Scope,
    seen: Set<string>,
): KeySet {
    const inner = functionScopeOf(expression, { ...scope, wrappers: [] });
    const body = expression.body;
    if (body === undefined) return emptyKeys();
    if (!ts.isBlock(body)) return keysOf(body, inner, seen);
    const returned: ts.Expression[] = [];
    ts.forEachChild(body, function collect(node: ts.Node): void {
        if (ts.isFunctionLike(node)) return;
        if (ts.isReturnStatement(node) && node.expression) returned.push(node.expression);
        ts.forEachChild(node, collect);
    });

    return merged(returned.map((value) => keysOf(value, inner, seen)));
}

/**
 * The names a call holds: a value wrapper's argument, an array's mapped names, a local function's returns, or the
 * names provided under the key a function injects.
 */
function keysOfCall(expression: ts.CallExpression, scope: Scope, seen: Set<string>): KeySet {
    const callee = expression.expression;
    if (ts.isIdentifier(callee) && VALUE_WRAPPERS.has(callee.text) && expression.arguments[0]) {
        return keysOf(expression.arguments[0], scope, seen);
    }
    const [callback] = expression.arguments;
    const isMapping = ts.isPropertyAccessExpression(callee) && MAPPING_METHODS.has(callee.name.text);
    if (isMapping && callback && (ts.isArrowFunction(callback) || ts.isFunctionExpression(callback))) {
        return keysOfFunction(callback, scope, seen);
    }
    if (!ts.isIdentifier(callee)) return unresolvedKeys(expression);
    const [owner, name] = declarationOf(callee.text, scope.module, scope.modules);
    const injected = owner.injectors.get(name);
    if (injected !== undefined) {
        const result = emptyKeys();
        result.injected.add(injected);

        return result;
    }
    const local = scope.module.functions.get(callee.text);
    if (local !== undefined && !seen.has(callee.text)) {
        return keysOfFunction(local, scope, new Set(seen).add(callee.text));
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
        return keysOf(exported, wrapperScope(definition[0], scope.modules), seen);
    }

    return unresolvedKeys(name);
}

/**
 * The names a field of a value holds: a field of a generated server Data type, a field of a parameter forwarded to
 * the wrapper's callers, a field of a known object, or a field of a value the server sent.
 */
function keysOfProperty(expression: ts.PropertyAccessExpression, scope: Scope, seen: Set<string>): KeySet {
    if (expression.name.text === "value") return keysOf(expression.expression, scope, seen);
    const owner = expression.expression;
    if (ts.isIdentifier(owner) && scope.module.propsObjects.has(owner.text)) {
        const result = emptyKeys();
        result.forwarded.add(expression.name.text);

        return result;
    }

    return keysOfField(owner, expression.name.text, scope, seen);
}

function keysOfField(value: ts.Expression, field: string, scope: Scope, seen = new Set<string>()): KeySet {
    const owner = unwrap(value);
    const result = emptyKeys();
    const type = typeOfValue(owner, scope);
    if (type !== null && isReloadOptionsType(type, scope.module, scope.modules)) return result;
    if (type !== null && isGeneratedType(type, scope.module)) {
        result.fields.add(`${type}.${field}`);

        return result;
    }
    if (ts.isIdentifier(owner) && scope.params.includes(owner.text)) {
        result.forwarded.add(`${owner.text}.${field}`);

        return result;
    }
    const found = objectWithModuleOf(owner, scope);
    const property = found?.[0].properties.find(
        (candidate): candidate is ts.PropertyAssignment =>
            ts.isPropertyAssignment(candidate) && candidate.name.getText() === field,
    );
    if (found !== null && property !== undefined) {
        return keysOf(property.initializer, wrapperScope(found[1], scope.modules), seen);
    }
    if (isServerValue(owner, scope, new Set())) {
        result.fields.add(`*.${field}`);

        return result;
    }

    return unresolvedKeys(ts.isPropertyAccessExpression(value.parent) ? value.parent : value);
}

/** The written type of a parameter or a prop, or of props.x. */
function typeOfValue(owner: ts.Expression, scope: Scope): string | null {
    if (ts.isIdentifier(owner)) {
        return scope.paramTypes.get(owner.text) ?? scope.module.propTypes.get(owner.text) ?? null;
    }
    const isPropsField = ts.isPropertyAccessExpression(owner) && ts.isIdentifier(owner.expression);
    if (isPropsField && scope.module.propsObjects.has((owner.expression as ts.Identifier).text)) {
        return scope.module.propTypes.get(owner.name.text) ?? null;
    }

    return null;
}

function isGeneratedType(type: string, module: Module): boolean {
    return GENERATED_TYPES.test(module.imports.get(type)?.module ?? "");
}

/** A value read off the props the server sent: props.agent.tabs.find(…), or a local holding one. */
function isServerValue(expression: ts.Expression, scope: Scope, seen: Set<string>): boolean {
    const inner = unwrap(expression);
    if (ts.isPropertyAccessExpression(inner) || ts.isElementAccessExpression(inner)) {
        return isServerValue(inner.expression, scope, seen);
    }
    if (ts.isCallExpression(inner)) return isServerValue(inner.expression, scope, seen);
    if (!ts.isIdentifier(inner) || seen.has(inner.text)) return false;
    const module = scope.module;
    if (module.propsObjects.has(inner.text) || module.props.has(inner.text) || module.propBindings.has(inner.text)) {
        return true;
    }
    const constant = module.constants.get(inner.text);

    return constant !== undefined && isServerValue(constant, scope, new Set(seen).add(inner.text));
}

function inspectElement(node: TemplateNode, module: Module, modules: Map<string, Module>): void {
    if (node.type === 5 && node.content) collectTemplateReads(module, node.content.content);
    if (node.type !== 1) return;
    for (const prop of node.props ?? []) {
        if (prop.exp) collectTemplateReads(module, prop.exp.content);
    }
    const scope = wrapperScope(module, modules);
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
    inspectNode(source, wrapperScope(module, modules), modules, source, line - 1);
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
    const provided = module.provided.map(({ key, selected }) => ({
        key,
        keys: [...selected.keys].sort(),
        keyFamilies: [...selected.families].sort(),
        pages,
    }));
    const report: FileSelections = { selections: [], unresolved: [], provided, reads, pages };
    for (const found of [...module.found].sort((first, second) => first.line - second.line)) {
        const { line, trigger, selected } = found;
        report.selections.push({
            line,
            trigger,
            keys: [...selected.keys].sort(),
            keyFamilies: [...selected.families].sort(),
            dataFields: [...selected.fields].sort(),
            injected: [...selected.injected].sort(),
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
