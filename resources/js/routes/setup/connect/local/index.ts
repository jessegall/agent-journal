import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\StartLocalProjectSetupController::__invoke
* @route '/setup/local'
*/
export const store = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/setup/local',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\StartLocalProjectSetupController::__invoke
* @route '/setup/local'
*/
store.url = (options?: RouteQueryOptions) => {
    return store.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\StartLocalProjectSetupController::__invoke
* @route '/setup/local'
*/
store.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(options),
    method: 'post',
})

/**
* @see \Domain\Projects\Http\Controllers\CancelLocalProjectSetupController::__invoke
* @route '/setup/local'
*/
export const destroy = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/setup/local',
} satisfies RouteDefinition<["delete"]>

/**
* @see \Domain\Projects\Http\Controllers\CancelLocalProjectSetupController::__invoke
* @route '/setup/local'
*/
destroy.url = (options?: RouteQueryOptions) => {
    return destroy.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\CancelLocalProjectSetupController::__invoke
* @route '/setup/local'
*/
destroy.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(options),
    method: 'delete',
})

