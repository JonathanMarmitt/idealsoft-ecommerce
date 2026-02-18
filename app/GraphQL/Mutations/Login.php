<?php declare(strict_types=1);

namespace App\GraphQL\Mutations;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use GraphQL\Error\Error;

final readonly class Login
{
    /** @param  array{email:string,password:string}  $args */
    public function __invoke(null $_, array $args): array
    {
        $user = User::query()->where('email', $args['email'])->first();

        if ($user === null || !Hash::check($args['password'], $user->password)) {
            throw new Error('Invalid credentials. Please check your email and password and try again.');
        }

        $token = $user->createToken('web')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }
}
