<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppHelper
{
    public static function sendOtp($mobile, $otp)
    {
        $authKey = config('services.msg91.auth_key');
        $integratedNumber = config('services.msg91.integrated_number');
        $templateName = config('services.msg91.template_name');
        $namespace = config('services.msg91.template_namespace');
        $language = config('services.msg91.template_language');

        // Ensure mobile number has country code (assume India: +91)
        if (!str_starts_with($mobile, '+')) {
            $mobile = '+91' . $mobile;
        }

        $payload = [
            "integrated_number" => $integratedNumber,
            "content_type" => "template",
            "payload" => [
                "messaging_product" => "whatsapp",
                "type" => "template",
                "template" => [
                    "name" => $templateName,
                    "language" => [
                        "code" => $language,
                        "policy" => "deterministic"
                    ],
                    "namespace" => $namespace,
                    "to_and_components" => [
                        [
                            "to" => [$mobile],
                            "components" => [
                                "body_customer_number" => [
                                    "type" => "text",
                                    "value" => $otp,
                                    "parameter_name" => "customer_number"
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'authkey' => $authKey,
        ])->post('https://api.msg91.com/api/v5/whatsapp/whatsapp-outbound-message/bulk/', $payload);

        if ($response->successful()) {
            Log::info("WhatsApp OTP sent to {$mobile}", ['response' => $response->json()]);
            return true;
        } else {
            Log::error("WhatsApp OTP failed for {$mobile}", ['response' => $response->body()]);
            return false;
        }
    }
}