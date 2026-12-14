import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\ScriptCompilationController::__invoke
* @route '/scripts/compile'
*/
const ScriptCompilationController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ScriptCompilationController.url(options),
    method: 'post',
})

ScriptCompilationController.definition = {
    methods: ["post"],
    url: '/scripts/compile',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\ScriptCompilationController::__invoke
* @route '/scripts/compile'
*/
ScriptCompilationController.url = (options?: RouteQueryOptions) => {
    return ScriptCompilationController.definition.url + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\ScriptCompilationController::__invoke
* @route '/scripts/compile'
*/
ScriptCompilationController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ScriptCompilationController.url(options),
    method: 'post',
})

export default ScriptCompilationController