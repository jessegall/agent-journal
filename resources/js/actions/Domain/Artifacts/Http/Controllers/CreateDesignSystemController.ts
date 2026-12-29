import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Artifacts\Http\Controllers\CreateDesignSystemController::__invoke
* @route '/artifacts/design-systems'
*/
const CreateDesignSystemController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateDesignSystemController.url(options),
    method: 'post',
})

CreateDesignSystemController.definition = {
    methods: ["post"],
    url: '/artifacts/design-systems',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Artifacts\Http\Controllers\CreateDesignSystemController::__invoke
* @route '/artifacts/design-systems'
*/
CreateDesignSystemController.url = (options?: RouteQueryOptions) => {
    return CreateDesignSystemController.definition.url + queryParams(options)
}

/**
* @see \Domain\Artifacts\Http\Controllers\CreateDesignSystemController::__invoke
* @route '/artifacts/design-systems'
*/
CreateDesignSystemController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateDesignSystemController.url(options),
    method: 'post',
})

export default CreateDesignSystemController