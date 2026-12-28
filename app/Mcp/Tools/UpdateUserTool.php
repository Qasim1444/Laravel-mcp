<?php

namespace App\Mcp\Tools;

use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('update_user')]
#[Description('Update a user name, email address, or password by ID. Passwords are never returned.')]
class UpdateUserTool extends Tool
{
    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response|ResponseFactory
    {
        $id = $request->validate([
            'id' => ['required', 'integer', 'exists:users,id'],
        ])['id'];

        if (! $request->hasAny(['name', 'email', 'password'])) {
            throw ValidationException::withMessages([
                'attributes' => 'Provide at least one of name, email, or password.',
            ]);
        }

        $attributes = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'password' => ['sometimes', 'required', 'string', 'min:8'],
        ]);

        $user = User::query()->findOrFail($id);
        $user->update($attributes);

        return Response::structured([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }

    /**
     * Get the tool's input schema.
     *
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()
                ->description('The ID of the user to update.')
                ->min(1)
                ->required(),
            'name' => $schema->string()
                ->description('The replacement user name.'),
            'email' => $schema->string()
                ->description('The replacement email address; it must be unique.'),
            'password' => $schema->string()
                ->description('The replacement password; minimum 8 characters. It will be hashed and never returned.'),
        ];
    }
}
