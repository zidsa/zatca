<?php

declare(strict_types=1);

namespace Zid\Zatca;

use DOMDocument;
use DOMXPath;

/**
 * Reads the QR code embedded in a signed invoice XML, such as the invoice ZATCA returns after clearance.
 */
class QrCodeExtractorService
{
    private const CAC_NAMESPACE = 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2';
    private const CBC_NAMESPACE = 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2';

    /**
     * @return string|null The base64 TLV QR code, or null if the XML is invalid or has no QR code.
     */
    public function extract(string $invoiceXml): ?string
    {
        if (trim($invoiceXml) === '') {
            return null;
        }

        $dom = new DOMDocument();
        $previousUseErrors = libxml_use_internal_errors(true);
        try {
            if (!$dom->loadXML($invoiceXml)) {
                return null;
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousUseErrors);
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('cac', self::CAC_NAMESPACE);
        $xpath->registerNamespace('cbc', self::CBC_NAMESPACE);

        $qrCode = trim((string) $xpath->evaluate(
            'string(//cac:AdditionalDocumentReference[cbc:ID="QR"]/cac:Attachment/cbc:EmbeddedDocumentBinaryObject)'
        ));

        return $qrCode === '' ? null : $qrCode;
    }
}
