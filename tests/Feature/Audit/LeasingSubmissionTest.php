<?php

namespace Tests\Feature\Audit;

use App\Models\LeasingSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LomsFixtures;
use Tests\TestCase;

class LeasingSubmissionTest extends TestCase
{
    use LomsFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedSetting();
    }

    public function test_submit_to_leasing_happy_path(): void
    {
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales, ['status' => 'ready_to_submit']);
        $l = $this->makeLeasing();
        $this->actingAs($sales)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $l->id, 'notes' => 'cepat'])
            ->assertSessionHasNoErrors();
        $s = $o->leasingSubmissions()->first();
        $this->assertSame('submitted', $s->status);
        $this->assertNotNull($s->submitted_at);
        $this->assertSame(1, $o->timelines()->count());
    }

    public function test_same_leasing_cannot_be_submitted_twice_but_multiple_leasings_allowed(): void
    {
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales, ['status' => 'ready_to_submit']);
        $l1 = $this->makeLeasing();
        $l2 = $this->makeLeasing();
        $this->actingAs($sales)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $l1->id]);
        $this->actingAs($sales)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $l1->id])->assertSessionHasErrors('leasing_id');
        $this->actingAs($sales)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $l2->id])->assertSessionHasNoErrors();
        $this->assertSame(2, $o->leasingSubmissions()->count());
    }

    public function test_unknown_leasing_is_rejected(): void
    {
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales, ['status' => 'ready_to_submit']);
        $this->actingAs($sales)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => 999])->assertSessionHasErrors('leasing_id');
    }

    /** EXPECTED: leasing nonaktif tidak bisa menerima pengajuan baru. */
    public function test_inactive_leasing_cannot_receive_submission(): void
    {
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales, ['status' => 'ready_to_submit']);
        $l = $this->makeLeasing(['is_active' => false]);
        $this->actingAs($sales)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $l->id])->assertSessionHasErrors('leasing_id');
    }

    /** EXPECTED: order yang sudah cancelled/rejected/approved tidak boleh diajukan lagi. */
    public function test_closed_order_cannot_be_submitted(): void
    {
        $sales = $this->makeUser('sales');
        $l = $this->makeLeasing();
        foreach (['cancelled', 'rejected', 'approved'] as $st) {
            $o = $this->makeOrder($sales, ['status' => $st]);
            $this->actingAs($sales)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $l->id]);
            $this->assertSame(0, $o->leasingSubmissions()->count(), "Order berstatus {$st} masih bisa diajukan.");
        }
    }

    /** EXPECTED: order draft / dokumen tidak lengkap tidak boleh diajukan ke leasing. */
    public function test_draft_order_cannot_be_submitted_before_it_is_ready(): void
    {
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales, ['status' => 'draft']);
        $l = $this->makeLeasing();
        $this->actingAs($sales)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $l->id]);
        $this->assertSame(0, $o->leasingSubmissions()->count());
    }

    /** EXPECTED: pengajuan pertama menggeser status order ke "Diajukan". */
    public function test_first_submission_moves_order_to_submitted(): void
    {
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales, ['status' => 'ready_to_submit']);
        $l = $this->makeLeasing();
        $this->actingAs($sales)->post("/orders/{$o->id}/leasing-submissions", ['leasing_id' => $l->id]);
        $this->assertSame('submitted', $o->fresh()->status);
    }

    public function test_decision_sets_and_clears_decided_at(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        $l = $this->makeLeasing();
        $s = $o->leasingSubmissions()->create(['leasing_id' => $l->id, 'status' => 'submitted', 'submitted_at' => now()]);
        $this->actingAs($admin)->patch("/leasing-submissions/{$s->id}/status", ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->assertNotNull($s->fresh()->decided_at);
        $this->actingAs($admin)->patch("/leasing-submissions/{$s->id}/status", ['status' => 'pending']);
        $this->assertNull($s->fresh()->decided_at);
        $this->actingAs($admin)->patch("/leasing-submissions/{$s->id}/status", ['status' => 'xxx'])->assertSessionHasErrors('status');
    }

    /** EXPECTED: hanya admin/supervisor yang boleh memutuskan hasil leasing (konsisten dengan verifikasi dokumen). */
    public function test_sales_cannot_set_leasing_decision(): void
    {
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales);
        $s = $o->leasingSubmissions()->create(['leasing_id' => $this->makeLeasing()->id, 'status' => 'submitted']);
        $this->actingAs($sales)->patch("/leasing-submissions/{$s->id}/status", ['status' => 'approved']);
        $this->assertNotSame('approved', $s->fresh()->status);
    }

    /** EXPECTED: submission approved menggeser status order ke Approve. */
    public function test_approved_submission_updates_order_status(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin, ['status' => 'submitted']);
        $s = $o->leasingSubmissions()->create(['leasing_id' => $this->makeLeasing()->id, 'status' => 'submitted']);
        $this->actingAs($admin)->patch("/leasing-submissions/{$s->id}/status", ['status' => 'approved']);
        $this->assertSame('approved', $o->fresh()->status);
    }

    /** Keputusan: beberapa leasing boleh approve sekaligus; konsumen memilih salah satunya. */
    public function test_several_submissions_may_be_approved_for_one_order(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin, ['status' => 'submitted']);
        $a = $o->leasingSubmissions()->create(['leasing_id' => $this->makeLeasing()->id, 'status' => 'submitted']);
        $b = $o->leasingSubmissions()->create(['leasing_id' => $this->makeLeasing()->id, 'status' => 'submitted']);
        $this->actingAs($admin)->patch("/leasing-submissions/{$a->id}/status", ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->patch("/leasing-submissions/{$b->id}/status", ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame(2, LeasingSubmission::where('order_id', $o->id)->where('status', 'approved')->count());
    }

    /** EXPECTED: semua pengajuan reject -> order bisa ditandai rejected / tidak menggantung. */
    public function test_decided_submission_cannot_go_back_to_draft(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        $s = $o->leasingSubmissions()->create(['leasing_id' => $this->makeLeasing()->id, 'status' => 'approved', 'decided_at' => now()]);
        $this->actingAs($admin)->patch("/leasing-submissions/{$s->id}/status", ['status' => 'draft']);
        $this->assertSame('approved', $s->fresh()->status);
    }

    public function test_only_admin_can_delete_submission(): void
    {
        $sales = $this->makeUser('sales');
        $o = $this->makeOrder($sales);
        $s = $o->leasingSubmissions()->create(['leasing_id' => $this->makeLeasing()->id, 'status' => 'submitted']);
        $this->actingAs($sales)->delete("/leasing-submissions/{$s->id}")->assertForbidden();
        $this->actingAs($this->makeUser('admin'))->delete("/leasing-submissions/{$s->id}")->assertRedirect();
        $this->assertSame(0, $o->leasingSubmissions()->count());
    }

    public function test_order_detail_page_renders_with_submissions_documents_followups(): void
    {
        $admin = $this->makeUser('admin');
        $o = $this->makeOrder($admin);
        $o->leasingSubmissions()->create(['leasing_id' => $this->makeLeasing()->id, 'status' => 'submitted']);
        $o->documents()->create(['type' => 'other', 'label' => 'Surat', 'file_path' => 'a.pdf', 'status' => 'pending']);
        $o->followUps()->create(['notes' => 'x', 'status' => 'open', 'user_id' => $admin->id]);
        $this->actingAs($admin)->get("/orders/{$o->id}")->assertOk()->assertSee($o->order_number);
    }
}
