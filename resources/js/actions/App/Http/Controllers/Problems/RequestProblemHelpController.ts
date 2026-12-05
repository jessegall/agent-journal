import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Problems\RequestProblemHelpController::__invoke
* @see Http/Controllers/Problems/RequestProblemHelpController.php:20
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
* @see \App\Http\Controllers\Problems\RequestProblemHelpController::__invoke
* @see Http/Controllers/Problems/RequestProblemHelpController.php:20
* @route '/problems/help'
*/
RequestProblemHelpController.url = (options?: RouteQueryOptions) => {
    return RequestProblemHelpController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Problems\RequestProblemHelpController::__invoke
* @see Http/Controllers/Problems/RequestProblemHelpController.php:20
* @route '/problems/help'
*/
RequestProblemHelpController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RequestProblemHelpController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Problems\RequestProblemHelpController::__invoke
* @see Http/Controllers/Problems/RequestProblemHelpController.php:20
* @route '/problems/help'
*/
const RequestProblemHelpControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RequestProblemHelpController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Problems\RequestProblemHelpController::__invoke
* @see Http/Controllers/Problems/RequestProblemHelpController.php:20
* @route '/problems/help'
*/
RequestProblemHelpControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RequestProblemHelpController.url(options),
    method: 'post',
})

RequestProblemHelpController.form = RequestProblemHelpControllerForm

export default RequestProblemHelpController