import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Controllers\CreateProjectTransferController::__invoke
* @route '/projects/transfers'
*/
const CreateProjectTransferController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateProjectTransferController.url(options),
    method: 'post',
})

CreateProjectTransferController.definition = {
    methods: ["post"],
    url: '/projects/transfers',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectTransferController::__invoke
* @route '/projects/transfers'
*/
CreateProjectTransferController.url = (options?: RouteQueryOptions) => {
    return CreateProjectTransferController.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Controllers\CreateProjectTransferController::__invoke
* @route '/projects/transfers'
*/
CreateProjectTransferController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateProjectTransferController.url(options),
    method: 'post',
})

export default CreateProjectTransferController