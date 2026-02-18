<?php
use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\web\View;

$this->title = 'Сервис коротких ссылок + QR';
?>

    <div class="site-index container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <h1 class="text-center mb-4"><?= Html::encode($this->title) ?></h1>

                <div class="card shadow-sm">
                    <div class="card-body">
                        <?php $form = ActiveForm::begin(['id' => 'url-form', 'enableAjaxValidation' => false]); ?>

                        <div class="input-group input-group-lg mb-3">
                            <?= $form->field($model, 'url', ['template' => "{input}"])->textInput([
                                'placeholder' => 'Вставьте ссылку (https://...)',
                                'class' => 'form-control',
                                'autofocus' => true
                            ])->label(false) ?>
                            <div class="input-group-append">
                                <?= Html::button('OK', ['class' => 'btn btn-primary', 'id' => 'submit-btn']) ?>
                            </div>
                        </div>

                        <div id="form-errors" class="alert alert-danger d-none"></div>

                        <?php ActiveForm::end(); ?>

                        <hr>

                        <div id="result-area" class="d-none text-center">
                            <h4>Ваша короткая ссылка:</h4>
                            <div class="alert alert-success d-inline-block">
                                <a href="#" id="result-link" target="_blank" class="font-weight-bold"></a>
                            </div>
                            <br>
                            <div class="mt-3">
                                <img id="qr-image" src="" alt="QR Code" class="img-thumbnail" style="max-width: 200px;">
                            </div>
                            <p class="text-muted mt-2">Переходов: <span id="clicks-count">0</span></p>
                            <button class="btn btn-secondary btn-sm mt-2" onclick="location.reload()">Создать еще</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php
// Подключаем jQuery (уже есть в базовом шаблоне Yii2, но убедимся)
$this->registerJs(<<<JS
$(document).ready(function() {
    $('#submit-btn').on('click', function(e) {
        e.preventDefault();
        
        var url = $('#urlform-url').val();
        var token = $('meta[name="csrf-token"]').attr('content');
        
        // Сброс интерфейса
        $('#form-errors').addClass('d-none').html('');
        $('#result-area').addClass('d-none');
        $('#submit-btn').prop('disabled', true).text('Проверка...');

        $.ajax({
            url: '/site/create',
            type: 'POST',
            data: {
                'UrlForm': {'url': url},
                '_csrf-frontend': token // Или _csrf, зависит от конфига
            },
            dataType: 'json',
            success: function(response) {
                $('#submit-btn').prop('disabled', false).text('OK');
                
                if (response.success) {
                    $('#result-link').attr('href', response.short_url).text(response.short_url);
                    $('#qr-image').attr('src', 'data:image/png;base64,' + response.qr_code);
                    $('#clicks-count').text(response.clicks);
                    $('#result-area').removeClass('d-none');
                } else {
                    var errorMsg = '';
                    if (response.errors && response.errors.url) {
                        errorMsg = response.errors.url.join('<br>');
                    } else if (response.error) {
                        errorMsg = response.error;
                    } else {
                        errorMsg = 'Неизвестная ошибка';
                    }
                    $('#form-errors').html(errorMsg).removeClass('d-none');
                }
            },
            error: function(xhr, status, error) {
                $('#submit-btn').prop('disabled', false).text('OK');
                $('#form-errors').html('Ошибка сети: ' + error).removeClass('d-none');
            }
        });
    });
});
JS, View::POS_END);
?>