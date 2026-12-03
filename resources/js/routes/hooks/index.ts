import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
import journal from './journal'
import stacks from './stacks'
/**
* @see \App\Http\Controllers\Hooks\HookController::__invoke
* @see app/Http/Controllers/Hooks/HookController.php:46
* @route '/hooks/{driver}'
*/
export const answer = (args: { driver: string | number } | [driver: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: answer.url(args, options),
    method: 'post',
})

answer.definition = {
    methods: ["post"],
    url: '/hooks/{driver}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Hooks\HookController::__invoke
* @see app/Http/Controllers/Hooks/HookController.php:46
* @route '/hooks/{driver}'
*/
answer.url = (args: { driver: string | number } | [driver: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return answer.definition.url
            .replace('{driver}', parsedArgs.driver.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Hooks\HookController::__invoke
* @see app/Http/Controllers/Hooks/HookController.php:46
* @route '/hooks/{driver}'
*/
answer.post = (args: { driver: string | number } | [driver: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: answer.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\HookController::__invoke
* @see app/Http/Controllers/Hooks/HookController.php:46
* @route '/hooks/{driver}'
*/
const answerForm = (args: { driver: string | number } | [driver: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: answer.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Hooks\HookController::__invoke
* @see app/Http/Controllers/Hooks/HookController.php:46
* @route '/hooks/{driver}'
*/
answerForm.post = (args: { driver: string | number } | [driver: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: answer.url(args, options),
    method: 'post',
})

answer.form = answerForm

const hooks = {
    journal: Object.assign(journal, journal),
    answer: Object.assign(answer, answer),
    stacks: Object.assign(stacks, stacks),
}

export default hooks