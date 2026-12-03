import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Sequences\Http\Controllers\DefineSequenceController::__invoke
* @see domain/Sequences/src/Http/Controllers/DefineSequenceController.php:18
* @route '/sequences/create'
*/
const DefineSequenceController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DefineSequenceController.url(options),
    method: 'post',
})

DefineSequenceController.definition = {
    methods: ["post"],
    url: '/sequences/create',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Sequences\Http\Controllers\DefineSequenceController::__invoke
* @see domain/Sequences/src/Http/Controllers/DefineSequenceController.php:18
* @route '/sequences/create'
*/
DefineSequenceController.url = (options?: RouteQueryOptions) => {
    return DefineSequenceController.definition.url + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\DefineSequenceController::__invoke
* @see domain/Sequences/src/Http/Controllers/DefineSequenceController.php:18
* @route '/sequences/create'
*/
DefineSequenceController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DefineSequenceController.url(options),
    method: 'post',
})

/**
* @see \Domain\Sequences\Http\Controllers\DefineSequenceController::__invoke
* @see domain/Sequences/src/Http/Controllers/DefineSequenceController.php:18
* @route '/sequences/create'
*/
const DefineSequenceControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DefineSequenceController.url(options),
    method: 'post',
})

/**
* @see \Domain\Sequences\Http\Controllers\DefineSequenceController::__invoke
* @see domain/Sequences/src/Http/Controllers/DefineSequenceController.php:18
* @route '/sequences/create'
*/
DefineSequenceControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DefineSequenceController.url(options),
    method: 'post',
})

DefineSequenceController.form = DefineSequenceControllerForm

export default DefineSequenceController