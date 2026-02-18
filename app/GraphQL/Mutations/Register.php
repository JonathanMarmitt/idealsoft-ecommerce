<?php declare(strict_types=1);

namespace App\GraphQL\Mutations;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

final readonly class Register
{
    /** @param  array{name:string,email:string,password:string}  $args */
    public function __invoke(null $_, array $args): array
    {
        $user = User::query()->create([
            'name' => $args['name'],
            'email' => $args['email'],
            'password' => Hash::make($args['password']),
        ]);

        $token = $user->createToken('web')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }
}
