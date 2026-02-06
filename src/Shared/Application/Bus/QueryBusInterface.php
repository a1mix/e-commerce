<?php

namespace App\Shared\Application\Bus;

interface QueryBusInterface
{
    /**
     * @template T
     */
    public function ask(Query $query): mixed;
}
