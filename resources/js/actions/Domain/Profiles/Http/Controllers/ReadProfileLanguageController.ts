import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\ReadProfileLanguageController::__invoke
* @see domain/Profiles/src/Http/Controllers/ReadProfileLanguageController.php:16
* @route '/profiles/language'
*/
const ReadProfileLanguageController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReadProfileLanguageController.url(options),
    method: 'post',
})

ReadProfileLanguageController.definition = {
    methods: ["post"],
    url: '/profiles/language',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\ReadProfileLanguageController::__invoke
* @see domain/Profiles/src/Http/Controllers/ReadProfileLanguageController.php:16
* @route '/profiles/language'
*/
ReadProfileLanguageController.url = (options?: RouteQueryOptions) => {
    return ReadProfileLanguageController.definition.url + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\ReadProfileLanguageController::__invoke
* @see domain/Profiles/src/Http/Controllers/ReadProfileLanguageController.php:16
* @route '/profiles/language'
*/
ReadProfileLanguageController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ReadProfileLanguageController.url(options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\ReadProfileLanguageController::__invoke
* @see domain/Profiles/src/Http/Controllers/ReadProfileLanguageController.php:16
* @route '/profiles/language'
*/
const ReadProfileLanguageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReadProfileLanguageController.url(options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\ReadProfileLanguageController::__invoke
* @see domain/Profiles/src/Http/Controllers/ReadProfileLanguageController.php:16
* @route '/profiles/language'
*/
ReadProfileLanguageControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ReadProfileLanguageController.url(options),
    method: 'post',
})

ReadProfileLanguageController.form = ReadProfileLanguageControllerForm

export default ReadProfileLanguageController