<?php

declare(strict_types=1);

namespace Zid\Zatca\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Zid\Zatca\API\ZatcaClient;
use Zid\Zatca\Entities\CSID;
use Zid\Zatca\Enums\ZatcaEnvironment;
use Zid\Zatca\InvoiceSubmissionService;
use Zid\Zatca\QrCodeExtractorService;

class InvoiceSubmissionTest extends TestCase
{
    // The QR code ZATCA put in the cleared invoice of fixtures/clearance_response.json
    private const CLEARED_INVOICE_QR_CODE = 'ASBDb21tZXJjaWFsIG5hbWUgaW4gc2V0dGluZ3MgcGFnZQIPMzk5OTk5OTk5OTAwMDAzAxMyMDI2LTEyLTA5VDA4OjM1OjA3BAYxNDEuNTAFBDE1LjAGLGdKNjA1KzJhN1dVVFhHSkI3TXhSai9RRG5hSjJTSXR3L2JhWmowK0Ura009B2BNRVVDSUJucEY0QkdyVW5iTHBjdC9HZ0xVK3NLSWtoVGhwTzFYZ0tHY3JEN3RlOURBaUVBa3RZdWE5YlF0TUdDZ004RW1rUUhzeUZvL2J3NXVMMEhUMFVTdGR2L25Kaz0IWDBWMBAGByqGSM49AgEGBSuBBAAKA0IABKFgimtEmvRSBK0zr9LgJAtVSCl8VPZz6cdr5X+MoTHo8vHNNlyW5Q6u7T8naPJqtGoTjJjaPIMJ4u17dSk/VHg=';

    private const VALIDATION_RESULTS = [
        'infoMessages' => [],
        'warningMessages' => [],
        'errorMessages' => [],
        'status' => 'PASS',
    ];

    public function testClearanceReturnsClearedInvoiceAndItsQrCode(): void
    {
        $body = file_get_contents(__DIR__ . '/fixtures/clearance_response.json');

        $response = $this->submit(isSimplified: false, response: new Response(202, [], $body));

        $this->assertSame('CLEARED', $response->status);
        $this->assertTrue($response->isSubmitted);
        $this->assertSame(json_decode($body, true)['clearedInvoice'], $response->clearedInvoice);
        $this->assertSame(self::CLEARED_INVOICE_QR_CODE, $response->qrCode);
    }

    public function testNotClearedInvoiceHasNoClearedInvoiceOrQrCode(): void
    {
        $body = json_encode([
            'validationResults' => array_merge(self::VALIDATION_RESULTS, [
                'errorMessages' => [[
                    'type' => 'ERROR',
                    'code' => 'BR-KSA-37',
                    'category' => 'KSA',
                    'message' => 'The seller address building number must contain 4 digits.',
                    'status' => 'ERROR',
                ]],
                'status' => 'ERROR',
            ]),
            'clearanceStatus' => 'NOT_CLEARED',
            'clearedInvoice' => null,
        ]);

        $response = $this->submit(isSimplified: false, response: new Response(400, [], $body));

        $this->assertSame('NOT_CLEARED', $response->status);
        $this->assertFalse($response->isSubmitted);
        $this->assertNull($response->clearedInvoice);
        $this->assertNull($response->qrCode);
    }

    public function testReportingHasNoClearedInvoiceOrQrCode(): void
    {
        $body = json_encode([
            'validationResults' => self::VALIDATION_RESULTS,
            'reportingStatus' => 'REPORTED',
        ]);

        $response = $this->submit(isSimplified: true, response: new Response(200, [], $body));

        $this->assertSame('REPORTED', $response->status);
        $this->assertTrue($response->isSubmitted);
        $this->assertNull($response->clearedInvoice);
        $this->assertNull($response->qrCode);
    }

    public function testQrCodeExtractorReturnsNullWithoutQrCode(): void
    {
        $extractor = new QrCodeExtractorService();

        $this->assertNull($extractor->extract(''));
        $this->assertNull($extractor->extract('not xml'));
        $this->assertNull($extractor->extract(file_get_contents(__DIR__ . '/fixtures/unsigned_invoice.xml')));
    }

    private function submit(bool $isSimplified, Response $response): \Zid\Zatca\Entities\SubmissionResponse
    {
        $httpClient = new Client([
            'handler' => HandlerStack::create(new MockHandler([$response])),
            'http_errors' => true,
        ]);
        $service = new InvoiceSubmissionService(
            client: new ZatcaClient(ZatcaEnvironment::SANDBOX, $httpClient),
        );

        return $service->submit(
            csid: new CSID(certificate: 'certificate', secret: 'secret', requestId: 1234567890),
            isSimplified: $isSimplified,
            invoiceHash: 'gJ605+2a7WUTXGJB7MxRj/QDnaJ2SItw/baZj0+E+kM=',
            invoiceUuid: '016794ec-47fd-471f-8c57-3ef607ba26c3',
            invoiceXml: '<Invoice/>',
        );
    }
}
