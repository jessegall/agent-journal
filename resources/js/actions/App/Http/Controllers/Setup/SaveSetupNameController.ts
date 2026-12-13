import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\SaveSetupNameController::__invoke
* @see app/Http/Controllers/Setup/SaveSetupNameController.php:19
* @route '/setup/name'
*/
const SaveSetupNameController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveSetupNameController.url(options),
    method: 'post',
})

SaveSetupNameController.definition = {
    methods: ["post"],
    url: '/setup/name',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setup\SaveSetupNameController::__invoke
* @see app/Http/Controllers/Setup/SaveSetupNameController.php:19
* @route '/setup/name'
*/
SaveSetupNameController.url = (options?: RouteQueryOptions) => {
    return SaveSetupNameController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\SaveSetupNameController::__invoke
* @see app/Http/Controllers/Setup/SaveSetupNameController.php:19
* @route '/setup/name'
*/
SaveSetupNameController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SaveSetupNameController.url(options),
    method: 'post',
})

export default SaveSetupNameController