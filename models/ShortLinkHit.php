<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Модель лога перехода по короткой ссылке.
 *
 * @property int $id
 * @property int $short_link_id
 * @property string $ip
 * @property int $created_at
 * @property ShortLink $shortLink
 */
class ShortLinkHit extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%short_link_hit}}';
    }

    public function rules(): array
    {
        return [
            [['short_link_id', 'ip', 'created_at'], 'required'],
            [['short_link_id'], 'integer'],
            [['ip'], 'string', 'max' => 45],
            [['short_link_id'], 'exist', 'targetClass' => ShortLink::class, 'targetAttribute' => 'id'],
        ];
    }

    public function getShortLink()
    {
        return $this->hasOne(ShortLink::class, ['id' => 'short_link_id']);
    }
}
