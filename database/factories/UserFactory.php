<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class UserFactory extends Factory
{

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'sandi' => static::$password ??= Hash::make('password'),
            'peran' => fake()->randomElement(['Admin', 'Staff Finance', 'Kepala Bagian']),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => ['peran' => 'Admin']);
    }

    public function staffFinance(): static
    {
        return $this->state(fn (array $attributes) => ['peran' => 'Staff Finance']);
    }

    public function kepalaBagian(): static
    {
        return $this->state(fn (array $attributes) => ['peran' => 'Kepala Bagian']);
    }
}
