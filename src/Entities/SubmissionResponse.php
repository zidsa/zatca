<?php

declare(strict_types=1);

namespace Zid\Zatca\Entities;

class SubmissionResponse
{
    public function __construct(
        public ValidationResults $validationResults,
        public string $status, // reportingStatus / clearanceStatus
        public bool $isSubmitted,
        public ?string $clearedInvoice = null, // Clearance only: the base64 invoice XML signed by ZATCA
        public ?string $qrCode = null, // Clearance only: the QR code ZATCA put in the cleared invoice
    ) {
    }
}
