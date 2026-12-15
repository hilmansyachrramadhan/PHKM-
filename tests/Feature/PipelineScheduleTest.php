<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

class PipelineScheduleTest extends TestCase
{
    public function test_data_pipeline_run_is_scheduled_daily(): void
    {
        $events = collect(app(Schedule::class)->events());

        $event = $events->first(
            fn ($e) => str_contains((string) $e->command, 'data:pipeline-run')
        );

        $this->assertNotNull($event);
        $this->assertSame('0 2 * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
    }
}
