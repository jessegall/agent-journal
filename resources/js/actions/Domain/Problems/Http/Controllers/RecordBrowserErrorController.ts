import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Problems\Http\Controllers\RecordBrowserErrorController::__invoke
* @see domain/Problems/src/Http/Controllers/RecordBrowserErrorController.php:20
* @route '/problems/browser-errors'
*/
const RecordBrowserErrorController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RecordBrowserErrorController.url(options),
    method: 'post',
})

RecordBrowserErrorController.definition = {
    methods: ["post"],
    url: '/problems/browser-errors',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Problems\Http\Controllers\RecordBrowserErrorController::__invoke
* @see domain/Problems/src/Http/Controllers/RecordBrowserErrorController.php:20
* @route '/problems/browser-errors'
*/
RecordBrowserErrorController.url = (options?: RouteQueryOptions) => {
    return RecordBrowserErrorController.definition.url + queryParams(options)
}

/**
* @see \Domain\Problems\Http\Controllers\RecordBrowserErrorController::__invoke
* @see domain/Problems/src/Http/Controllers/RecordBrowserErrorController.php:20
* @route '/problems/browser-errors'
*/
RecordBrowserErrorController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RecordBrowserErrorController.url(options),
    method: 'post',
})

/**
* @see \Domain\Problems\Http\Controllers\RecordBrowserErrorController::__invoke
* @see domain/Problems/src/Http/Controllers/RecordBrowserErrorController.php:20
* @route '/problems/browser-errors'
*/
const RecordBrowserErrorControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RecordBrowserErrorController.url(options),
    method: 'post',
})

/**
* @see \Domain\Problems\Http\Controllers\RecordBrowserErrorController::__invoke
* @see domain/Problems/src/Http/Controllers/RecordBrowserErrorController.php:20
* @route '/problems/browser-errors'
*/
RecordBrowserErrorControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RecordBrowserErrorController.url(options),
    method: 'post',
})

RecordBrowserErrorController.form = RecordBrowserErrorControllerForm

export default RecordBrowserErrorController