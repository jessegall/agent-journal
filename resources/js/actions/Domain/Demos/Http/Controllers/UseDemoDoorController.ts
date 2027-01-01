import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Demos\Http\Controllers\UseDemoDoorController::__invoke
* @route '/demo-door/used'
*/
const UseDemoDoorController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UseDemoDoorController.url(options),
    method: 'post',
})

UseDemoDoorController.definition = {
    methods: ["post"],
    url: '/demo-door/used',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Demos\Http\Controllers\UseDemoDoorController::__invoke
* @route '/demo-door/used'
*/
UseDemoDoorController.url = (options?: RouteQueryOptions) => {
    return UseDemoDoorController.definition.url + queryParams(options)
}

/**
* @see \Domain\Demos\Http\Controllers\UseDemoDoorController::__invoke
* @route '/demo-door/used'
*/
UseDemoDoorController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UseDemoDoorController.url(options),
    method: 'post',
})

export default UseDemoDoorController