import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\RepeatScriptTestRunController::__invoke
* @see domain/Scripts/src/Http/Controllers/RepeatScriptTestRunController.php:34
* @route '/scripts/{script}/test-runs'
*/
export const store = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/scripts/{script}/test-runs',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\RepeatScriptTestRunController::__invoke
* @see domain/Scripts/src/Http/Controllers/RepeatScriptTestRunController.php:34
* @route '/scripts/{script}/test-runs'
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
* @see \Domain\Scripts\Http\Controllers\RepeatScriptTestRunController::__invoke
* @see domain/Scripts/src/Http/Controllers/RepeatScriptTestRunController.php:34
* @route '/scripts/{script}/test-runs'
*/
store.post = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

const testRuns = {
    store: Object.assign(store, store),
}

export default testRuns