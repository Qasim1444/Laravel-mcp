<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Sign in') }} - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-gray-50 text-gray-900 dark:bg-gray-900 dark:text-gray-100">
    <main class="flex min-h-screen items-center justify-center p-4">
        <section class="w-full max-w-md rounded-lg bg-white p-8 shadow dark:bg-gray-800">
            <div class="flex flex-col gap-2">
                <h1 class="text-2xl font-semibold">{{ __('Sign in') }}</h1>
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    {{ __('Sign in with an administrator account to authorize MCP access.') }}
                </p>
            </div>

            <form method="POST" action="{{ route('login.store') }}" class="mt-6 flex flex-col gap-4">
                @csrf

                <div class="flex flex-col gap-1">
                    <label for="email" class="block text-sm font-medium">{{ __('Email') }}</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        autocomplete="username"
                        required
                        autofocus
                        class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white"
                    >
                </div>

                <div class="flex flex-col gap-1">
                    <label for="password" class="block text-sm font-medium">{{ __('Password') }}</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        required
                        class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-gray-600 dark:bg-gray-900 dark:text-white"
                    >
                    @error('password')
                        <p role="alert" class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                @error('email')
                    <p role="alert" class="text-sm text-red-600">{{ $message }}</p>
                @enderror

                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="remember" value="1" class="rounded border-gray-300">
                    {{ __('Remember me') }}
                </label>

                <button
                    type="submit"
                    class="w-full rounded-md bg-blue-600 px-4 py-2 font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2"
                >
                    {{ __('Sign in') }}
                </button>
            </form>
        </section>
    </main>
</body>
</html>
