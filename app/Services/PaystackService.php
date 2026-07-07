<?php

declare(strict_types=1);

class PaystackService
{
    private string $baseUrl = 'https://api.paystack.co';

    public function initializeTransaction(array $payload): array
    {
        return $this->request('/transaction/initialize', 'POST', $payload);
    }

    public function verifyTransaction(string $reference): array
    {
        return $this->request('/transaction/verify/' . rawurlencode($reference), 'GET');
    }

    private function request(string $endpoint, string $method, array $payload = []): array
    {
        if (PAYSTACK_SECRET_KEY === 'sk_test_your_secret_key') {
            return [
                'status' => false,
                'message' => 'Paystack secret key is not configured yet.',
                'data' => null,
            ];
        }

        $ch = curl_init($this->baseUrl . $endpoint);

        $headers = [
            'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
            'Content-Type: application/json',
            'Cache-Control: no-cache',
        ];

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        }

        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            return [
                'status' => false,
                'message' => $error !== '' ? $error : 'Unable to reach Paystack.',
                'data' => null,
            ];
        }

        $decoded = json_decode($response, true);

        return is_array($decoded) ? $decoded : [
            'status' => false,
            'message' => 'Invalid response from Paystack.',
            'data' => null,
        ];
    }
}
