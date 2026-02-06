<?php

namespace App\User\Application\Command;

use App\Shared\Application\Bus\CommandHandler;
use App\User\Domain\Entity\User;
use App\User\Domain\Repository\UserRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class RegisterUserCommandHandler implements CommandHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly EntityManagerInterface $em,
    ) {}

    public function __invoke(RegisterUserCommand $command): void
    {
        if (null !== $this->users->findOneByEmail($command->email)) {
            throw new \DomainException('User with this email already exists.');
        }

        $user = new User($command->email);
        $hashed = $this->passwordHasher->hashPassword($user, $command->plainPassword);
        $user->setPassword($hashed);

        $this->em->wrapInTransaction(function () use ($user): void {
            $this->users->add($user);
        });
    }
}
