import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\FormatScriptController::__invoke
* @route '/scripts/{script}/format'
*/
const FormatScriptController = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: FormatScriptController.url(args, options),
    method: 'post',
})

FormatScriptController.definition = {
    methods: ["post"],
    url: '/scripts/{script}/format',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\FormatScriptController::__invoke
* @route '/scripts/{script}/format'
*/
FormatScriptController.url = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return FormatScriptController.definition.url
            .replace('{script}', parsedArgs.script.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\FormatScriptController::__invoke
* @route '/scripts/{script}/format'
*/
FormatScriptController.post = (args: { script: string | number } | [script: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: FormatScriptController.url(args, options),
    method: 'post',
})

export default FormatScriptController