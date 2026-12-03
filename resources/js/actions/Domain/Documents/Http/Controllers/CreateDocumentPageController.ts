import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Documents\Http\Controllers\CreateDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateDocumentPageController.php:19
* @route '/documents/docs'
*/
const CreateDocumentPageController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateDocumentPageController.url(options),
    method: 'post',
})

CreateDocumentPageController.definition = {
    methods: ["post"],
    url: '/documents/docs',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\CreateDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateDocumentPageController.php:19
* @route '/documents/docs'
*/
CreateDocumentPageController.url = (options?: RouteQueryOptions) => {
    return CreateDocumentPageController.definition.url + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\CreateDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateDocumentPageController.php:19
* @route '/documents/docs'
*/
CreateDocumentPageController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateDocumentPageController.url(options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\CreateDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateDocumentPageController.php:19
* @route '/documents/docs'
*/
const CreateDocumentPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateDocumentPageController.url(options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\CreateDocumentPageController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateDocumentPageController.php:19
* @route '/documents/docs'
*/
CreateDocumentPageControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateDocumentPageController.url(options),
    method: 'post',
})

CreateDocumentPageController.form = CreateDocumentPageControllerForm

export default CreateDocumentPageController