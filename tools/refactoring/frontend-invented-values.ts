import { readFileSync } from 'node:fs';
import { parse } from '@vue/compiler-sfc';
import ts from 'typescript';

type Finding = { line: number; fault: string };

const input = await Array.fromAsync(process.stdin.setEncoding('utf8'));
const paths: string[] = JSON.parse(input.join(''));
const findings = Object.fromEntries(paths.map((path) => [path, scanFile(path, readFileSync(path, 'utf8'))]));
process.stdout.write(JSON.stringify(findings));

function scanFile(path: string, source: string): Finding[] {
    if (!path.endsWith('.vue')) {
        return scanScript(path, source, 0);
    }

    const { descriptor } = parse(source, { filename: path });
    return [descriptor.script, descriptor.scriptSetup].flatMap((script) =>
        script === null ? [] : scanScript(path, script.content, script.loc.start.line - 1),
    );
}

function scanScript(path: string, code: string, offset: number): Finding[] {
    const source = ts.createSourceFile(path.endsWith('.vue') ? `${path}.ts` : path, code, ts.ScriptTarget.Latest, true);
    const generated = new Set(source.statements.flatMap(generatedNames));
    const serverValues = new Set<string>();
    const found: Finding[] = [];

    function visit(node: ts.Node): void {
        if (ts.isVariableDeclaration(node) && node.initializer && fromServer(node.initializer, serverValues)) {
            for (const name of namesOf(node.name)) serverValues.add(name);
        }

        const fault = inventedValue(node, generated, serverValues);
        if (fault !== undefined) {
            found.push({ line: source.getLineAndCharacterOfPosition(node.getStart(source)).line + 1 + offset, fault });
        }

        ts.forEachChild(node, visit);
    }

    visit(source);
    return found;
}

function generatedNames(node: ts.Statement): string[] {
    if (!ts.isImportDeclaration(node) || !ts.isStringLiteral(node.moduleSpecifier)) return [];

    const path = node.moduleSpecifier.text;
    const named = node.importClause?.namedBindings;
    if ((!path.includes('generated/types/') && !path.endsWith('/CoreTypes')) || !named || !ts.isNamedImports(named)) {
        return [];
    }

    return named.elements.map((element) => element.name.text);
}

function namesOf(name: ts.BindingName): string[] {
    if (ts.isIdentifier(name)) return [name.text];

    return name.elements.flatMap((element) => ts.isBindingElement(element) ? namesOf(element.name) : []);
}

function inventedValue(node: ts.Node, generated: Set<string>, serverValues: Set<string>): string | undefined {
    if (ts.isBinaryExpression(node) && node.operatorToken.kind === ts.SyntaxKind.QuestionQuestionToken
        && fromServer(node.left, serverValues) && isEmptyLiteral(node.right)) {
        return 'an empty literal invents a value for server or dataset input';
    }

    if (ts.isVariableDeclaration(node) && node.initializer && buildsGeneratedValue(node.initializer, node.type, generated)) {
        return 'an object literal invents a generated server value';
    }

    if (ts.isAsExpression(node) || ts.isSatisfiesExpression(node)) {
        if (buildsGeneratedValue(node.expression, node.type, generated)) {
            return 'an object literal invents a generated server value';
        }

        if (ts.isAsExpression(node) && fromServer(node.expression, serverValues)
            && (isGenericType(node.type) || isUnknownCast(node.expression))) {
            return 'a cast invents the type of server data';
        }
    }

    return undefined;
}

function fromServer(node: ts.Expression, known: Set<string>): boolean {
    if (ts.isIdentifier(node)) return known.has(node.text);
    if (ts.isPropertyAccessExpression(node)) {
        return node.name.text === 'props' || node.name.text === 'dataset' || fromServer(node.expression, known);
    }
    if (ts.isElementAccessExpression(node) || ts.isAsExpression(node) || ts.isParenthesizedExpression(node)) {
        return fromServer(node.expression, known);
    }
    return false;
}

function isEmptyLiteral(node: ts.Expression): boolean {
    return (ts.isStringLiteralLike(node) && node.text === '')
        || (ts.isNumericLiteral(node) && node.text === '0')
        || (ts.isObjectLiteralExpression(node) && node.properties.length === 0)
        || (ts.isArrayLiteralExpression(node) && node.elements.length === 0);
}

function buildsGeneratedValue(node: ts.Expression, type: ts.TypeNode | undefined, generated: Set<string>): boolean {
    if (ts.isArrayLiteralExpression(node) && type && ts.isArrayTypeNode(type)) {
        return node.elements.some((value) => buildsGeneratedValue(value, type.elementType, generated));
    }
    return ts.isObjectLiteralExpression(node) && !!type && ts.isTypeReferenceNode(type)
        && generated.has(type.typeName.getText());
}

function isGenericType(type: ts.TypeNode): boolean {
    if (!ts.isTypeReferenceNode(type) || !ts.isIdentifier(type.typeName)) return false;

    const name = type.typeName.text;
    let parent: ts.Node | undefined = type.parent;
    while (parent !== undefined) {
        if (ts.isFunctionLike(parent) && parent.typeParameters?.some((parameter) => parameter.name.text === name)) {
            return true;
        }
        parent = parent.parent;
    }
    return false;
}

function isUnknownCast(expression: ts.Expression): boolean {
    const node = ts.isParenthesizedExpression(expression) ? expression.expression : expression;
    return ts.isAsExpression(node) && node.type.kind === ts.SyntaxKind.UnknownKeyword;
}
