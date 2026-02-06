<?php

namespace App\Shared\Application\Bus;

interface CommandBusInterface
{
    public function dispatch(Command $command): void;
}
