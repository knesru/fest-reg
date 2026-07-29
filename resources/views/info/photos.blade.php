@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body faq">
                    <h4>Я не могу загрузить фотографии</h4>
                    <h5>Обычно проблема возникает со встроенным в телеграмм браузером.</h5>
                    <h5>Варианты самостоятельного решения</h5>
                    <ol>
                        <li>Попробуйте открыть файловый менеджер.
                        <ol>
                            <li><img src="/images/faq5.jpg" /></li>
                            <li><img src="/images/faq6.jpg" /></li>
                            <li><img src="/images/faq7.jpg" /></li>
                        </ol>
                        </li>
                        <li>Попробуйте скопировать ссылку на регистрацию (долгое нажатие на ссылке вызовет меню копирования/вставки)<br />
                        <img src="/images/faq1.jpg" alt="в телеграмм - долгое нажатие+выбрать в меню" />
                        </li>
                        ...а затем вставить ее в другой браузер (Yandex/Chrome/Safari/Firefox)
                        <img src="/images/faq8.jpg" />
                        <li>
                            Попробуйте открыть форму регистрации с компьютера.
                        </li>
                        <li>
                            Если всё-таки не получилось, свяжитесь с нами удобным способом, поможем.
                            <a href="https://t.me/golosoff381">Telegram</a><br>
                            <a href="{{ config('zhiguli_mail.contacts.max_org_url') }}">Макс</a><br>
                            <a href="mailto:anketa@zuz.ru">anketa@zuz.ru</a><br>
                            Телефон: <a href="tel:+79859915414">+7-985-991-5414</a> (12:00-20:00 msk)
                        </li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 