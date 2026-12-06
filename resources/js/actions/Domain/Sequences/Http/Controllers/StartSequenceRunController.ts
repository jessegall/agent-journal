import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Sequences\Http\Controllers\StartSequenceRunController::__invoke
* @see domain/Sequences/src/Http/Controllers/StartSequenceRunController.php:17
* @route '/sequences/{sequence}/runs'
*/
const StartSequenceRunController = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartSequenceRunController.url(args, options),
    method: 'post',
})

StartSequenceRunController.definition = {
    methods: ["post"],
    url: '/sequences/{sequence}/runs',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Sequences\Http\Controllers\StartSequenceRunController::__invoke
* @see domain/Sequences/src/Http/Controllers/StartSequenceRunController.php:17
* @route '/sequences/{sequence}/runs'
*/
StartSequenceRunController.url = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return StartSequenceRunController.definition.url
            .replace('{sequence}', parsedArgs.sequence.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\StartSequenceRunController::__invoke
* @see domain/Sequences/src/Http/Controllers/StartSequenceRunController.php:17
* @route '/sequences/{sequence}/runs'
*/
StartSequenceRunController.post = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StartSequenceRunController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Sequences\Http\Controllers\StartSequenceRunController::__invoke
* @see domain/Sequences/src/Http/Controllers/StartSequenceRunController.php:17
* @route '/sequences/{sequence}/runs'
*/
const StartSequenceRunControllerForm = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartSequenceRunController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Sequences\Http\Controllers\StartSequenceRunController::__invoke
* @see domain/Sequences/src/Http/Controllers/StartSequenceRunController.php:17
* @route '/sequences/{sequence}/runs'
*/
StartSequenceRunControllerForm.post = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StartSequenceRunController.url(args, options),
    method: 'post',
})

StartSequenceRunController.form = StartSequenceRunControllerForm

export default StartSequenceRunController