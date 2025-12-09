<?php
// api/jwt.php - Simple JWT implementation without external dependencies
// This is a basic implementation. For production, consider using firebase/php-jwt

class JWTAuth {
    private static $key = 'replace_this_with_a_long_random_secret_key_change_in_production';
    private static $algo = 'HS256';
    
    private static function base64UrlEncode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
    
    private static function base64UrlDecode($data) {
        return base64_decode(strtr($data, '-_', '+/'));
    }
    
    public static function generate($payload, $expMinutes = 60*24) {
        $now = time();
        $payload_claims = array_merge($payload, [
            'iat' => $now,
            'exp' => $now + ($expMinutes * 60)
        ]);
        
        $header = [
            'typ' => 'JWT',
            'alg' => self::$algo
        ];
        
        $headerEncoded = self::base64UrlEncode(json_encode($header));
        $payloadEncoded = self::base64UrlEncode(json_encode($payload_claims));
        
        $signature = hash_hmac('sha256', $headerEncoded . '.' . $payloadEncoded, self::$key, true);
        $signatureEncoded = self::base64UrlEncode($signature);
        
        return $headerEncoded . '.' . $payloadEncoded . '.' . $signatureEncoded;
    }
    
    public static function verify($jwt) {
        try {
            $parts = explode('.', $jwt);
            if (count($parts) !== 3) {
                return null;
            }
            
            list($headerEncoded, $payloadEncoded, $signatureEncoded) = $parts;
            
            // Verify signature
            $signature = self::base64UrlDecode($signatureEncoded);
            $expectedSignature = hash_hmac('sha256', $headerEncoded . '.' . $payloadEncoded, self::$key, true);
            
            if (!hash_equals($signature, $expectedSignature)) {
                return null;
            }
            
            // Decode payload
            $payload = json_decode(self::base64UrlDecode($payloadEncoded), true);
            
            // Check expiration
            if (isset($payload['exp']) && $payload['exp'] < time()) {
                return null;
            }
            
            return $payload;
        } catch (Exception $e) {
            return null;
        }
    }
}
