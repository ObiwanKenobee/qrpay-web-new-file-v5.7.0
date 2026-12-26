<?php

namespace App\Models;

use App\Support\SanctumScan\ProtocolIdentifierProfile;
use Illuminate\Database\Eloquent\Model;
use LogicException;

class SanctumScanProtocolIdentifier extends Model
{
    protected $table = 'sanctum_scan_protocol_identifiers';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'created_at' => 'immutable_datetime',
        'retired_at' => 'immutable_datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $identifier): void {
            $parsedType = ProtocolIdentifierProfile::objectTypeFromIdentifier(
                $identifier->protocol_id
            );

            if ($parsedType === null || $parsedType !== $identifier->object_type) {
                throw new LogicException('Protocol identifier format and object type must agree.');
            }

            $subjects = config('protocol-identifiers.subjects', []);

            if (! array_key_exists($identifier->subject_type, $subjects)
                || ($subjects[$identifier->subject_type]['object_type'] ?? null) !== $identifier->object_type) {
                throw new LogicException('Protocol identifier subject type is not allowlisted for this object type.');
            }

            if ((int) $identifier->subject_id <= 0) {
                throw new LogicException('Protocol identifier subject IDs must be positive.');
            }
        });

        static::updating(function (self $identifier): void {
            $dirty = array_keys($identifier->getDirty());

            if ($dirty !== ['retired_at']) {
                throw new LogicException('Protocol identifier identity fields are immutable.');
            }

            if ($identifier->getOriginal('retired_at') !== null || $identifier->retired_at === null) {
                throw new LogicException('A protocol identifier may be retired once and cannot be reactivated.');
            }
        });

        static::deleting(function (): void {
            throw new LogicException('Protocol identifier records cannot be deleted or recycled.');
        });
    }
}
