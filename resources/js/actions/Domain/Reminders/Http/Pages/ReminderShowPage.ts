import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Reminders\Http\Pages\ReminderShowPage::__invoke
* @see domain/Reminders/src/Http/Pages/ReminderShowPage.php:30
* @route '/reminders/{reminder}'
*/
const ReminderShowPage = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ReminderShowPage.url(args, options),
    method: 'get',
})

ReminderShowPage.definition = {
    methods: ["get","head"],
    url: '/reminders/{reminder}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Reminders\Http\Pages\ReminderShowPage::__invoke
* @see domain/Reminders/src/Http/Pages/ReminderShowPage.php:30
* @route '/reminders/{reminder}'
*/
ReminderShowPage.url = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { reminder: args }
    }

    if (Array.isArray(args)) {
        args = {
            reminder: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        reminder: args.reminder,
    }

    return ReminderShowPage.definition.url
            .replace('{reminder}', parsedArgs.reminder.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Reminders\Http\Pages\ReminderShowPage::__invoke
* @see domain/Reminders/src/Http/Pages/ReminderShowPage.php:30
* @route '/reminders/{reminder}'
*/
ReminderShowPage.get = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ReminderShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Reminders\Http\Pages\ReminderShowPage::__invoke
* @see domain/Reminders/src/Http/Pages/ReminderShowPage.php:30
* @route '/reminders/{reminder}'
*/
ReminderShowPage.head = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ReminderShowPage.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Reminders\Http\Pages\ReminderShowPage::__invoke
* @see domain/Reminders/src/Http/Pages/ReminderShowPage.php:30
* @route '/reminders/{reminder}'
*/
const ReminderShowPageForm = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ReminderShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Reminders\Http\Pages\ReminderShowPage::__invoke
* @see domain/Reminders/src/Http/Pages/ReminderShowPage.php:30
* @route '/reminders/{reminder}'
*/
ReminderShowPageForm.get = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ReminderShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Reminders\Http\Pages\ReminderShowPage::__invoke
* @see domain/Reminders/src/Http/Pages/ReminderShowPage.php:30
* @route '/reminders/{reminder}'
*/
ReminderShowPageForm.head = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ReminderShowPage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ReminderShowPage.form = ReminderShowPageForm

export default ReminderShowPage