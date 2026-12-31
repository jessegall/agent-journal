import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\FinishProjectSetupController::__invoke
* @route '/setup/finish'
*/
const FinishProjectSetupController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: FinishProjectSetupController.url(options),
    method: 'get',
})

FinishProjectSetupController.definition = {
    methods: ["get","head"],
    url: '/setup/finish',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Projects\Http\Controllers\FinishProjectSetupController::__invoke
* @route '/setup/finish'
*/
FinishProjectSetupController.url = (options?: RouteQueryOptions) => {
    return FinishProjectSetupController.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\FinishProjectSetupController::__invoke
* @route '/setup/finish'
*/
FinishProjectSetupController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: FinishProjectSetupController.url(options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Controllers\FinishProjectSetupController::__invoke
* @route '/setup/finish'
*/
FinishProjectSetupController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: FinishProjectSetupController.url(options),
    method: 'head',
})

export default FinishProjectSetupController