import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Terminals\Http\Controllers\TakeAgentLoginController::__invoke
* @route '/terminal/sessions/login'
*/
const TakeAgentLoginController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeAgentLoginController.url(options),
    method: 'post',
})

TakeAgentLoginController.definition = {
    methods: ["post"],
    url: '/terminal/sessions/login',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Terminals\Http\Controllers\TakeAgentLoginController::__invoke
* @route '/terminal/sessions/login'
*/
TakeAgentLoginController.url = (options?: RouteQueryOptions) => {
    return TakeAgentLoginController.definition.url + queryParams(options)
}

/**
* @see \Domain\Terminals\Http\Controllers\TakeAgentLoginController::__invoke
* @route '/terminal/sessions/login'
*/
TakeAgentLoginController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TakeAgentLoginController.url(options),
    method: 'post',
})

export default TakeAgentLoginController