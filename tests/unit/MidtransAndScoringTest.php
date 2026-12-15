<?php

use App\Services\ExamScoringService;
use App\Services\MidtransService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class MidtransAndScoringTest extends CIUnitTestCase
{
    public function testVerifyWebhookSignatureRejectsTamperedOrMalformedPayloads(): void
    {
        $service   = new MidtransService();
        $serverKey = 'SB-Mid-server-TESTKEY';
        $validSig  = hash('sha512', 'CPNS-001' . '200' . '49000.00' . $serverKey);

        $this->assertTrue($service->verifyWebhookSignature([
            'order_id'      => 'CPNS-001',
            'status_code'   => '200',
            'gross_amount'  => '49000.00',
            'signature_key' => $validSig,
        ], $serverKey));

        $this->assertFalse($service->verifyWebhookSignature([
            'order_id'      => 'CPNS-001',
            'status_code'   => '200',
            'gross_amount'  => '49000.00',
            'signature_key' => 'invalid-signature',
        ], $serverKey));

        $this->assertFalse($service->verifyWebhookSignature([
            'order_id'      => ['nested'],
            'status_code'   => '200',
            'gross_amount'  => '49000.00',
            'signature_key' => $validSig,
        ], $serverKey));
    }

    public function testComputeQuestionScoreHandlesFixedAndScaleRules(): void
    {
        $service = new ExamScoringService();

        $fixedQ = ['scoring_type' => 'fixed', 'correct_score' => 5, 'wrong_score' => 0];
        $this->assertSame(5, $service->computeQuestionScore($fixedQ, ['is_correct' => 1, 'score_weight' => 5]));
        $this->assertSame(0, $service->computeQuestionScore($fixedQ, ['is_correct' => 0, 'score_weight' => 0]));

        $scaleQ = ['scoring_type' => 'scale'];
        $this->assertSame(4, $service->computeQuestionScore($scaleQ, ['is_correct' => 0, 'score_weight' => 4]));
        $this->assertSame(5, $service->computeQuestionScore($scaleQ, ['is_correct' => 1, 'score_weight' => 5]));
    }
}
