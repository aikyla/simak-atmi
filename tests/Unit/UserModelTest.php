<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserModelTest extends TestCase
{
    public function test_user_model_maps_the_database_authentication_columns(): void
    {
        $user = (new User)->newFromBuilder([
            'id_user' => 1,
            'nama' => 'Jane Doe',
            'username' => 'jane',
            'sandi' => 'hashed-password',
            'peran' => 'Admin',
        ]);

        $this->assertSame('id_user', $user->getKeyName());
        $this->assertSame(1, $user->getAuthIdentifier());
        $this->assertSame('hashed-password', $user->getAuthPassword());
    }
}
