import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\CreateProjectController::__invoke
* @see domain/Projects/src/Http/Controllers/CreateProjectController.php:34
* @route '/projects'
*/
const CreateProjectController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateProjectController.url(options),
    method: 'post',
})

CreateProjectController.definition = {
    methods: ["post"],
    url: '/projects',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectController::__invoke
* @see domain/Projects/src/Http/Controllers/CreateProjectController.php:34
* @route '/projects'
*/
CreateProjectController.url = (options?: RouteQueryOptions) => {
    return CreateProjectController.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectController::__invoke
* @see domain/Projects/src/Http/Controllers/CreateProjectController.php:34
* @route '/projects'
*/
CreateProjectController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateProjectController.url(options),
    method: 'post',
})

export default CreateProjectController