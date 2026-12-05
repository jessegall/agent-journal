import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Problems\Http\Controllers\RequestProblemHelpController::__invoke
* @see domain/Problems/src/Http/Controllers/RequestProblemHelpController.php:20
* @route '/problems/help'
*/
const RequestProblemHelpController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestProblemHelpController.url(options),
    method: 'post',
})

RequestProblemHelpController.definition = {
    methods: ["post"],
    url: '/problems/help',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Problems\Http\Controllers\RequestProblemHelpController::__invoke
* @see domain/Problems/src/Http/Controllers/RequestProblemHelpController.php:20
* @route '/problems/help'
*/
RequestProblemHelpController.url = (options?: RouteQueryOptions) => {
    return RequestProblemHelpController.definition.url + queryParams(options)
}

/**
* @see \Domain\Problems\Http\Controllers\RequestProblemHelpController::__invoke
* @see domain/Problems/src/Http/Controllers/RequestProblemHelpController.php:20
* @route '/problems/help'
*/
RequestProblemHelpController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestProblemHelpController.url(options),
    method: 'post',
})

/**
* @see \Domain\Problems\Http\Controllers\RequestProblemHelpController::__invoke
* @see domain/Problems/src/Http/Controllers/RequestProblemHelpController.php:20
* @route '/problems/help'
*/
const RequestProblemHelpControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RequestProblemHelpController.url(options),
    method: 'post',
})

/**
* @see \Domain\Problems\Http\Controllers\RequestProblemHelpController::__invoke
* @see domain/Problems/src/Http/Controllers/RequestProblemHelpController.php:20
* @route '/problems/help'
*/
RequestProblemHelpControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RequestProblemHelpController.url(options),
    method: 'post',
})

RequestProblemHelpController.form = RequestProblemHelpControllerForm

export default RequestProblemHelpController