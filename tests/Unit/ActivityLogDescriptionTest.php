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
            'Membuat transaksi kas uang keluar sebesar Rp 2.000.000 untuk Biaya Dormitory Mhs Tk. 1.',
            $activity->display_description
        );
    }

    public function test_sentence_format_drops_legacy_notes_and_dates(): void
    {
        $activity = new ActivityLog([
            'deskripsi' => 'Membuat transaksi kas uang masuk sebesar Rp 1.250 untuk SPP dengan catatan pembayaran susulan pada 28/09/2026.',
        ]);

        $this->assertSame(
            'Membuat transaksi kas uang masuk sebesar Rp 1.250 untuk SPP.',
            $activity->display_description
        );
    }

    public function test_legacy_transaction_ids_and_notes_are_hidden(): void
    {
        $activity = new ActivityLog(['deskripsi' => 'Membuat transaksi #28: testing #3']);

        $this->assertSame('Membuat transaksi.', $activity->display_description);
    }

    public function test_legacy_budget_periods_are_hidden(): void
    {
        $activity = new ActivityLog([
            'deskripsi' => 'Memperbarui anggaran RAB untuk Biaya Operasional bulan Oktober 2026 sebesar Rp 800.000.',
        ]);

        $this->assertSame(
            'Memperbarui anggaran RAB untuk Biaya Operasional sebesar Rp 800.000.',
            $activity->display_description
        );
    }
}
