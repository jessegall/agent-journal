import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Instructions\Http\Controllers\UploadUserInstructionsController::__invoke
* @route '/instructions/uploads'
*/
const UploadUserInstructionsController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UploadUserInstructionsController.url(options),
    method: 'post',
})

UploadUserInstructionsController.definition = {
    methods: ["post"],
    url: '/instructions/uploads',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Instructions\Http\Controllers\UploadUserInstructionsController::__invoke
* @route '/instructions/uploads'
*/
UploadUserInstructionsController.url = (options?: RouteQueryOptions) => {
    return UploadUserInstructionsController.definition.url + queryParams(options)
}

/**
* @see \Domain\Instructions\Http\Controllers\UploadUserInstructionsController::__invoke
* @route '/instructions/uploads'
*/
UploadUserInstructionsController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UploadUserInstructionsController.url(options),
    method: 'post',
})

export default UploadUserInstructionsController