import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\ClearScriptStoreController::__invoke
* @route '/scripts/{script}/store/clear'
*/
const ClearScriptStoreController = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ClearScriptStoreController.url(args, options),
    method: 'post',
})

ClearScriptStoreController.definition = {
    methods: ["post"],
    url: '/scripts/{script}/store/clear',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\ClearScriptStoreController::__invoke
* @route '/scripts/{script}/store/clear'
*/
ClearScriptStoreController.url = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ClearScriptStoreController.definition.url
            .replace('{script}', parsedArgs.script.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\ClearScriptStoreController::__invoke
* @route '/scripts/{script}/store/clear'
*/
ClearScriptStoreController.post = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ClearScriptStoreController.url(args, options),
    method: 'post',
})

export default ClearScriptStoreController