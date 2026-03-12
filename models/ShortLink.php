<?php

namespace app\models;

use yii\db\ActiveRecord;
use yii\db\Expression;

/**
 * Модель короткой ссылки.
 *
 * @property int $id
 * @property string $url
 * @property string $short_code
 * @property int $created_at
 * @property ShortLinkHit[] $hits
 */
class ShortLink extends ActiveRecord
{
    private const CODE_LENGTH = 8;
    private const CODE_CHARS = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';

    public static function tableName(): string
    {
        return '{{%short_link}}';
    }

    public function rules(): array
    {
        return [
            [['url', 'short_code', 'created_at'], 'required'],
            [['url'], 'string', 'max' => 2048],
            [['short_code'], 'string', 'max' => 16],
            [['short_code'], 'unique'],
        ];
    }

    public function getHits()
    {
        return $this->hasMany(ShortLinkHit::class, ['short_link_id' => 'id']);
    }

    /**
     * Количество переходов по ссылке.
     */
    public function getVisitCount(): int
    {
        return (int) ShortLinkHit::find()
            ->where(['short_link_id' => $this->id])
            ->count();
    }

    /**
     * Генерирует уникальный короткий код.
     */
    public static function generateUniqueCode(): string
    {
        do {
            $code = self::generateRandomCode();
        } while (self::find()->where(['short_code' => $code])->exists());

        return $code;
    }

    private static function generateRandomCode(): string
    {
        $len = strlen(self::CODE_CHARS) - 1;
        $code = '';
        for ($i = 0; $i < self::CODE_LENGTH; $i++) {
            $code .= self::CODE_CHARS[random_int(0, $len)];
        }
        return $code;
    }
}
