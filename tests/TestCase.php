<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Carbon;

abstract class TestCase extends BaseTestCase
{
    /**
     * Тестови раде у обичној радној недељи школске 2026/27. године (среда, 7. октобар),
     * да резултат не зависи од тога да ли је данас распуст или викенд.
     * Тестови школског календара сами постављају календар који проверавају.
     */
    public const TODAY = '2026-10-07 10:00';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse(self::TODAY));
    }
}
