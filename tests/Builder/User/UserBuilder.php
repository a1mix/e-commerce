<?php

namespace App\Tests\Builder\User;

use App\User\Domain\Entity\User;

final class UserBuilder
{
    private string $email = 'test@example.com';
    private array $roles = ['ROLE_USER'];

    public function withEmail(string $email): self
    {
        $clone = clone $this;
        $clone->email = $email;

        return $clone;
    }

    public function withRoles(array $roles): self
    {
        $clone = clone $this;
        $clone->roles = $roles;

        return $clone;
    }

    public function build(): User
    {
        $user = new User($this->email);
        $user->setRoles($this->roles);

        return $user;
    }
}
