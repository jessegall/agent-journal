import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\CreateNewProjectController::__invoke
* @route '/projects/new'
*/
const CreateNewProjectController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateNewProjectController.url(options),
    method: 'post',
})

CreateNewProjectController.definition = {
    methods: ["post"],
    url: '/projects/new',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\CreateNewProjectController::__invoke
* @route '/projects/new'
*/
CreateNewProjectController.url = (options?: RouteQueryOptions) => {
    return CreateNewProjectController.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\CreateNewProjectController::__invoke
* @route '/projects/new'
*/
CreateNewProjectController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateNewProjectController.url(options),
    method: 'post',
})

export default CreateNewProjectController