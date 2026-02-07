<?php

namespace App\Tests\Unit\Order\Domain\ValueObject;

use App\Order\Domain\ValueObject\OrderLine;
use App\Order\Domain\ValueObject\OrderLineCollection;
use App\Shared\Domain\ValueObject\Money;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class OrderLineCollectionTest extends TestCase
{
    public function testTotalAmountReturnsZeroForEmptyCollection(): void
    {
        $collection = new OrderLineCollection();

        $total = $collection->totalAmount();

        $this->assertTrue($total->equals(Money::zero('USD')));
    }

    public function testTotalAmountCalculatesCorrectlyForSingleLine(): void
    {
        $line = new OrderLine(
            1,
            2,
            Money::fromFloat(100.00, 'USD')
        );

        $collection = new OrderLineCollection($line);

        $total = $collection->totalAmount();

        $this->assertEquals(200.00, $total->toFloat());
        $this->assertEquals('USD', $total->currency());
    }

    public function testTotalAmountCalculatesCorrectlyForMultipleLines(): void
    {
        $line1 = new OrderLine(1, 2, Money::fromFloat(100.00, 'USD'));
        $line2 = new OrderLine(2, 3, Money::fromFloat(50.00, 'USD'));
        $line3 = new OrderLine(3, 1, Money::fromFloat(25.00, 'USD'));

        $collection = new OrderLineCollection($line1, $line2, $line3);

        $total = $collection->totalAmount();

        // 2 * 100 + 3 * 50 + 1 * 25 = 200 + 150 + 25 = 375
        $this->assertEquals(375.00, $total->toFloat());
    }

    public function testAllReturnsAllLines(): void
    {
        $line1 = new OrderLine(1, 1, Money::fromFloat(100.00, 'USD'));
        $line2 = new OrderLine(2, 1, Money::fromFloat(50.00, 'USD'));

        $collection = new OrderLineCollection($line1, $line2);

        $all = $collection->all();

        $this->assertCount(2, $all);
        $this->assertSame($line1, $all[0]);
        $this->assertSame($line2, $all[1]);
    }
}
