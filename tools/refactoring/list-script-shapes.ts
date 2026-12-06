import ts from 'typescript';
import { readFrontendSources, scriptsOf } from './frontendSources.ts';

const MIN_STATEMENTS = 3;
const MIN_NODES = 30;

type ScriptShape = { line: number; shape: string };

await readFrontendSources((path, source) =>
    scriptsOf(path, source).flatMap(({ script, offset }) => shapesIn(script, offset)),
);

function shapesIn(script: ts.SourceFile, offset: number): ScriptShape[] {
    const shapes: ScriptShape[] = [];
    const visit = (node: ts.Node) => {
        if (ts.isSourceFile(node) || ts.isBlock(node)) {
            const statements = node.statements.filter(isExecutable);
            const first = statements[0];

            if (statements.length >= MIN_STATEMENTS && first) {
                const shape = shapeOf(statements);

                if (shape !== '') {
                    const { line } = script.getLineAndCharacterOfPosition(first.getStart(script));
                    shapes.push({ line: line + 1 + offset, shape });
                }
            }
        }

        ts.forEachChild(node, visit);
    };

    visit(script);

    return shapes;
}

function isExecutable(statement: ts.Statement): boolean {
    return !ts.isImportDeclaration(statement)
        && !ts.isImportEqualsDeclaration(statement)
        && !ts.isTypeAliasDeclaration(statement)
        && !ts.isInterfaceDeclaration(statement)
        && !ts.isExportDeclaration(statement);
}

function shapeOf(statements: readonly ts.Statement[]): string {
    const tokens: (number | string)[] = [];
    const visit = (node: ts.Node) => {
        tokens.push(node.kind);

        if (ts.isStringLiteralLike(node) || ts.isNumericLiteral(node) || ts.isRegularExpressionLiteral(node)) {
            tokens.push(node.text);
        }

        ts.forEachChild(node, visit);
        tokens.push(')');
    };

    statements.forEach(visit);

    return tokens.length >= MIN_NODES * 2 ? JSON.stringify(tokens) : '';
}
