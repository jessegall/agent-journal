import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Reminders\Http\Pages\RemindersIndexPage::__invoke
* @see domain/Reminders/src/Http/Pages/RemindersIndexPage.php:30
* @route '/reminders'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/reminders',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Reminders\Http\Pages\RemindersIndexPage::__invoke
* @see domain/Reminders/src/Http/Pages/RemindersIndexPage.php:30
* @route '/reminders'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Reminders\Http\Pages\RemindersIndexPage::__invoke
* @see domain/Reminders/src/Http/Pages/RemindersIndexPage.php:30
* @route '/reminders'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Reminders\Http\Pages\RemindersIndexPage::__invoke
* @see domain/Reminders/src/Http/Pages/RemindersIndexPage.php:30
* @route '/reminders'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Reminders\Http\Pages\RemindersIndexPage::__invoke
* @see domain/Reminders/src/Http/Pages/RemindersIndexPage.php:30
* @route '/reminders'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Reminders\Http\Pages\RemindersIndexPage::__invoke
* @see domain/Reminders/src/Http/Pages/RemindersIndexPage.php:30
* @route '/reminders'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Reminders\Http\Pages\RemindersIndexPage::__invoke
* @see domain/Reminders/src/Http/Pages/RemindersIndexPage.php:30
* @route '/reminders'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \Domain\Reminders\Http\Pages\ReminderShowPage::__invoke
* @see domain/Reminders/src/Http/Pages/ReminderShowPage.php:30
* @route '/reminders/{reminder}'
*/
export const show = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/reminders/{reminder}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Reminders\Http\Pages\ReminderShowPage::__invoke
* @see domain/Reminders/src/Http/Pages/ReminderShowPage.php:30
* @route '/reminders/{reminder}'
*/
show.url = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return show.definition.url
            .replace('{reminder}', parsedArgs.reminder.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Reminders\Http\Pages\ReminderShowPage::__invoke
* @see domain/Reminders/src/Http/Pages/ReminderShowPage.php:30
* @route '/reminders/{reminder}'
*/
show.get = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Reminders\Http\Pages\ReminderShowPage::__invoke
* @see domain/Reminders/src/Http/Pages/ReminderShowPage.php:30
* @route '/reminders/{reminder}'
*/
show.head = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Reminders\Http\Pages\ReminderShowPage::__invoke
* @see domain/Reminders/src/Http/Pages/ReminderShowPage.php:30
* @route '/reminders/{reminder}'
*/
const showForm = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Reminders\Http\Pages\ReminderShowPage::__invoke
* @see domain/Reminders/src/Http/Pages/ReminderShowPage.php:30
* @route '/reminders/{reminder}'
*/
showForm.get = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Reminders\Http\Pages\ReminderShowPage::__invoke
* @see domain/Reminders/src/Http/Pages/ReminderShowPage.php:30
* @route '/reminders/{reminder}'
*/
showForm.head = (args: { reminder: string | number } | [reminder: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

const reminders = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
}

export default reminders