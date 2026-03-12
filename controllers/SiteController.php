<?php

namespace app\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\Response;
use yii\filters\VerbFilter;
use app\models\LoginForm;
use app\models\ContactForm;
use app\models\ShortLink;
use app\components\UrlChecker;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

class SiteController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['logout'],
                'rules' => [
                    [
                        'actions' => ['logout'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                    'create-link' => ['post'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        return [
            'error' => [
                'class' => 'yii\web\ErrorAction',
            ],
            'captcha' => [
                'class' => 'yii\captcha\CaptchaAction',
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
            ],
        ];
    }

    /**
     * Displays homepage.
     *
     * @return string
     */
    public function actionIndex()
    {
        return $this->render('index');
    }

    /**
     * Ajax: создание короткой ссылки и QR. Возвращает JSON.
     *
     * @return Response
     */
    public function actionCreateLink(): Response
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $url = trim(Yii::$app->request->post('url', ''));
        if ($url === '') {
            return $this->asJson(['success' => false, 'message' => 'Введите URL.']);
        }

        if (!UrlChecker::isValid($url)) {
            return $this->asJson(['success' => false, 'message' => 'Некорректный URL. Должен начинаться с http:// или https:// и быть валидным.']);
        }

        if (!UrlChecker::isAccessible($url)) {
            return $this->asJson(['success' => false, 'message' => 'Данный URL не доступен.']);
        }

        $shortLink = ShortLink::findOne(['url' => $url]);
        if (!$shortLink) {
            $shortLink = new ShortLink();
            $shortLink->url = $url;
            $shortLink->short_code = ShortLink::generateUniqueCode();
            $shortLink->created_at = time();
            if (!$shortLink->save()) {
                return $this->asJson(['success' => false, 'message' => 'Ошибка сохранения.']);
            }
        }

        $shortUrl = Yii::$app->urlManager->createAbsoluteUrl(['/go/index', 'code' => $shortLink->short_code]);
        $qrPngBase64 = $this->generateQrPngBase64($shortUrl);

        return $this->asJson([
            'success' => true,
            'short_url' => $shortUrl,
            'short_code' => $shortLink->short_code,
            'qr_base64' => $qrPngBase64,
        ]);
    }

    /**
     * Генерирует QR-код в виде base64 data URI (PNG).
     */
    private function generateQrPngBase64(string $data): string
    {
        $qrCode = QrCode::create($data)->setSize(200)->setMargin(10);
        $writer = new PngWriter();
        $result = $writer->write($qrCode);
        $png = $result->getString();
        return 'data:image/png;base64,' . base64_encode($png);
    }

    /**
     * Login action.
     *
     * @return Response|string
     */
    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goBack();
        }

        $model->password = '';
        return $this->render('login', [
            'model' => $model,
        ]);
    }

    /**
     * Logout action.
     *
     * @return Response
     */
    public function actionLogout()
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }

    /**
     * Displays contact page.
     *
     * @return Response|string
     */
    public function actionContact()
    {
        $model = new ContactForm();
        if ($model->load(Yii::$app->request->post()) && $model->contact(Yii::$app->params['adminEmail'])) {
            Yii::$app->session->setFlash('contactFormSubmitted');

            return $this->refresh();
        }
        return $this->render('contact', [
            'model' => $model,
        ]);
    }

    /**
     * Displays about page.
     *
     * @return string
     */
    public function actionAbout()
    {
        return $this->render('about');
    }
}
