import { globSync } from 'node:fs';
import { resolve } from 'node:path';
import type { Plugin } from 'vite';

/**
 * Gives whoever imports a Vue file of the journal the file a package has at the same path under replaces/. The file of
 * the package itself gets the journal's own, so it can draw it inside.
 */
export function replacedFiles(root: string): Plugin {
    const replacements = new Map<string, string>();

    for (const path of globSync('vendor/*/*/replaces/**/*.vue', { cwd: root })) {
        const place = path.split('/').slice(4).join('/');

        replacements.set(resolve(root, place), resolve(root, path));
    }

    // A test run of an extension that is not installed names its folder, so its screens are the ones tested.
    const tried = process.env.JOURNAL_REPLACEMENTS_FROM;

    if (tried) {
        for (const path of globSync('replaces/**/*.vue', { cwd: tried })) {
            const place = path.split('/').slice(1).join('/');

            replacements.set(resolve(root, place), resolve(tried, path));
        }
    }

    return {
        name: 'journal-replaced-files',
        enforce: 'pre',
        async resolveId(source, importer, options) {
            if (replacements.size === 0) {
                return null;
            }

            const found = await this.resolve(source, importer, { ...options, skipSelf: true });
            const replacement = found && replacements.get(found.id);

            if (!replacement) {
                return null;
            }

            return importer?.split('?')[0] === replacement ? `${found.id}?own` : replacement;
        },
    };
}
