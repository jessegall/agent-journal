import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Demos\Http\Controllers\CheckDemoDoorController::__invoke
* @route '/demo-door/check'
*/
const CheckDemoDoorController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CheckDemoDoorController.url(options),
    method: 'post',
})

CheckDemoDoorController.definition = {
    methods: ["post"],
    url: '/demo-door/check',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Demos\Http\Controllers\CheckDemoDoorController::__invoke
* @route '/demo-door/check'
*/
CheckDemoDoorController.url = (options?: RouteQueryOptions) => {
    return CheckDemoDoorController.definition.url + queryParams(options)
}

/**
* @see \Domain\Demos\Http\Controllers\CheckDemoDoorController::__invoke
* @route '/demo-door/check'
*/
CheckDemoDoorController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CheckDemoDoorController.url(options),
    method: 'post',
})

export default CheckDemoDoorController