import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Documents\Http\Controllers\CreateDocumentController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateDocumentController.php:28
* @route '/documents'
*/
const CreateDocumentController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateDocumentController.url(options),
    method: 'post',
})

CreateDocumentController.definition = {
    methods: ["post"],
    url: '/documents',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Documents\Http\Controllers\CreateDocumentController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateDocumentController.php:28
* @route '/documents'
*/
CreateDocumentController.url = (options?: RouteQueryOptions) => {
    return CreateDocumentController.definition.url + queryParams(options)
}

/**
* @see \Domain\Documents\Http\Controllers\CreateDocumentController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateDocumentController.php:28
* @route '/documents'
*/
CreateDocumentController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateDocumentController.url(options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\CreateDocumentController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateDocumentController.php:28
* @route '/documents'
*/
const CreateDocumentControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateDocumentController.url(options),
    method: 'post',
})

/**
* @see \Domain\Documents\Http\Controllers\CreateDocumentController::__invoke
* @see domain/Documents/src/Http/Controllers/CreateDocumentController.php:28
* @route '/documents'
*/
CreateDocumentControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateDocumentController.url(options),
    method: 'post',
})

CreateDocumentController.form = CreateDocumentControllerForm

export default CreateDocumentController