import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Scripts\Http\Controllers\CheckScriptController::__invoke
* @route '/scripts/check'
*/
const CheckScriptController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CheckScriptController.url(options),
    method: 'post',
})

CheckScriptController.definition = {
    methods: ["post"],
    url: '/scripts/check',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Scripts\Http\Controllers\CheckScriptController::__invoke
* @route '/scripts/check'
*/
CheckScriptController.url = (options?: RouteQueryOptions) => {
    return CheckScriptController.definition.url + queryParams(options)
}

/**
* @see \Domain\Scripts\Http\Controllers\CheckScriptController::__invoke
* @route '/scripts/check'
*/
CheckScriptController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CheckScriptController.url(options),
    method: 'post',
})

export default CheckScriptController