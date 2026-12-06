import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setups\ChooseSetupActionController::__invoke
* @see app/Http/Controllers/Setups/ChooseSetupActionController.php:20
* @route '/setups/{run}/choices/{choice}'
*/
const ChooseSetupActionController = (args: { run: string | number, choice: string | number } | [run: string | number, choice: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChooseSetupActionController.url(args, options),
    method: 'post',
})

ChooseSetupActionController.definition = {
    methods: ["post"],
    url: '/setups/{run}/choices/{choice}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setups\ChooseSetupActionController::__invoke
* @see app/Http/Controllers/Setups/ChooseSetupActionController.php:20
* @route '/setups/{run}/choices/{choice}'
*/
ChooseSetupActionController.url = (args: { run: string | number, choice: string | number } | [run: string | number, choice: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            run: args[0],
            choice: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
        choice: args.choice,
    }

    return ChooseSetupActionController.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace('{choice}', parsedArgs.choice.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\ChooseSetupActionController::__invoke
* @see app/Http/Controllers/Setups/ChooseSetupActionController.php:20
* @route '/setups/{run}/choices/{choice}'
*/
ChooseSetupActionController.post = (args: { run: string | number, choice: string | number } | [run: string | number, choice: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChooseSetupActionController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\ChooseSetupActionController::__invoke
* @see app/Http/Controllers/Setups/ChooseSetupActionController.php:20
* @route '/setups/{run}/choices/{choice}'
*/
const ChooseSetupActionControllerForm = (args: { run: string | number, choice: string | number } | [run: string | number, choice: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChooseSetupActionController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\ChooseSetupActionController::__invoke
* @see app/Http/Controllers/Setups/ChooseSetupActionController.php:20
* @route '/setups/{run}/choices/{choice}'
*/
ChooseSetupActionControllerForm.post = (args: { run: string | number, choice: string | number } | [run: string | number, choice: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChooseSetupActionController.url(args, options),
    method: 'post',
})

ChooseSetupActionController.form = ChooseSetupActionControllerForm

export default ChooseSetupActionController