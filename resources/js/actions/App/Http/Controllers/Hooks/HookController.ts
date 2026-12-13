import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Hooks\HookController::__invoke
* @see app/Http/Controllers/Hooks/HookController.php:35
* @route '/hooks/{provider}'
*/
const HookController = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: HookController.url(args, options),
    method: 'post',
})

HookController.definition = {
    methods: ["post"],
    url: '/hooks/{provider}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hooks\HookController::__invoke
* @see app/Http/Controllers/Hooks/HookController.php:35
* @route '/hooks/{provider}'
*/
HookController.url = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { provider: args }
    }

    if (Array.isArray(args)) {
        args = {
            provider: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        provider: args.provider,
    }

    return HookController.definition.url
            .replace('{provider}', parsedArgs.provider.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\HookController::__invoke
* @see app/Http/Controllers/Hooks/HookController.php:35
* @route '/hooks/{provider}'
*/
HookController.post = (args: { provider: string | number } | [provider: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: HookController.url(args, options),
    method: 'post',
})

export default HookController