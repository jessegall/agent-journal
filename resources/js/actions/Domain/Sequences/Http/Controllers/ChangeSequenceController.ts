import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Sequences\Http\Controllers\ChangeSequenceController::__invoke
* @see domain/Sequences/src/Http/Controllers/ChangeSequenceController.php:18
* @route '/sequences/{sequence}'
*/
const ChangeSequenceController = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: ChangeSequenceController.url(args, options),
    method: 'patch',
})

ChangeSequenceController.definition = {
    methods: ["patch"],
    url: '/sequences/{sequence}',
} satisfies RouteDefinition<["patch"]>

/**
* @see \Domain\Sequences\Http\Controllers\ChangeSequenceController::__invoke
* @see domain/Sequences/src/Http/Controllers/ChangeSequenceController.php:18
* @route '/sequences/{sequence}'
*/
ChangeSequenceController.url = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { sequence: args }
    }

    if (Array.isArray(args)) {
        args = {
            sequence: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        sequence: args.sequence,
    }

    return ChangeSequenceController.definition.url
            .replace('{sequence}', parsedArgs.sequence.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\ChangeSequenceController::__invoke
* @see domain/Sequences/src/Http/Controllers/ChangeSequenceController.php:18
* @route '/sequences/{sequence}'
*/
ChangeSequenceController.patch = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: ChangeSequenceController.url(args, options),
    method: 'patch',
})

/**
* @see \Domain\Sequences\Http\Controllers\ChangeSequenceController::__invoke
* @see domain/Sequences/src/Http/Controllers/ChangeSequenceController.php:18
* @route '/sequences/{sequence}'
*/
const ChangeSequenceControllerForm = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChangeSequenceController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

/**
* @see \Domain\Sequences\Http\Controllers\ChangeSequenceController::__invoke
* @see domain/Sequences/src/Http/Controllers/ChangeSequenceController.php:18
* @route '/sequences/{sequence}'
*/
ChangeSequenceControllerForm.patch = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChangeSequenceController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'PATCH',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'post',
})

ChangeSequenceController.form = ChangeSequenceControllerForm

export default ChangeSequenceController