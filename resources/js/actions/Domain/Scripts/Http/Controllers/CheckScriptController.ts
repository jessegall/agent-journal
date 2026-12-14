import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\CheckScriptController::__invoke
* @route '/scripts/{script}/check'
*/
const CheckScriptController = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CheckScriptController.url(args, options),
    method: 'post',
})

CheckScriptController.definition = {
    methods: ["post"],
    url: '/scripts/{script}/check',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\CheckScriptController::__invoke
* @route '/scripts/{script}/check'
*/
CheckScriptController.url = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return CheckScriptController.definition.url
            .replace('{script}', parsedArgs.script.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\CheckScriptController::__invoke
* @route '/scripts/{script}/check'
*/
CheckScriptController.post = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CheckScriptController.url(args, options),
    method: 'post',
})

export default CheckScriptController