<?php

namespace App\Controllers;

use App\Helpers\Request;
use App\Helpers\Response;
use App\Services\CertificateService;

class PublicVerificationController
{
    public function verify(Request $request, string $token): void
    {
        $token = trim($token);
        $result = CertificateService::verify($token);

        Response::view('public.verify', [
            'layout' => false, // Clean standalone public page
            'pageTitle' => 'Certificate Verification | Global College',
            'token' => $token,
            'result' => $result,
        ]);
    }
}
