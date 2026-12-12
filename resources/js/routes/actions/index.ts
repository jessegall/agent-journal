import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults, validateParameters } from './../../wayfinder'
/**
* @see \App\Http\Controllers\RunReaderActionController::__invoke
* @see Http/Controllers/RunReaderActionController.php:39
* @route '/actions/{command}/{target?}'
*/
export const run = (args: { command: string | number, target?: string | number } | [command: string | number, target: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: run.url(args, options),
    method: 'post',
})

run.definition = {
    methods: ["post"],
    url: '/actions/{command}/{target?}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\RunReaderActionController::__invoke
* @see Http/Controllers/RunReaderActionController.php:39
* @route '/actions/{command}/{target?}'
*/
run.url = (args: { command: string | number, target?: string | number } | [command: string | number, target: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            command: args[0],
            target: args[1],
        }
    }

    args = applyUrlDefaults(args)

    validateParameters(args, [
        "target",
    ])

    const parsedArgs = {
        command: args.command,
        target: args.target,
    }

    return run.definition.url
            .replace('{command}', parsedArgs.command.toString())
            .replace('{target?}', parsedArgs.target?.toString() ?? '')
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RunReaderActionController::__invoke
* @see Http/Controllers/RunReaderActionController.php:39
* @route '/actions/{command}/{target?}'
*/
run.post = (args: { command: string | number, target?: string | number } | [command: string | number, target: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: run.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RunReaderActionController::__invoke
* @see Http/Controllers/RunReaderActionController.php:39
* @route '/actions/{command}/{target?}'
*/
const runForm = (args: { command: string | number, target?: string | number } | [command: string | number, target: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: run.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\RunReaderActionController::__invoke
* @see Http/Controllers/RunReaderActionController.php:39
* @route '/actions/{command}/{target?}'
*/
runForm.post = (args: { command: string | number, target?: string | number } | [command: string | number, target: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: run.url(args, options),
    method: 'post',
})

run.form = runForm

const actions = {
    run: Object.assign(run, run),
}

export default actions