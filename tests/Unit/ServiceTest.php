<?php

namespace Tests\Unit;

use App\Models\Service;
use PHPUnit\Framework\TestCase;

class ServiceTest extends TestCase
{
    public function test_duration_and_price_are_cast_to_integer(): void
    {
        $service = new Service([
            'duration_minutes' => '45',
            'price' => '55000',
        ]);

        $this->assertSame(45, $service->duration_minutes);
        $this->assertSame(55000, $service->price);
    }
}
