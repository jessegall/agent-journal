import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Documents\Http\Controllers\CreateReportPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateReportPageController.php:19
* @route '/documents/reports'
*/
const CreateReportPageController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateReportPageController.url(options),
    method: 'post',
})

CreateReportPageController.definition = {
    methods: ["post"],
    url: '/documents/reports',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\CreateReportPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateReportPageController.php:19
* @route '/documents/reports'
*/
CreateReportPageController.url = (options?: RouteQueryOptions) => {
    return CreateReportPageController.definition.url + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\CreateReportPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateReportPageController.php:19
* @route '/documents/reports'
*/
CreateReportPageController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateReportPageController.url(options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\CreateReportPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateReportPageController.php:19
* @route '/documents/reports'
*/
const CreateReportPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateReportPageController.url(options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\CreateReportPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateReportPageController.php:19
* @route '/documents/reports'
*/
CreateReportPageControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateReportPageController.url(options),
    method: 'post',
})

CreateReportPageController.form = CreateReportPageControllerForm

export default CreateReportPageController