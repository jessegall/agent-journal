import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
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

export default CreateDocumentController