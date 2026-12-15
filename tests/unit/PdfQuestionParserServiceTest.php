<?php

use App\Services\PdfQuestionParserService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class PdfQuestionParserServiceTest extends CIUnitTestCase
{
    public function testParsesMultiSectionWithRestartedNumbersAndStemLists(): void
    {
        $sample = <<<TXT
TRY OUT SKD CPNS UNIT TEST
Waktu: 100 menit

A. TWK (Nasionalisme)
1. Perhatikan pernyataan berikut:
1. Menjaga persatuan bangsa
2. Menghargai keberagaman budaya
Manakah yang benar?
A. 1 saja
B. 2 saja
C. 1 dan 2
D. Tidak ada
E. Semua salah

B. TIU (Silogisme)
1. Semua ASN adalah abdi negara. Budi adalah ASN.
A. Budi bukan abdi negara
B. Budi adalah abdi negara
C. Sebagian ASN adalah Budi
D. Tidak dapat disimpulkan
E. Semua salah

C. TKP (Pelayanan Publik)
1. Jika ada warga kesulitan mengurus layanan, sikap Anda adalah...
A. Mengabaikan
B. Menunda
C. Membantu dengan ramah dan tuntas
D. Menyuruh pulang
E. Meminta imbalan

D. Kunci Jawaban dan Pembahasan Lengkap - SKD
TWK
1 C Kedua pernyataan benar tentang nasionalisme.
TIU
1 B Silogisme langsung menghasilkan Budi abdi negara.
TKP
1 C Pelayanan publik terbaik adalah ramah dan tuntas.
TXT;

        $service = new PdfQuestionParserService();
        $parsed  = $service->parseText($sample, 'AUTO');

        $this->assertSame(3, $parsed['summary']['total']);
        $this->assertSame(0, $parsed['summary']['missing_keys']);
        $this->assertSame('TWK', $parsed['questions'][0]['category_code']);
        $this->assertSame('C', $parsed['questions'][0]['correct_option']);
        $this->assertStringContainsString('1. Menjaga persatuan bangsa', $parsed['questions'][0]['question_text']);
        $this->assertSame('TIU', $parsed['questions'][1]['category_code']);
        $this->assertSame('B', $parsed['questions'][1]['correct_option']);
        $this->assertSame('TKP', $parsed['questions'][2]['category_code']);
        $this->assertSame('C', $parsed['questions'][2]['correct_option']);
        $this->assertSame('scale', $parsed['questions'][2]['scoring_type']);
    }

    public function testInfersMetaFromFilename(): void
    {
        $service = new PdfQuestionParserService();
        $meta    = $service->inferMetaFromFilename('TIU_SINONIM_DAN_ANTONIM.pdf');

        $this->assertSame('TIU', $meta['category']);
        $this->assertSame('Sinonim dan Antonim', $meta['sub_category']);
    }
}
