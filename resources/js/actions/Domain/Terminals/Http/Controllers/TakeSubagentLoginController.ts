import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\TakeSubagentLoginController::__invoke
* @route '/terminal/sessions/login'
*/
const TakeSubagentLoginController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeSubagentLoginController.url(options),
    method: 'post',
})

TakeSubagentLoginController.definition = {
    methods: ["post"],
    url: '/terminal/sessions/login',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\TakeSubagentLoginController::__invoke
* @route '/terminal/sessions/login'
*/
TakeSubagentLoginController.url = (options?: RouteQueryOptions) => {
    return TakeSubagentLoginController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\TakeSubagentLoginController::__invoke
* @route '/terminal/sessions/login'
*/
TakeSubagentLoginController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeSubagentLoginController.url(options),
    method: 'post',
})

export default TakeSubagentLoginController