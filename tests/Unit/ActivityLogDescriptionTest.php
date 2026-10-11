<?php

namespace Tests\Unit;

use App\Models\ActivityLog;
use PHPUnit\Framework\TestCase;

class ActivityLogDescriptionTest extends TestCase
{
    public function test_legacy_transaction_descriptions_are_shown_in_the_readable_sentence_format(): void
    {
        $activity = new ActivityLog([
            'deskripsi' => 'Uang keluar • Kas • Biaya Dormitory Mhs Tk. 1 — Catatan: testing #3 • Rp 2.000.000 • 10/10/2026',
        ]);

        $this->assertSame(
            'Membuat transaksi kas uang keluar sebesar Rp 2.000.000 untuk Biaya Dormitory Mhs Tk. 1 dengan catatan testing #3 pada 10/10/2026.',
            $activity->display_description
        );
    }

    public function test_descriptions_already_in_sentence_format_are_preserved(): void
    {
        $description = 'Membuat transaksi kas uang masuk sebesar Rp 1.250 pada 28/09/2026.';
        $activity = new ActivityLog(['deskripsi' => $description]);

        $this->assertSame($description, $activity->display_description);
    }
}
