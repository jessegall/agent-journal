import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Problems\Http\Controllers\RecordBrowserErrorsController::__invoke
* @see domain/Problems/src/Http/Controllers/RecordBrowserErrorsController.php:20
* @route '/problems/browser-errors'
*/
const RecordBrowserErrorsController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RecordBrowserErrorsController.url(options),
    method: 'post',
})

RecordBrowserErrorsController.definition = {
    methods: ["post"],
    url: '/problems/browser-errors',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Problems\Http\Controllers\RecordBrowserErrorsController::__invoke
* @see domain/Problems/src/Http/Controllers/RecordBrowserErrorsController.php:20
* @route '/problems/browser-errors'
*/
RecordBrowserErrorsController.url = (options?: RouteQueryOptions) => {
    return RecordBrowserErrorsController.definition.url + queryParams(options)
}

/**
* @see \Domain\Problems\Http\Controllers\RecordBrowserErrorsController::__invoke
* @see domain/Problems/src/Http/Controllers/RecordBrowserErrorsController.php:20
* @route '/problems/browser-errors'
*/
RecordBrowserErrorsController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RecordBrowserErrorsController.url(options),
    method: 'post',
})

/**
* @see \Domain\Problems\Http\Controllers\RecordBrowserErrorsController::__invoke
* @see domain/Problems/src/Http/Controllers/RecordBrowserErrorsController.php:20
* @route '/problems/browser-errors'
*/
const RecordBrowserErrorsControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RecordBrowserErrorsController.url(options),
    method: 'post',
})

/**
* @see \Domain\Problems\Http\Controllers\RecordBrowserErrorsController::__invoke
* @see domain/Problems/src/Http/Controllers/RecordBrowserErrorsController.php:20
* @route '/problems/browser-errors'
*/
RecordBrowserErrorsControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RecordBrowserErrorsController.url(options),
    method: 'post',
})

RecordBrowserErrorsController.form = RecordBrowserErrorsControllerForm

export default RecordBrowserErrorsController