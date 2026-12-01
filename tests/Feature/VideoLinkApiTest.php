<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Enums\Role;
use App\Models\Project;
use App\Models\User;
use App\Models\VideoLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesProjectData;
use Tests\TestCase;

class VideoLinkApiTest extends TestCase
{
    use RefreshDatabase;
    use CreatesProjectData;

    private function validLink(array $override = []): array
    {
        return array_merge([
            'title' => 'Draft 1',
            'platform' => 'youtube',
            'url' => 'https://youtu.be/abc123',
        ], $override);
    }

    private function makeLink(Project $project, User $by, int $version = 1): VideoLink
    {
        $link = new VideoLink([
            'title' => "Draft {$version}",
            'platform' => 'youtube',
            'url' => 'https://youtu.be/abc123',
            'version' => $version,
        ]);
        $link->project_id = $project->id;
        $link->created_by = $by->id;
        $link->save();

        return $link;
    }

    public function test_pemilik_dapat_menambah_link_dan_versi_naik_otomatis(): void
    {
        $pm = $this->makeUser(Role::ProjectManager);
        $project = $this->makeProject($pm);
        Sanctum::actingAs($pm);

        $this->postJson("/api/projects/{$project->id}/video-links", $this->validLink())
            ->assertCreated()
            ->assertJsonPath('data.version', 1)
            ->assertJsonPath('data.platform', 'youtube')
            ->assertJsonPath('data.platform_label', 'YouTube');

        $this->postJson("/api/projects/{$project->id}/video-links", $this->validLink(['title' => 'Draft 2']))
            ->assertCreated()
            ->assertJsonPath('data.version', 2);

        $this->assertDatabaseHas('video_links', [
            'project_id' => $project->id,
            'created_by' => $pm->id,
            'version' => 2,
        ]);
    }

    public function test_url_yang_tidak_cocok_dengan_platform_ditolak(): void
    {
        $pm = $this->makeUser(Role::ProjectManager);
        $project = $this->makeProject($pm);
        Sanctum::actingAs($pm);

        foreach (['https://contoh.com/video', 'http://youtu.be/abc123', 'https://youtube.com.palsu.com/x'] as $url) {
            $this->postJson("/api/projects/{$project->id}/video-links", $this->validLink(['url' => $url]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('url');
        }
    }

    public function test_platform_lain_diterima_kalau_domainnya_cocok(): void
    {
        $pm = $this->makeUser(Role::ProjectManager);
        $project = $this->makeProject($pm);
        Sanctum::actingAs($pm);

        $this->postJson("/api/projects/{$project->id}/video-links", $this->validLink([
            'platform' => 'instagram',
            'url' => 'https://www.instagram.com/reel/abc123/',
        ]))->assertCreated()->assertJsonPath('data.platform_label', 'Instagram');

        $this->postJson("/api/projects/{$project->id}/video-links", $this->validLink([
            'platform' => 'drive',
            'url' => 'https://drive.google.com/file/d/abc123/view',
        ]))->assertCreated();
    }

    public function test_link_instagram_ditolak_kalau_platform_dipilih_youtube(): void
    {
        $pm = $this->makeUser(Role::ProjectManager);
        $project = $this->makeProject($pm);
        Sanctum::actingAs($pm);

        $this->postJson("/api/projects/{$project->id}/video-links", $this->validLink([
            'platform' => 'youtube',
            'url' => 'https://www.instagram.com/reel/abc123/',
        ]))->assertUnprocessable()->assertJsonValidationErrors('url');
    }

    public function test_platform_lainnya_menerima_domain_apa_saja_asal_https(): void
    {
        $pm = $this->makeUser(Role::ProjectManager);
        $project = $this->makeProject($pm);
        Sanctum::actingAs($pm);

        $this->postJson("/api/projects/{$project->id}/video-links", $this->validLink([
            'platform' => 'lainnya',
            'url' => 'https://vimeo.com/12345',
        ]))->assertCreated();

        $this->postJson("/api/projects/{$project->id}/video-links", $this->validLink([
            'platform' => 'lainnya',
            'url' => 'http://vimeo.com/12345',
        ]))->assertUnprocessable()->assertJsonValidationErrors('url');
    }

    public function test_platform_tidak_dikenal_ditolak(): void
    {
        $pm = $this->makeUser(Role::ProjectManager);
        $project = $this->makeProject($pm);
        Sanctum::actingAs($pm);

        $this->postJson("/api/projects/{$project->id}/video-links", $this->validLink(['platform' => 'friendster']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('platform');
    }

    public function test_judul_platform_dan_url_wajib_diisi(): void
    {
        $pm = $this->makeUser(Role::ProjectManager);
        $project = $this->makeProject($pm);
        Sanctum::actingAs($pm);

        $this->postJson("/api/projects/{$project->id}/video-links", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'platform', 'url']);
    }

    public function test_pm_lain_tidak_bisa_menambah_link(): void
    {
        $owner = $this->makeUser(Role::ProjectManager);
        $project = $this->makeProject($owner);
        Sanctum::actingAs($this->makeUser(Role::ProjectManager));

        $this->postJson("/api/projects/{$project->id}/video-links", $this->validLink())
            ->assertForbidden();
    }

    public function test_proyek_yang_sedang_diajukan_tidak_bisa_ditambah_link(): void
    {
        $pm = $this->makeUser(Role::ProjectManager);
        $project = $this->makeProject($pm, ProjectStatus::Submitted);
        Sanctum::actingAs($pm);

        $this->postJson("/api/projects/{$project->id}/video-links", $this->validLink())
            ->assertForbidden();
    }

    public function test_proyek_revisi_bisa_ditambah_link_dan_versi_berlanjut(): void
    {
        $pm = $this->makeUser(Role::ProjectManager);
        $project = $this->makeProject($pm, ProjectStatus::Revision);
        $this->makeLink($project, $pm, 1);
        Sanctum::actingAs($pm);

        $this->postJson("/api/projects/{$project->id}/video-links", $this->validLink(['title' => 'Draft 2']))
            ->assertCreated()
            ->assertJsonPath('data.version', 2);
    }

    public function test_tester_hanya_melihat_link_proyek_yang_diajukan(): void
    {
        $pm = $this->makeUser(Role::ProjectManager);
        $submitted = $this->makeProject($pm, ProjectStatus::Submitted);
        $draft = $this->makeProject($pm);
        $this->makeLink($submitted, $pm);
        $this->makeLink($draft, $pm);
        Sanctum::actingAs($this->makeUser(Role::Tester));

        $this->getJson("/api/projects/{$submitted->id}/video-links")
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->getJson("/api/projects/{$draft->id}/video-links")->assertForbidden();
    }

    public function test_tester_tidak_bisa_menambah_atau_menghapus_link(): void
    {
        $pm = $this->makeUser(Role::ProjectManager);
        $project = $this->makeProject($pm, ProjectStatus::Submitted);
        $link = $this->makeLink($project, $pm);
        Sanctum::actingAs($this->makeUser(Role::Tester));

        $this->postJson("/api/projects/{$project->id}/video-links", $this->validLink())->assertForbidden();
        $this->deleteJson("/api/video-links/{$link->id}")->assertForbidden();
    }

    public function test_hapus_lunak_dan_nomor_versi_tidak_dipakai_ulang(): void
    {
        $pm = $this->makeUser(Role::ProjectManager);
        $project = $this->makeProject($pm);
        $this->makeLink($project, $pm, 1);
        $second = $this->makeLink($project, $pm, 2);
        Sanctum::actingAs($pm);

        $this->deleteJson("/api/video-links/{$second->id}")->assertNoContent();
        $this->assertSoftDeleted('video_links', ['id' => $second->id]);

        $this->postJson("/api/projects/{$project->id}/video-links", $this->validLink())
            ->assertCreated()
            ->assertJsonPath('data.version', 3);
    }

    public function test_pm_lain_tidak_bisa_menghapus_link(): void
    {
        $owner = $this->makeUser(Role::ProjectManager);
        $link = $this->makeLink($this->makeProject($owner), $owner);
        Sanctum::actingAs($this->makeUser(Role::ProjectManager));

        $this->deleteJson("/api/video-links/{$link->id}")->assertForbidden();
    }
}