import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
import journal from './journal'
import stacks from './stacks'
/**
* @see \App\Http\Controllers\Hooks\HookController::__invoke
* @see app/Http/Controllers/Hooks/HookController.php:21
* @route '/hooks/{driver}'
*/
export const reply = (args: { driver: string | number } | [driver: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reply.url(args, options),
    method: 'post',
})

reply.definition = {
    methods: ["post"],
    url: '/hooks/{driver}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hooks\HookController::__invoke
* @see app/Http/Controllers/Hooks/HookController.php:21
* @route '/hooks/{driver}'
*/
reply.url = (args: { driver: string | number } | [driver: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { driver: args }
    }

    if (Array.isArray(args)) {
        args = {
            driver: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        driver: args.driver,
    }

    return reply.definition.url
            .replace('{driver}', parsedArgs.driver.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\HookController::__invoke
* @see app/Http/Controllers/Hooks/HookController.php:21
* @route '/hooks/{driver}'
*/
reply.post = (args: { driver: string | number } | [driver: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: reply.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\HookController::__invoke
* @see app/Http/Controllers/Hooks/HookController.php:21
* @route '/hooks/{driver}'
*/
const replyForm = (args: { driver: string | number } | [driver: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reply.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\HookController::__invoke
* @see app/Http/Controllers/Hooks/HookController.php:21
* @route '/hooks/{driver}'
*/
replyForm.post = (args: { driver: string | number } | [driver: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: reply.url(args, options),
    method: 'post',
})

reply.form = replyForm

const hooks = {
    journal: Object.assign(journal, journal),
    reply: Object.assign(reply, reply),
    stacks: Object.assign(stacks, stacks),
}

export default hooks