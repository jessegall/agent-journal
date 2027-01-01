/**
 * Reads what each component and module lets other files use, and what it imports, from the syntax trees of the sources
 * given on the input as one [path, source] line each.
 *
 *   node --experimental-strip-types tools/extension-changes-components.ts
 */
import ts from 'typescript';
import { parse } from 'vue/compiler-sfc';
import { readFrontendSources } from './refactoring/frontendSources.ts';

type Member = { name: string; signature: string; isDemanded: boolean; union?: string[]; isOptional?: boolean };
type Declared = Map<string, ts.InterfaceDeclaration | ts.TypeAliasDeclaration>;

const ELEMENT = 1;
const ATTRIBUTE = 6;

await readFrontendSources((path, source) => (path.endsWith('.vue') ? readComponent(path, source) : readModule(path, source)));

function readModule(path: string, source: string) {
    const file = ts.createSourceFile(path, source, ts.ScriptTarget.Latest, true);

    return { members: file.statements.flatMap((statement) => exportsOf(statement, file)), imports: importsOf(file) };
}

function readComponent(path: string, source: string) {
    const { descriptor } = parse(source, { filename: path });
    const code = [descriptor.script?.content ?? '', descriptor.scriptSetup?.content ?? ''].join('\n');
    const file = ts.createSourceFile(`${path}.ts`, code, ts.ScriptTarget.Latest, true);
    const declared: Declared = new Map();

    file.statements.forEach((statement) => {
        if (ts.isInterfaceDeclaration(statement) || ts.isTypeAliasDeclaration(statement)) {
            declared.set(statement.name.text, statement);
        }
    });

    const members = new Map<string, Member>();
    const add = (member: Member) => members.set(member.name, member);

    slotsOf(descriptor.template?.ast).forEach((name) => add({ name: `slot ${name}`, signature: `slot ${name}`, isDemanded: false }));
    visit(file, (call) => macroMembers(call, file, declared).forEach(add));

    return { members: [...members.values()], imports: importsOf(file) };
}

function visit(node: ts.Node, found: (call: ts.CallExpression) => void): void {
    if (ts.isCallExpression(node)) {
        found(node);
    }

    ts.forEachChild(node, (child) => visit(child, found));
}

function macroMembers(call: ts.CallExpression, file: ts.SourceFile, declared: Declared): Member[] {
    const macro = call.expression.getText(file);
    const type = call.typeArguments?.[0];

    if (macro === 'defineProps') {
        const defaults = defaultedBy(call, file);

        return type
            ? propsOf(type, file, declared, defaults)
            : objectKeys(call.arguments[0], file).map((key) => ({ name: `prop ${key.name}`, signature: key.text, isDemanded: false }));
    }

    if (macro === 'defineEmits') {
        return type ? emitsOf(type, file, declared) : listedNames(call.arguments[0], file).map((name) => memberOf('emit', name, name));
    }

    if (macro === 'defineSlots' && type) {
        return propertiesOf(type, declared).map((slot) => memberOf('slot', slot.name?.getText(file) ?? '', flat(slot, file)));
    }

    if (macro === 'defineExpose') {
        return objectKeys(call.arguments[0], file).map((key) => memberOf('exposed', key.name, key.name));
    }

    if (macro === 'defineModel') {
        const first = call.arguments[0];
        const name = first && ts.isStringLiteralLike(first) ? first.text : 'modelValue';

        return [memberOf('prop', name, `model ${name}: ${type ? flat(type, file) : 'unknown'}`)];
    }

    return [];
}

/** Props declared directly or selected from a page type. */
function propsOf(type: ts.Node, file: ts.SourceFile, declared: Declared, defaults: Set<string>, optional = false): Member[] {
    if (ts.isIntersectionTypeNode(type)) {
        return type.types.flatMap((part) => propsOf(part, file, declared, defaults, optional));
    }

    if (ts.isTypeReferenceNode(type)) {
        const name = type.typeName.getText(file);
        const args = type.typeArguments ?? [];

        if (name === 'Partial' && args[0]) {
            return propsOf(args[0], file, declared, defaults, true);
        }

        if (name === 'Pick' && args[1]) {
            return unionOf(args[1]).flatMap((key) => {
                if (!ts.isLiteralTypeNode(key) || !ts.isStringLiteralLike(key.literal)) return [];
                const prop = key.literal.text;
                return [{ name: `prop ${prop}`, signature: prop, isDemanded: !optional && !defaults.has(prop) }];
            });
        }
    }

    return propertiesOf(type, declared).map((property) => {
        const prop = propOf(property, file, defaults);
        return optional ? { ...prop, isDemanded: false, isOptional: true } : prop;
    });
}

function memberOf(group: string, name: string, signature: string): Member {
    return { name: `${group} ${name}`, signature, isDemanded: false };
}

function propOf(property: ts.TypeElement, file: ts.SourceFile, defaults: Set<string>): Member {
    const name = property.name?.getText(file) ?? '';
    const isDemanded = !property.questionToken && !defaults.has(name);

    const type = ts.isPropertySignature(property) ? property.type : undefined;
    const union = type ? unionOf(type).map((part) => flat(part, file)) : [];

    return { name: `prop ${name}`, signature: flat(property, file), isDemanded, union, isOptional: !!property.questionToken };
}

/** The types a type is a union of, itself when it is none. */
function unionOf(type: ts.TypeNode): ts.TypeNode[] {
    if (ts.isParenthesizedTypeNode(type)) {
        return unionOf(type.type);
    }

    return ts.isUnionTypeNode(type) ? type.types.flatMap(unionOf) : [type];
}

/** The names withDefaults gives a value, when the call stands inside it. */
function defaultedBy(call: ts.CallExpression, file: ts.SourceFile): Set<string> {
    const outer = call.parent;

    if (!outer || !ts.isCallExpression(outer) || outer.expression.getText(file) !== 'withDefaults') {
        return new Set();
    }

    return new Set(objectKeys(outer.arguments[1], file).map((key) => key.name));
}

/** The properties of a type literal, or of a type or interface the same file declares. */
function propertiesOf(type: ts.Node, declared: Declared): ts.TypeElement[] {
    if (ts.isTypeLiteralNode(type) || ts.isInterfaceDeclaration(type)) {
        return [...type.members];
    }

    if (ts.isIntersectionTypeNode(type)) {
        return type.types.flatMap((part) => propertiesOf(part, declared));
    }

    if (ts.isTypeReferenceNode(type)) {
        const found = declared.get(type.typeName.getText());

        if (found) {
            return propertiesOf(ts.isTypeAliasDeclaration(found) ? found.type : found, declared);
        }
    }

    return [];
}

function emitsOf(type: ts.TypeNode, file: ts.SourceFile, declared: Declared): Member[] {
    return propertiesOf(type, declared).map((emit) => {
        if (ts.isCallSignatureDeclaration(emit)) {
            const event = emit.parameters[0]?.type?.getText(file) ?? '';

            return memberOf('emit', event.slice(1, -1), flat(emit, file));
        }

        return memberOf('emit', emit.name?.getText(file) ?? '', flat(emit, file));
    });
}

function objectKeys(node: ts.Node | undefined, file: ts.SourceFile): { name: string; text: string }[] {
    if (!node || !ts.isObjectLiteralExpression(node)) {
        return [];
    }

    return node.properties.map((property) => ({ name: property.name?.getText(file) ?? '', text: flat(property, file) }));
}

function listedNames(node: ts.Node | undefined, file: ts.SourceFile): string[] {
    if (!node || !ts.isArrayLiteralExpression(node)) {
        return [];
    }

    return node.elements.map((element) => (ts.isStringLiteralLike(element) ? element.text : element.getText(file)));
}

function slotsOf(node: any, found: string[] = []): string[] {
    if (node?.type === ELEMENT && node.tag === 'slot') {
        const name = node.props.find((prop: any) => prop.type === ATTRIBUTE && prop.name === 'name');

        found.push(name?.value?.content ?? 'default');
    }

    node?.children?.forEach((child: any) => slotsOf(child, found));

    return found;
}

function exportsOf(statement: ts.Statement, file: ts.SourceFile): Member[] {
    if (ts.isExportDeclaration(statement)) {
        const clause = statement.exportClause;
        const from = statement.moduleSpecifier?.getText(file) ?? '';

        return clause && ts.isNamedExports(clause)
            ? clause.elements.map((element) => memberOf('export', element.name.text, `export ${element.name.text} from ${from}`))
            : [memberOf('export', `* ${from}`, `export * from ${from}`)];
    }

    const modifiers = ts.canHaveModifiers(statement) ? ts.getModifiers(statement) : undefined;

    if (!modifiers?.some((modifier) => modifier.kind === ts.SyntaxKind.ExportKeyword)) {
        return [];
    }

    if (ts.isVariableStatement(statement)) {
        return statement.declarationList.declarations.map((declaration) => {
            const name = declaration.name.getText(file);
            const value = declaration.initializer;
            const shown = value && (ts.isArrowFunction(value) || ts.isFunctionExpression(value))
                ? `${name}${headOf(value, file)}`
                : `const ${name}${declaration.type ? `: ${flat(declaration.type, file)}` : ''}`;

            return memberOf('export', name, shown);
        });
    }

    if (ts.isFunctionDeclaration(statement)) {
        const name = statement.name?.text ?? 'default';

        return [memberOf('export', name, `function ${name}${headOf(statement, file)}`)];
    }

    const name = (statement as ts.InterfaceDeclaration).name?.getText(file) ?? 'default';

    return [memberOf('export', name, flat(statement, file))];
}

/** The parameters and the given return type of a function, without its body. */
function headOf(node: ts.SignatureDeclaration, file: ts.SourceFile): string {
    const parameters = node.parameters.map((parameter) => flat(parameter, file)).join(', ');

    return `(${parameters})${node.type ? `: ${flat(node.type, file)}` : ''}`;
}

/** The node's code on one line, without its comments. */
function flat(node: ts.Node, file: ts.SourceFile): string {
    const printed = ts.createPrinter({ removeComments: true }).printNode(ts.EmitHint.Unspecified, node, file);

    return printed.split('\n').map((line) => line.trim()).join(' ');
}

function importsOf(file: ts.SourceFile): string[] {
    const imports: string[] = [];
    const walk = (node: ts.Node) => {
        const specifier = ts.isImportDeclaration(node) || ts.isExportDeclaration(node)
            ? node.moduleSpecifier
            : ts.isCallExpression(node) && node.expression.kind === ts.SyntaxKind.ImportKeyword ? node.arguments[0] : undefined;

        if (specifier && ts.isStringLiteralLike(specifier)) {
            imports.push(specifier.text);
        }

        ts.forEachChild(node, walk);
    };

    walk(file);

    return imports;
}
