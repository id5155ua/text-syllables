<?php

namespace Tests\Feature\Policies;

use App\Models\Text;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TextPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_update_and_delete_their_text(): void
    {
        $owner = User::factory()->create();
        $text = Text::factory()->for($owner)->create();

        $this->assertTrue($owner->can('view', $text));
        $this->assertTrue($owner->can('update', $text));
        $this->assertTrue($owner->can('delete', $text));
    }

    public function test_other_users_cannot_access_someone_elses_text(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $text = Text::factory()->for($owner)->create();

        $this->assertFalse($stranger->can('view', $text));
        $this->assertFalse($stranger->can('update', $text));
        $this->assertFalse($stranger->can('delete', $text));
    }
}
