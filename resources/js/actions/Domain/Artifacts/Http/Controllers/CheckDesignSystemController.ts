import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\CheckDesignSystemController::__invoke
* @route '/artifacts/design-systems/check'
*/
const CheckDesignSystemController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CheckDesignSystemController.url(options),
    method: 'post',
})

CheckDesignSystemController.definition = {
    methods: ["post"],
    url: '/artifacts/design-systems/check',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Artifacts\Http\Controllers\CheckDesignSystemController::__invoke
* @route '/artifacts/design-systems/check'
*/
CheckDesignSystemController.url = (options?: RouteQueryOptions) => {
    return CheckDesignSystemController.definition.url + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\CheckDesignSystemController::__invoke
* @route '/artifacts/design-systems/check'
*/
CheckDesignSystemController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CheckDesignSystemController.url(options),
    method: 'post',
})

export default CheckDesignSystemController