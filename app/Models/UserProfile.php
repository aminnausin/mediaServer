<?php

namespace App\Models;

use App\Enums\ImageType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class UserProfile extends Model {
    /**
     * id                   -> int8 (pk) (index)
     * uuid                 -> uuid (unique) (index)
     * user_id              -> int8 (fk) (unique) (index)
     *
     * display_name         -> varchar(255) (nullable)
     * bio                  -> text (nullable)
     *
     * primary_avatar_id    -> int8 (fk) (nullable)
     * avatar_updated_at    -> timestampTz (nullable)
     *
     * primary_banner_id    -> int8 (fk) (nullable)
     * banner_updated_at    -> timestampTz (nullable)
     *
     * editor_id            -> int8 (fk) (unique) (index)
     *
     * created_at           -> timestampTz (nullable)
     * updated_at           -> timestampTz (nullable)
     *
     * edited_at            -> timestampTz (nullable)
     * deleted_at           -> timestampTz (nullable)
     */
    protected $fillable = [
        'uuid',
        'user_id',
        'display_name',
        'bio',

        'primary_avatar_id',
        'avatar_updated_at',

        'primary_banner_id',
        'banner_updated_at',

        'edited_at',
        'deleted_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',

        'edited_at' => 'datetime',
        'deleted_at' => 'datetime',

        'avatar_updated_at' => 'datetime',
        'banner_updated_at' => 'datetime',
    ];

    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }

    public function editor(): BelongsTo {
        return $this->belongsTo(User::class);
    }

    public function images(): MorphMany {
        return $this->morphMany(Image::class, 'imageable', null, null, 'uuid');
    }

    public function primaryAvatar(): BelongsTo {
        return $this->belongsTo(Image::class, 'primary_avatar_id', 'id');
    }

    public function primaryBanner(): BelongsTo {
        return $this->belongsTo(Image::class, 'primary_banner_id', 'id');
    }

    public static function getEditableImageTypes(): array {
        return [
            ImageType::AVATAR->value,
            ImageType::BANNER->value,
        ];
    }
}
