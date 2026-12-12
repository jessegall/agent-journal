import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\CreateScriptRevisionController::__invoke
* @see domain/Scripts/src/Http/Controllers/CreateScriptRevisionController.php:35
* @route '/scripts/{script}/revisions'
*/
export const store = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/scripts/{script}/revisions',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\CreateScriptRevisionController::__invoke
* @see domain/Scripts/src/Http/Controllers/CreateScriptRevisionController.php:35
* @route '/scripts/{script}/revisions'
*/
store.url = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { script: args }
    }

    if (Array.isArray(args)) {
        args = {
            script: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        script: args.script,
    }

    return store.definition.url
            .replace('{script}', parsedArgs.script.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\CreateScriptRevisionController::__invoke
* @see domain/Scripts/src/Http/Controllers/CreateScriptRevisionController.php:35
* @route '/scripts/{script}/revisions'
*/
store.post = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

const revisions = {
    store: Object.assign(store, store),
}

export default revisions