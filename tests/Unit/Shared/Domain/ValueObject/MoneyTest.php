<?php

namespace App\Tests\Unit\Shared\Domain\ValueObject;

use App\Shared\Domain\ValueObject\Money;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class MoneyTest extends TestCase
{
    public function testCanCreateMoneyFromFloat(): void
    {
        $money = Money::fromFloat(100.50, 'USD');

        $this->assertEquals(10050, $money->amount());
        $this->assertEquals('USD', $money->currency());
        $this->assertEquals(100.50, $money->toFloat());
    }

    public function testCanCreateZeroMoney(): void
    {
        $money = Money::zero('EUR');

        $this->assertEquals(0, $money->amount());
        $this->assertEquals('EUR', $money->currency());
    }

    public function testCannotCreateNegativeAmount(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Amount cannot be negative');

        new Money(-100, 'USD');
    }

    public function testCanAddMoneyOfSameCurrency(): void
    {
        $money1 = Money::fromFloat(100.00, 'USD');
        $money2 = Money::fromFloat(50.50, 'USD');

        $result = $money1->add($money2);

        $this->assertEquals(150.50, $result->toFloat());
        $this->assertEquals('USD', $result->currency());
    }

    public function testCannotAddMoneyOfDifferentCurrencies(): void
    {
        $money1 = Money::fromFloat(100.00, 'USD');
        $money2 = Money::fromFloat(50.00, 'EUR');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Currency mismatch');

        $money1->add($money2);
    }

    public function testCanSubtractMoneyOfSameCurrency(): void
    {
        $money1 = Money::fromFloat(100.00, 'USD');
        $money2 = Money::fromFloat(30.50, 'USD');

        $result = $money1->subtract($money2);

        $this->assertEquals(69.50, $result->toFloat());
    }

    public function testCannotSubtractMoneyOfDifferentCurrencies(): void
    {
        $money1 = Money::fromFloat(100.00, 'USD');
        $money2 = Money::fromFloat(50.00, 'EUR');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Currency mismatch');

        $money1->subtract($money2);
    }

    public function testEqualsReturnsTrueForSameAmountAndCurrency(): void
    {
        $money1 = Money::fromFloat(100.00, 'USD');
        $money2 = Money::fromFloat(100.00, 'USD');

        $this->assertTrue($money1->equals($money2));
    }

    public function testEqualsReturnsFalseForDifferentAmount(): void
    {
        $money1 = Money::fromFloat(100.00, 'USD');
        $money2 = Money::fromFloat(50.00, 'USD');

        $this->assertFalse($money1->equals($money2));
    }

    public function testEqualsReturnsFalseForDifferentCurrency(): void
    {
        $money1 = Money::fromFloat(100.00, 'USD');
        $money2 = Money::fromFloat(100.00, 'EUR');

        $this->assertFalse($money1->equals($money2));
    }

    public function testMoneyIsImmutable(): void
    {
        $money1 = Money::fromFloat(100.00, 'USD');
        $money2 = Money::fromFloat(50.00, 'USD');

        $result = $money1->add($money2);

        // Original objects should not be modified
        $this->assertEquals(100.00, $money1->toFloat());
        $this->assertEquals(50.00, $money2->toFloat());
        $this->assertEquals(150.00, $result->toFloat());
    }
}
