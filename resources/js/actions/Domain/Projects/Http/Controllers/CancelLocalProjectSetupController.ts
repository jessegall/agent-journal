import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\CancelLocalProjectSetupController::__invoke
* @route '/setup/local'
*/
const CancelLocalProjectSetupController = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: CancelLocalProjectSetupController.url(options),
    method: 'delete',
})

CancelLocalProjectSetupController.definition = {
    methods: ["delete"],
    url: '/setup/local',
} satisfies RouteDefinition<["delete"]>

/**
* @see \Domain\Projects\Http\Controllers\CancelLocalProjectSetupController::__invoke
* @route '/setup/local'
*/
CancelLocalProjectSetupController.url = (options?: RouteQueryOptions) => {
    return CancelLocalProjectSetupController.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\CancelLocalProjectSetupController::__invoke
* @route '/setup/local'
*/
CancelLocalProjectSetupController.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: CancelLocalProjectSetupController.url(options),
    method: 'delete',
})

export default CancelLocalProjectSetupController