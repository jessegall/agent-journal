import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Sharing\CreateShareController::__invoke
* @see app/Http/Controllers/Sharing/CreateShareController.php:19
* @route '/sharing/{reference}/shares'
*/
const CreateShareController = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateShareController.url(args, options),
    method: 'post',
})

CreateShareController.definition = {
    methods: ["post"],
    url: '/sharing/{reference}/shares',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Sharing\CreateShareController::__invoke
* @see app/Http/Controllers/Sharing/CreateShareController.php:19
* @route '/sharing/{reference}/shares'
*/
CreateShareController.url = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { reference: args }
    }

    if (Array.isArray(args)) {
        args = {
            reference: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        reference: args.reference,
    }

    return CreateShareController.definition.url
            .replace('{reference}', parsedArgs.reference.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Sharing\CreateShareController::__invoke
* @see app/Http/Controllers/Sharing/CreateShareController.php:19
* @route '/sharing/{reference}/shares'
*/
CreateShareController.post = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateShareController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\CreateShareController::__invoke
* @see app/Http/Controllers/Sharing/CreateShareController.php:19
* @route '/sharing/{reference}/shares'
*/
const CreateShareControllerForm = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateShareController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Sharing\CreateShareController::__invoke
* @see app/Http/Controllers/Sharing/CreateShareController.php:19
* @route '/sharing/{reference}/shares'
*/
CreateShareControllerForm.post = (args: { reference: string | number } | [reference: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateShareController.url(args, options),
    method: 'post',
})

CreateShareController.form = CreateShareControllerForm

export default CreateShareController