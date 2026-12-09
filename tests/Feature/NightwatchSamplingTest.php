<?php

namespace Tests\Feature;

use Laravel\Nightwatch\Facades\Nightwatch;
use Tests\TestCase;

/**
 * Nightwatch\Core is final, so the facade cannot be mocked. Hooks are off in
 * tests (NIGHTWATCH_ENABLED=false), so the sampling flag set here survives the
 * request unless application code changes it.
 */
class NightwatchSamplingTest extends TestCase
{
    public function test_the_health_route_is_not_sampled(): void
    {
        Nightwatch::sample(rate: 1.0);

        $this->get('/up')->assertOk();

        $this->assertFalse(Nightwatch::sampling());
    }

    public function test_other_routes_keep_the_sampling_decision(): void
    {
        Nightwatch::sample(rate: 1.0);

        $this->get('/login')->assertOk();

        $this->assertTrue(Nightwatch::sampling());
    }
}
