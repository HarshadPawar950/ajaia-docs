<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class DocumentAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $collaborator;
    private User $stranger;
    private Document $doc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['email' => 'owner@demo.test']);
        $this->collaborator = User::factory()->create(['email' => 'collab@demo.test']);
        $this->stranger = User::factory()->create(['email' => 'stranger@demo.test']);
        $this->doc = $this->owner->ownedDocuments()->create(['title' => 'Plan', 'content' => '<p>hi</p>']);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/documents')->assertRedirect('/login');
    }

    public function test_owner_can_create_rename_and_save_formatted_content(): void
    {
        $this->actingAs($this->owner)->post('/documents')->assertRedirect();
        $this->assertSame(2, $this->owner->ownedDocuments()->count());

        $this->actingAs($this->owner)
            ->putJson("/documents/{$this->doc->id}", [
                'title' => 'Renamed plan',
                'content' => '<h2>Goals</h2><p><strong>Bold</strong> <em>it</em> <u>u</u></p><ol><li data-list="bullet">one</li></ol>',
            ])
            ->assertOk()
            ->assertJsonPath('title', 'Renamed plan');

        $fresh = $this->doc->fresh();
        $this->assertSame('Renamed plan', $fresh->title);
        $this->assertStringContainsString('<h2>Goals</h2>', $fresh->content);
        $this->assertStringContainsString('<strong>Bold</strong>', $fresh->content);
        $this->assertStringContainsString('data-list="bullet"', $fresh->content);
    }

    public function test_saved_content_is_sanitised_against_xss(): void
    {
        $this->actingAs($this->owner)->putJson("/documents/{$this->doc->id}", [
            'title' => 'x',
            'content' => '<p onclick="steal()">ok</p><script>alert(1)</script><img src=x onerror=alert(1)><a href="javascript:alert(1)">link</a>',
        ])->assertOk();

        $content = $this->doc->fresh()->content;
        $this->assertStringNotContainsString('<script', $content);
        $this->assertStringNotContainsString('onclick', $content);
        $this->assertStringNotContainsString('onerror', $content);
        $this->assertStringNotContainsString('javascript:', $content);
        $this->assertStringContainsString('<p>ok</p>', $content);
    }

    public function test_title_is_required_when_saving(): void
    {
        $this->actingAs($this->owner)
            ->putJson("/documents/{$this->doc->id}", ['title' => '', 'content' => '<p>x</p>'])
            ->assertStatus(422);
    }

    public function test_stranger_cannot_view_or_edit_a_document(): void
    {
        $this->actingAs($this->stranger)->get("/documents/{$this->doc->id}")->assertForbidden();
        $this->actingAs($this->stranger)
            ->putJson("/documents/{$this->doc->id}", ['title' => 'hacked', 'content' => ''])
            ->assertForbidden();
        $this->assertSame('Plan', $this->doc->fresh()->title);
    }

    public function test_sharing_grants_access_and_lists_document_as_shared(): void
    {
        $this->actingAs($this->owner)
            ->post("/documents/{$this->doc->id}/shares", ['email' => 'collab@demo.test'])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->collaborator)->get("/documents/{$this->doc->id}")->assertOk();
        $this->actingAs($this->collaborator)
            ->get('/documents')
            ->assertOk()
            ->assertSeeInOrder(['Shared with me', 'Plan']);

        $this->actingAs($this->collaborator)
            ->putJson("/documents/{$this->doc->id}", ['title' => 'Edited by collab', 'content' => '<p>x</p>'])
            ->assertOk();
    }

    public function test_only_owner_can_manage_sharing_or_delete(): void
    {
        $this->doc->collaborators()->attach($this->collaborator->id);

        $this->actingAs($this->collaborator)
            ->post("/documents/{$this->doc->id}/shares", ['email' => 'stranger@demo.test'])
            ->assertForbidden();
        $this->actingAs($this->collaborator)->delete("/documents/{$this->doc->id}")->assertForbidden();

        $this->actingAs($this->owner)
            ->delete("/documents/{$this->doc->id}/shares/{$this->collaborator->id}")
            ->assertRedirect();
        $this->actingAs($this->collaborator)->get("/documents/{$this->doc->id}")->assertForbidden();
    }

    public function test_sharing_with_unknown_email_shows_error(): void
    {
        $this->actingAs($this->owner)
            ->from("/documents/{$this->doc->id}")
            ->post("/documents/{$this->doc->id}/shares", ['email' => 'nobody@demo.test'])
            ->assertSessionHasErrors('email');
    }

    public function test_markdown_upload_becomes_a_new_formatted_document(): void
    {
        $file = UploadedFile::fake()->createWithContent('meeting-notes.md', "# Agenda\n\n- **Budget**\n- Hiring\n\n<script>x</script>");

        $response = $this->actingAs($this->owner)->post('/documents/import', ['file' => $file]);

        $doc = Document::where('title', 'meeting notes')->firstOrFail();
        $response->assertRedirect("/documents/{$doc->id}");
        $this->assertSame($this->owner->id, $doc->owner_id);
        $this->assertStringContainsString('<h1>Agenda</h1>', $doc->content);
        $this->assertStringContainsString('<strong>Budget</strong>', $doc->content);
        $this->assertStringNotContainsString('<script', $doc->content);
    }

    public function test_unsupported_upload_type_is_rejected(): void
    {
        $file = UploadedFile::fake()->create('report.pdf', 10, 'application/pdf');

        $this->actingAs($this->owner)
            ->post('/documents/import', ['file' => $file])
            ->assertSessionHasErrors('file');
    }
}
