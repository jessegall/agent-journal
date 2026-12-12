import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\UpdateProjectLinkController::__invoke
* @see domain/Projects/src/Http/Controllers/UpdateProjectLinkController.php:33
* @route '/projects/link'
*/
const UpdateProjectLinkController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateProjectLinkController.url(options),
    method: 'post',
})

UpdateProjectLinkController.definition = {
    methods: ["post"],
    url: '/projects/link',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\UpdateProjectLinkController::__invoke
* @see domain/Projects/src/Http/Controllers/UpdateProjectLinkController.php:33
* @route '/projects/link'
*/
UpdateProjectLinkController.url = (options?: RouteQueryOptions) => {
    return UpdateProjectLinkController.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\UpdateProjectLinkController::__invoke
* @see domain/Projects/src/Http/Controllers/UpdateProjectLinkController.php:33
* @route '/projects/link'
*/
UpdateProjectLinkController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateProjectLinkController.url(options),
    method: 'post',
})

export default UpdateProjectLinkController