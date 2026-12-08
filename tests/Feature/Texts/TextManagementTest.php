<?php

namespace Tests\Feature\Texts;

use App\Domain\Syllabifier\Language;
use App\Models\Text;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class TextManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('texts.index'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_only_their_own_texts(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();

        Text::factory()->for($owner)->create(['title' => 'Owner text']);
        Text::factory()->for($stranger)->create(['title' => 'Stranger text']);

        $this->actingAs($owner)
            ->get(route('texts.index'))
            ->assertOk()
            ->assertSee('Owner text')
            ->assertDontSee('Stranger text');
    }

    public function test_a_text_can_be_created_and_is_automatically_syllabified(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test('pages::texts.create')
            ->set('title', 'Practice 1')
            ->set('language', Language::Ukrainian->value)
            ->set('source', 'Мама мила раму.')
            ->call('save')
            ->assertHasNoErrors();

        $text = $user->texts()->first();

        $this->assertNotNull($text);
        $this->assertSame('Practice 1', $text->title);
        $this->assertSame(Language::Ukrainian, $text->language);
        $this->assertIsArray($text->auto_syllabified);
        $this->assertArrayHasKey('tokens', $text->auto_syllabified);

        // The first word ("Мама") must come back syllabified.
        $firstWord = collect($text->auto_syllabified['tokens'])
            ->firstWhere('type', 'word');

        $this->assertSame(['Ма', 'ма'], $firstWord['syllables']);
    }

    public function test_creating_a_text_requires_either_a_pasted_source_or_a_file(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test('pages::texts.create')
            ->set('title', 'Empty')
            ->set('language', Language::Ukrainian->value)
            ->set('source', '')
            ->call('save')
            ->assertHasErrors('source');
    }

    public function test_a_user_cannot_view_someone_elses_text(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $text = Text::factory()->for($owner)->create();

        $this->actingAs($stranger)
            ->get(route('texts.show', $text))
            ->assertForbidden();
    }

    public function test_manual_overrides_are_saved_only_when_they_differ_from_auto(): void
    {
        $user = User::factory()->create();
        $text = Text::factory()->for($user)->create([
            'language' => Language::Ukrainian,
            'auto_syllabified' => [
                'tokens' => [
                    ['type' => 'word', 'text' => 'казка', 'syllables' => ['каз', 'ка']],
                ],
            ],
        ]);

        $this->actingAs($user);

        // Saving the same split as auto should not produce overrides.
        Livewire::test('pages::texts.edit', ['text' => $text])
            ->call('save', [0 => ['каз', 'ка']])
            ->assertHasNoErrors();

        $this->assertNull($text->fresh()->manual_overrides);

        // A different split should be persisted as an override.
        Livewire::test('pages::texts.edit', ['text' => $text])
            ->call('save', [0 => ['ка', 'зка']])
            ->assertHasNoErrors();

        $this->assertSame(
            [0 => ['ка', 'зка']],
            $text->fresh()->manual_overrides,
        );
    }

    public function test_reset_to_auto_clears_manual_overrides(): void
    {
        $user = User::factory()->create();
        $text = Text::factory()->for($user)->create([
            'manual_overrides' => [0 => ['ка', 'зка']],
        ]);

        $this->actingAs($user);

        Livewire::test('pages::texts.edit', ['text' => $text])
            ->call('resetToAuto');

        $this->assertNull($text->fresh()->manual_overrides);
    }

    public function test_a_user_can_delete_their_text(): void
    {
        $user = User::factory()->create();
        $text = Text::factory()->for($user)->create();

        $this->actingAs($user);

        Livewire::test('pages::texts.index')
            ->call('delete', $text->id);

        $this->assertDatabaseMissing('texts', ['id' => $text->id]);
    }

    public function test_owner_can_open_the_show_page_for_their_text(): void
    {
        $user = User::factory()->create();
        $text = Text::factory()->for($user)->create([
            'title' => 'Reading lesson 5',
            'language' => Language::Ukrainian,
            'auto_syllabified' => [
                'tokens' => [
                    ['type' => 'word', 'text' => 'Мама', 'syllables' => ['Ма', 'ма']],
                    ['type' => 'other', 'text' => '.'],
                ],
            ],
        ]);

        $this->actingAs($user)
            ->get(route('texts.show', $text))
            ->assertOk()
            ->assertSee('Reading lesson 5');
    }

    public function test_owner_can_open_the_edit_page_for_their_text(): void
    {
        $user = User::factory()->create();
        $text = Text::factory()->for($user)->create([
            'title' => 'Manual splits',
            'auto_syllabified' => [
                'tokens' => [
                    ['type' => 'word', 'text' => 'мама', 'syllables' => ['ма', 'ма']],
                ],
            ],
        ]);

        $this->actingAs($user)
            ->get(route('texts.edit', $text))
            ->assertOk()
            ->assertSee('Manual splits');
    }

    public function test_a_stranger_cannot_open_the_edit_page(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $text = Text::factory()->for($owner)->create();

        $this->actingAs($stranger)
            ->get(route('texts.edit', $text))
            ->assertForbidden();
    }

    public function test_english_texts_are_syllabified_through_the_english_driver(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test('pages::texts.create')
            ->set('title', 'English practice')
            ->set('language', Language::English->value)
            ->set('source', 'The computer is wonderful.')
            ->call('save')
            ->assertHasNoErrors();

        $text = $user->texts()->first();

        $this->assertNotNull($text);
        $this->assertSame(Language::English, $text->language);

        $words = collect($text->auto_syllabified['tokens'])
            ->where('type', 'word')
            ->values();

        // "computer" must come back as multiple syllables; the engine
        // chooses the exact split (we don't pin it here).
        $computer = $words->firstWhere('text', 'computer');
        $this->assertNotNull($computer);
        $this->assertGreaterThan(1, count($computer['syllables']));
        $this->assertSame('computer', implode('', $computer['syllables']));
    }

    public function test_a_text_can_be_created_from_an_uploaded_txt_file(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $file = UploadedFile::fake()->createWithContent(
            'lesson.txt',
            'Мама мила раму.'
        );

        Livewire::test('pages::texts.create')
            ->set('title', 'Uploaded lesson')
            ->set('language', Language::Ukrainian->value)
            ->set('file', $file)
            ->call('save')
            ->assertHasNoErrors();

        $text = $user->texts()->first();

        $this->assertNotNull($text);
        $this->assertSame('Uploaded lesson', $text->title);
        $this->assertSame('Мама мила раму.', $text->source);
    }

    public function test_title_is_required_when_creating_a_text(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test('pages::texts.create')
            ->set('title', '')
            ->set('language', Language::Ukrainian->value)
            ->set('source', 'Мама.')
            ->call('save')
            ->assertHasErrors(['title' => 'required']);
    }

    public function test_source_longer_than_30000_chars_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test('pages::texts.create')
            ->set('title', 'Too long')
            ->set('language', Language::English->value)
            ->set('source', str_repeat('a', 30_001))
            ->call('save')
            ->assertHasErrors(['source' => 'max']);
    }

    public function test_users_cannot_delete_someone_elses_text_via_livewire(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $text = Text::factory()->for($owner)->create();

        $this->actingAs($stranger);

        // The index component scopes the query to the current user, so an
        // attempt to call `delete()` with another user's id raises 404.
        $this->expectException(ModelNotFoundException::class);

        Livewire::test('pages::texts.index')->call('delete', $text->id);

        $this->assertDatabaseHas('texts', ['id' => $text->id]);
    }
}
