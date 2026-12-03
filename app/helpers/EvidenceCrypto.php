<?php

final class EvidenceCrypto
{
    private const CIPHER = 'aes-256-gcm';
    private const NONCE_BYTES = 12;
    private const TAG_BYTES = 16;
    private const FORMAT = 'EVIDENCE_V1';

    public static function encrypt(string $plaintext): string
    {
        $nonce = random_bytes(self::NONCE_BYTES);
        $tag = '';
        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            self::key(),
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            self::FORMAT,
            self::TAG_BYTES
        );

        if ($ciphertext === false) {
            throw new RuntimeException('Không thể mã hóa bằng chứng.');
        }

        return $nonce . $tag . $ciphertext;
    }

    public static function decrypt(string $payload): string
    {
        $offset = self::NONCE_BYTES + self::TAG_BYTES;

        if (strlen($payload) < $offset) {
            throw new RuntimeException('Tệp bằng chứng mã hóa không hợp lệ.');
        }

        $plaintext = openssl_decrypt(
            substr($payload, $offset),
            self::CIPHER,
            self::key(),
            OPENSSL_RAW_DATA,
            substr($payload, 0, self::NONCE_BYTES),
            substr($payload, self::NONCE_BYTES, self::TAG_BYTES),
            self::FORMAT
        );

        if ($plaintext === false) {
            throw new RuntimeException('Không thể xác thực hoặc giải mã bằng chứng.');
        }

        return $plaintext;
    }

    private static function key(): string
    {
        $configuredKey = getenv('EVIDENCE_ENCRYPTION_KEY');
        $key = $configuredKey === false ? false : base64_decode($configuredKey, true);

        if ($key === false || strlen($key) !== 32) {
            throw new UnexpectedValueException('Khóa mã hóa bằng chứng chưa được cấu hình đúng.');
        }

        return $key;
    }
}
