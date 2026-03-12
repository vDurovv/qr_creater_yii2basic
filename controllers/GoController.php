<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use app\models\ShortLink;
use app\models\ShortLinkHit;

/**
 * Редирект по короткой ссылке. Логирование IP и счётчик переходов.
 */
class GoController extends Controller
{
    /**
     * Переход по короткой ссылке: редирект на исходный URL, запись IP и счётчик.
     *
     * @param string $code короткий код
     * @return mixed
     * @throws NotFoundHttpException
     */
    public function actionIndex(string $code)
    {
        $shortLink = ShortLink::findOne(['short_code' => $code]);
        if (!$shortLink) {
            throw new NotFoundHttpException('Ссылка не найдена.');
        }

        $ip = Yii::$app->request->userIP ?? '0.0.0.0';
        $hit = new ShortLinkHit();
        $hit->short_link_id = $shortLink->id;
        $hit->ip = $ip;
        $hit->created_at = time();
        $hit->save(false);

        return $this->redirect($shortLink->url, 302);
    }
}
