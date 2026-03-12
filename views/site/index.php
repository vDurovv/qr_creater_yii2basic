<?php

/** @var yii\web\View $this */

use yii\bootstrap5\Html;

$this->title = 'Сервис коротких ссылок';
?>

<div class="site-index">
    <div class="row justify-content-center mt-5">
        <div class="col-lg-8">
            <h1 class="text-center mb-4">Сервис коротких ссылок + QR</h1>
            <p class="text-center text-muted mb-4">Введите ссылку — получите короткую ссылку и QR-код</p>

            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <form id="short-link-form" class="row g-2">
                        <input type="hidden" name="<?= Yii::$app->request->csrfParam ?>" value="<?= Yii::$app->request->csrfToken ?>">
                        <div class="col">
                            <input type="url" id="url-input" name="url" class="form-control form-control-lg" placeholder="https://example.com" required autocomplete="off">
                        </div>
                        <div class="col-auto">
                            <button type="submit" id="btn-submit" class="btn btn-primary btn-lg">ОК</button>
                        </div>
                    </form>
                </div>
            </div>

            <div id="result-container" class="mt-4" style="display: none;"></div>
        </div>
    </div>
</div>

<?php
$createLinkUrl = \yii\helpers\Url::to(['/site/create-link']);
$js = <<<JS
(function() {
    var form = $('#short-link-form');
    var input = $('#url-input');
    var btn = $('#btn-submit');
    var resultContainer = $('#result-container');

    form.on('submit', function(e) {
        e.preventDefault();
        var url = input.val().trim();
        if (!url) return;

        btn.prop('disabled', true).text('Проверка...');
        resultContainer.hide().empty();

        $.ajax({
            url: '{$createLinkUrl}',
            type: 'POST',
            data: form.serialize(),
            dataType: 'json'
        }).done(function(data) {
            if (data.success) {
                resultContainer.html(
                    '<div class="card shadow-sm border-success">' +
                    '<div class="card-body p-4">' +
                    '<div class="row align-items-center">' +
                    '<div class="col-auto">' +
                    '<img src="' + data.qr_base64 + '" alt="QR" class="img-fluid" style="max-width: 200px;">' +
                    '</div>' +
                    '<div class="col">' +
                    '<h5 class="text-success mb-2">Готово</h5>' +
                    '<p class="mb-1"><strong>Короткая ссылка:</strong></p>' +
                    '<a href="' + data.short_url + '" target="_blank" rel="noopener" class="d-block mb-2">' + data.short_url + '</a>' +
                    '<p class="text-muted small mb-0">Наведите камеру телефона на QR-код, чтобы открыть ссылку.</p>' +
                    '</div></div></div></div>'
                ).show();
            } else {
                resultContainer.html(
                    '<div class="alert alert-danger">' + (data.message || 'Ошибка') + '</div>'
                ).show();
            }
        }).fail(function(xhr) {
            var msg = 'Ошибка запроса.';
            if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message;
            resultContainer.html('<div class="alert alert-danger">' + msg + '</div>').show();
        }).always(function() {
            btn.prop('disabled', false).text('ОК');
        });
    });
})();
JS;
$this->registerJs($js);
?>
