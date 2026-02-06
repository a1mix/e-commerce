<?php

namespace App\User\Application\Command;

use App\Shared\Application\Bus\Command;

final class RegisterUserCommand implements Command
{
    public function __construct(
        public readonly string $email,
        public readonly string $plainPassword,
    ) {}
}
