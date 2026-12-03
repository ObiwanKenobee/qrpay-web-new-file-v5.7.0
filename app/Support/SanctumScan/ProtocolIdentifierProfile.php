<?php

namespace App\Support\SanctumScan;

use InvalidArgumentException;

final class ProtocolIdentifierProfile
{
    public const OBJECT_TYPES = [
        'participant',
        'scan-reference',
        'resource',
        'exchange',
        'exchange-event',
        'evidence',
        'dispute',
        'attestation',
        'verifier-institution',
    ];

    private const UUID_V4_PATTERN =
        '[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}';

    public static function format(string $objectType, string $uuid): string
    {
        if (! in_array($objectType, self::OBJECT_TYPES, true)) {
            throw new InvalidArgumentException('Unsupported protocol identifier object type.');
        }

        $identifier = 'urn:sanctum-scan:' . $objectType . ':' . strtolower($uuid);

        if (self::objectTypeFromIdentifier($identifier) !== $objectType) {
            throw new InvalidArgumentException('A canonical UUIDv4 is required.');
        }

        return $identifier;
    }

    public static function isValid(?string $identifier): bool
    {
        return self::objectTypeFromIdentifier($identifier) !== null;
    }

    public static function objectTypeFromIdentifier(?string $identifier): ?string
    {
        if (! is_string($identifier)) {
            return null;
        }

        $types = implode('|', array_map(
            static fn (string $type): string => preg_quote($type, '/'),
            self::OBJECT_TYPES
        ));

        $pattern = '/\Aurn:sanctum-scan:(' . $types . '):'
            . self::UUID_V4_PATTERN . '\z/D';

        if (preg_match($pattern, $identifier, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }
}
