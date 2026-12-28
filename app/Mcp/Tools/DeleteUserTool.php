<?php

namespace App\Mcp\Tools;

use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('delete_user')]
#[Description('Permanently delete a user by ID.')]
#[IsDestructive]
class DeleteUserTool extends Tool
{
    /**
     * Handle the tool request.
     */
    public function handle(Request $request): Response|ResponseFactory
    {
        $attributes = $request->validate([
            'id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $user = User::query()->findOrFail($attributes['id']);
        $user->delete();

        return Response::structured([
            'id' => $user->id,
            'deleted' => true,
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
                ->description('The ID of the user to permanently delete.')
                ->min(1)
                ->required(),
        ];
    }
}
