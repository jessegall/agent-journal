import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../wayfinder'
/**
* @see \Domain\Automation\Http\Controllers\AskForAutomationController::__invoke
* @route '/automation-wishes'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/automation-wishes',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Automation\Http\Controllers\AskForAutomationController::__invoke
* @route '/automation-wishes'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \Domain\Automation\Http\Controllers\AskForAutomationController::__invoke
* @route '/automation-wishes'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

const automation_wishes = {
    store: Object.assign(store, store),
}

export default automation_wishes